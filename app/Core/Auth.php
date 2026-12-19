<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Autenticação e autorização no servidor (RF01–RF03, RNF02–RNF04).
 * Nenhuma permissão depende de esconder botões na tela.
 */
final class Auth
{
    public const PERFIL_ENFERMEIRA = 'enfermeira';
    public const PERFIL_GESTORA = 'gestora';

    /** Hash usado quando o e-mail não existe, para o tempo de resposta não denunciar contas. */
    private const HASH_FICTICIO = '$2y$10$duhdXFomfGiYdcjyn4Qakevl8BY0gXWUvtZdZXbBodozRanKVO4Ju';

    /** @return array{id:int,nome:string,perfil:string,ubs_id:?int,ubs_nome:?string}|null */
    public static function usuario(): ?array
    {
        return $_SESSION['usuario'] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['usuario']['id']) ? (int) $_SESSION['usuario']['id'] : null;
    }

    public static function perfil(): ?string
    {
        return $_SESSION['usuario']['perfil'] ?? null;
    }

    /** UBS do usuário; nulo para a gestora. */
    public static function ubsId(): ?int
    {
        $u = $_SESSION['usuario']['ubs_id'] ?? null;
        return $u === null ? null : (int) $u;
    }

    /**
     * Tenta o login. Retorna null em caso de sucesso ou a mensagem de erro.
     * Bloqueia por 15 min após 5 senhas erradas na janela de 15 min (RNF04, CA41).
     */
    public static function entrar(string $email, string $senha): ?string
    {
        $email = mb_strtolower(trim($email));
        $maxTentativas = Parametros::int('login_max_tentativas', 5);
        $janelaMin = Parametros::int('login_janela_min', 15);
        $generica = 'E-mail ou senha incorretos.';

        $u = Db::linha(
            'SELECT u.*, b.nome AS ubs_nome FROM usuarios u LEFT JOIN ubs b ON b.id = u.ubs_id WHERE u.email = ?',
            [$email]
        );

        if ($u === null || (int) $u['ativo'] !== 1) {
            password_verify($senha, self::HASH_FICTICIO);
            Auditoria::registrar('login_falhou', 'usuarios', null, null, ['email' => $email], null);
            return $generica;
        }

        $agora = time();
        if ($u['bloqueado_ate'] !== null && strtotime($u['bloqueado_ate']) > $agora) {
            $min = (int) ceil((strtotime($u['bloqueado_ate']) - $agora) / 60);
            Auditoria::registrar('login_bloqueado', 'usuarios', (int) $u['id'], null, null, (int) $u['id']);
            return "Acesso bloqueado por excesso de tentativas. Tente de novo em {$min} min.";
        }

        if (!password_verify($senha, $u['senha_hash'])) {
            $janelaExpirada = $u['janela_login_em'] === null
                || strtotime($u['janela_login_em']) < $agora - $janelaMin * 60;
            $tentativas = $janelaExpirada ? 1 : (int) $u['tentativas_login'] + 1;
            $janela = $janelaExpirada ? date('Y-m-d H:i:s', $agora) : $u['janela_login_em'];
            $bloqueio = $tentativas >= $maxTentativas ? date('Y-m-d H:i:s', $agora + $janelaMin * 60) : null;

            Db::executar(
                'UPDATE usuarios SET tentativas_login = ?, janela_login_em = ?, bloqueado_ate = ? WHERE id = ?',
                [$tentativas, $janela, $bloqueio, $u['id']]
            );
            Auditoria::registrar('login_falhou', 'usuarios', (int) $u['id'], null, ['tentativas' => $tentativas], (int) $u['id']);
            return $bloqueio !== null
                ? "Acesso bloqueado por excesso de tentativas. Tente de novo em {$janelaMin} min."
                : $generica;
        }

        if (password_needs_rehash($u['senha_hash'], PASSWORD_DEFAULT)) {
            Db::executar('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($senha, PASSWORD_DEFAULT), $u['id']]);
        }
        Db::executar('UPDATE usuarios SET tentativas_login = 0, janela_login_em = NULL, bloqueado_ate = NULL WHERE id = ?', [$u['id']]);

        Session::renovarId();
        $_SESSION = [];
        $_SESSION['usuario'] = [
            'id'       => (int) $u['id'],
            'nome'     => $u['nome'],
            'perfil'   => $u['perfil'],
            'ubs_id'   => $u['ubs_id'] === null ? null : (int) $u['ubs_id'],
            'ubs_nome' => $u['ubs_nome'],
        ];
        $_SESSION['ultima_atividade'] = $agora;
        Csrf::token();
        Auditoria::registrar('login', 'usuarios', (int) $u['id'], null, null, (int) $u['id']);
        return null;
    }

    public static function sair(): void
    {
        if (self::id() !== null) {
            Auditoria::registrar('logout', 'usuarios', self::id());
        }
        Session::destruir();
    }

    /**
     * Exige sessão válida e, se informado, um dos perfis.
     * Expira a sessão após o tempo de inatividade (RF03, CA40).
     *
     * @param list<string> $perfis
     */
    public static function exigir(array $perfis = []): void
    {
        $u = self::usuario();
        if ($u === null) {
            Session::flash('aviso', 'Entre para continuar.');
            Http::redirecionar('login');
        }

        $limite = Parametros::int('sessao_inatividade_min', Session::INATIVIDADE_PADRAO_MIN) * 60;
        $ultima = (int) ($_SESSION['ultima_atividade'] ?? 0);
        if (time() - $ultima > $limite) {
            Auditoria::registrar('sessao_expirada', 'usuarios', (int) $u['id'], null, null, (int) $u['id']);
            Session::destruir();
            Session::iniciar();
            Session::flash('aviso', 'Sua sessão expirou por inatividade. Entre de novo.');
            Http::redirecionar('login');
        }

        $ativo = Db::linha('SELECT ativo FROM usuarios WHERE id = ?', [$u['id']]);
        if ($ativo === null || (int) $ativo['ativo'] !== 1) {
            Session::destruir();
            Http::redirecionar('login');
        }

        $_SESSION['ultima_atividade'] = time();

        if ($perfis !== [] && !in_array($u['perfil'], $perfis, true)) {
            Auditoria::registrar('acesso_negado', null, null, null, ['rota' => $_SERVER['REQUEST_URI'] ?? '', 'perfil' => $u['perfil']]);
            Http::erro(403, 'Acesso não permitido', 'Seu perfil não tem permissão para esta ação.');
        }
    }
}
