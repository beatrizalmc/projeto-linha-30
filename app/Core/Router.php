<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Roteador mínimo. Cada rota declara os perfis permitidos; a checagem
 * acontece no servidor antes do controlador (RNF02). Todo POST exige CSRF.
 */
final class Router
{
    /** @var list<array{metodo:string, padrao:string, acao:callable, perfis:list<string>|null}> */
    private array $rotas = [];

    /**
     * @param list<string>|null $perfis null = rota pública; [] = qualquer usuário logado
     */
    public function add(string $metodo, string $caminho, callable $acao, ?array $perfis = []): void
    {
        $padrao = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>\d+)', rtrim($caminho, '/') ?: '/') . '$#';
        $this->rotas[] = ['metodo' => $metodo, 'padrao' => $padrao, 'acao' => $acao, 'perfis' => $perfis];
    }

    public function despachar(string $metodo, string $uri): void
    {
        $caminho = parse_url($uri, PHP_URL_PATH) ?: '/';
        $base = rtrim((string) config('app.base_url', ''), '/');
        if ($base !== '' && str_starts_with($caminho, $base)) {
            $caminho = substr($caminho, strlen($base)) ?: '/';
        }
        $caminho = rtrim($caminho, '/') ?: '/';

        $metodoPermitido = false;
        foreach ($this->rotas as $r) {
            if (!preg_match($r['padrao'], $caminho, $m)) {
                continue;
            }
            if ($r['metodo'] !== $metodo) {
                $metodoPermitido = true;
                continue;
            }
            if ($r['perfis'] !== null) {
                Auth::exigir($r['perfis']);
                Http::semCache();
            }
            if ($metodo === 'POST' && !Csrf::valido($_POST['_csrf'] ?? null)) {
                Auditoria::registrar('csrf_invalido', null, null, null, ['rota' => $caminho]);
                Http::erro(419, 'Formulário expirado', 'O formulário expirou ou não veio desta página. Volte e envie de novo.');
            }
            $params = array_map('intval', array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
            ($r['acao'])(...$params);
            return;
        }

        if ($metodoPermitido) {
            Http::erro(405, 'Método não permitido', 'Esta ação não aceita este tipo de envio.');
        }
        Http::erro(404, 'Página não encontrada', 'O endereço não existe ou não está disponível para você.');
    }
}
