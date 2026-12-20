<?php
declare(strict_types=1);

function config(string $chave, mixed $padrao = null): mixed
{
    $valor = $GLOBALS['config'];
    foreach (explode('.', $chave) as $parte) {
        if (!is_array($valor) || !array_key_exists($parte, $valor)) {
            return $padrao;
        }
        $valor = $valor[$parte];
    }
    return $valor;
}

/** Escapa texto para HTML (RNF05). */
function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $caminho = ''): string
{
    return rtrim((string) config('app.base_url', ''), '/') . '/' . ltrim($caminho, '/');
}

function data_br(?string $data): string
{
    if ($data === null || $data === '') {
        return '—';
    }
    $ts = strtotime($data);
    return $ts === false ? '—' : date('d/m/Y', $ts);
}

function csrf_campo(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(App\Core\Csrf::token()) . '">';
}

/** Data do formulário em Y-m-d válida, ou null. */
function post_data(string $campo): ?string
{
    $v = trim((string) ($_POST[$campo] ?? ''));
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    return ($d && $d->format('Y-m-d') === $v) ? $v : null;
}

function post_texto(string $campo, int $max = 255): string
{
    return mb_substr(trim((string) ($_POST[$campo] ?? '')), 0, $max);
}

/** @param list<string> $permitidos */
function post_opcao(string $campo, array $permitidos): ?string
{
    $v = (string) ($_POST[$campo] ?? '');
    return in_array($v, $permitidos, true) ? $v : null;
}

/** Endereço de um arquivo estático com a versão no fim, para o navegador não usar uma cópia antiga. */
function asset(string $caminho): string
{
    $arquivo = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/') . '/' . ltrim($caminho, '/');
    $versao = is_file($arquivo) ? (string) filemtime($arquivo) : '1';
    return url($caminho) . '?v=' . $versao;
}
