<?php
declare(strict_types=1);

namespace App\Core;

/** Auditoria só de inclusão (RF35, RNF08). Nunca há UPDATE ou DELETE nesta tabela. */
final class Auditoria
{
    public static function registrar(
        string $acao,
        ?string $tabela = null,
        ?int $registroId = null,
        mixed $antes = null,
        mixed $depois = null,
        ?int $usuarioId = null
    ): void {
        Db::executar(
            'INSERT INTO auditoria (usuario_id, acao, tabela, registro_id, dados_antes, dados_depois, ip)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $usuarioId ?? Auth::id(),
                $acao,
                $tabela,
                $registroId,
                $antes === null ? null : json_encode($antes, JSON_UNESCAPED_UNICODE),
                $depois === null ? null : json_encode($depois, JSON_UNESCAPED_UNICODE),
                Http::ip(),
            ]
        );
    }
}
