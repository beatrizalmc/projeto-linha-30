<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Lê um laudo FICTÍCIO colado pela profissional (RF18, RF19, RNF09).
 * A IA só extrai dados; nada é gravado sem confirmação humana.
 * Se a IA falhar, demorar ou responder fora do formato, a regra de reserva assume.
 */
final class LeitorLaudo
{
    /** @var callable|null Para testes: fn(string $texto): ?string devolve o JSON da IA. */
    public static $chamadaIa = null;

    /** @return array{dados: array{tipo:?string, resultado:?string, titulo:?int, data:?string}, origem:string, aviso:?string} */
    public static function ler(string $texto): array
    {
        $texto = mb_substr(trim($texto), 0, 2000);
        $aviso = null;
        $json = self::chamarIa($texto, $aviso);
        if ($json !== null) {
            $dados = self::validar(json_decode($json, true));
            if ($dados !== null) {
                return ['dados' => $dados, 'origem' => 'ia', 'aviso' => self::avisoTreponemico($dados)];
            }
            $aviso = 'A IA respondeu fora do formato esperado; os dados foram lidos pela regra de reserva.';
        }
        $dados = self::regraReserva($texto);
        $extra = self::avisoTreponemico($dados);
        return ['dados' => $dados, 'origem' => 'regra', 'aviso' => trim(($aviso ?? '') . ' ' . ($extra ?? '')) ?: null];
    }

    private static function chamarIa(string $texto, ?string &$aviso): ?string
    {
        if (self::$chamadaIa !== null) {
            return (self::$chamadaIa)($texto);
        }
        $chave = (string) config('gemini.chave', '');
        if ($chave === '' || !function_exists('curl_init')) {
            $aviso = 'IA não configurada; os dados foram lidos pela regra de reserva.';
            return null;
        }
        $modelo = preg_replace('/[^a-z0-9.\-]/', '', (string) config('gemini.modelo', 'gemini-3.5-flash'));
        $prompt = "Extraia dados de um laudo laboratorial FICTÍCIO de sífilis. Responda só JSON com as chaves: "
            . "tipo (\"vdrl\", \"rpr\" ou \"treponemico\"), resultado (\"reagente\" ou \"nao_reagente\"), "
            . "titulo (número inteiro do denominador, ex.: 16 para 1:16, ou null), data (AAAA-MM-DD da coleta, ou null). "
            . "Não interprete, não sugira conduta. Use null quando não houver a informação.\n\nLaudo:\n" . $texto;
        $corpo = json_encode([
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0],
        ]);
        $ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models/{$modelo}:generateContent");
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $corpo,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . $chave],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => \App\Core\Parametros::int('ia_timeout_s', 10),
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $resp = curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($resp === false || $codigo !== 200) {
            error_log("Gemini indisponível (HTTP {$codigo})");
            $aviso = 'IA indisponível no momento; os dados foram lidos pela regra de reserva.';
            return null;
        }
        $r = json_decode((string) $resp, true);
        return $r['candidates'][0]['content']['parts'][0]['text'] ?? null;
    }

    /** Validação no servidor antes de mostrar (RNF09). Qualquer campo fora do formato invalida tudo. */
    public static function validar(mixed $d): ?array
    {
        if (!is_array($d)) {
            return null;
        }
        $tipo = $d['tipo'] ?? null;
        $res = $d['resultado'] ?? null;
        $tit = $d['titulo'] ?? null;
        $data = $d['data'] ?? null;
        if (!in_array($tipo, ['vdrl', 'rpr', 'treponemico'], true) || !in_array($res, ['reagente', 'nao_reagente'], true)) {
            return null;
        }
        if ($tit !== null && (!is_int($tit) || $tit < 1 || $tit > 2048 || ($tit & ($tit - 1)) !== 0)) {
            return null;
        }
        if ($data !== null) {
            $dt = \DateTime::createFromFormat('!Y-m-d', (string) $data);
            if (!$dt || $dt->format('Y-m-d') !== $data || $data > date('Y-m-d')) {
                return null;
            }
        }
        return ['tipo' => $tipo, 'resultado' => $res, 'titulo' => $res === 'reagente' ? $tit : null, 'data' => $data];
    }

    /** Regra de reserva por expressões regulares (RF19). */
    public static function regraReserva(string $t): array
    {
        $s = mb_strtolower($t);
        $tipo = match (true) {
            (bool) preg_match('/\bvdrl\b/u', $s) => 'vdrl',
            (bool) preg_match('/\brpr\b/u', $s) => 'rpr',
            (bool) preg_match('/fta|tpha|tppa|trepon|teste r[aá]pido/u', $s) => 'treponemico',
            default => null,
        };
        $res = match (true) {
            (bool) preg_match('/n[aã]o[\s-]*reagente|\bnr\b/u', $s) => 'nao_reagente',
            (bool) preg_match('/reagente/u', $s) => 'reagente',
            default => null,
        };
        $tit = null;
        if ($res === 'reagente' && preg_match('/1\s*[:\/]\s*(\d{1,4})\b/', $s, $m)) {
            $n = (int) $m[1];
            $tit = ($n >= 1 && $n <= 2048 && ($n & ($n - 1)) === 0) ? $n : null;
        }
        $data = null;
        if (preg_match('/\b(\d{2})\/(\d{2})\/(\d{4})\b/', $s, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            $iso = "{$m[3]}-{$m[2]}-{$m[1]}";
            $data = $iso <= date('Y-m-d') ? $iso : null;
        }
        return ['tipo' => $tipo, 'resultado' => $res, 'titulo' => $tit, 'data' => $data];
    }

    private static function avisoTreponemico(array $d): ?string
    {
        return $d['tipo'] === 'treponemico'
            ? 'Laudo de teste treponêmico: não serve para monitorar a resposta ao tratamento. Use VDRL ou RPR como controle.'
            : null;
    }
}
