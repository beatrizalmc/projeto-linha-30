<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Db;

/**
 * Toda consulta de caso filtra pela UBS do usuário (RNF03).
 * Não existe método que busque um caso só pelo id.
 */
final class CasoRepositorio
{
    public static function buscarNaUbs(int $casoId, int $ubsId): ?array
    {
        return Db::linha(
            'SELECT c.*, g.identificador_ficticio, g.nome_ficticio, g.dpp, g.data_parto,
                    g.ig_ref_tipo, g.ig_ref_data, g.ig_ref_semanas, g.ig_ref_dias, b.nome AS ubs_nome
               FROM casos c
               JOIN gestantes g ON g.id = c.gestante_id
               JOIN ubs b ON b.id = c.ubs_id
              WHERE c.id = ? AND c.ubs_id = ?',
            [$casoId, $ubsId]
        );
    }

    /** @return list<array<string, mixed>> */
    public static function ativosDaUbs(int $ubsId): array
    {
        return Db::linhas(
            "SELECT c.id, c.classificacao, c.aberto_em, g.identificador_ficticio, g.nome_ficticio, g.dpp
               FROM casos c
               JOIN gestantes g ON g.id = c.gestante_id
              WHERE c.ubs_id = ? AND c.status = 'ativo'
              ORDER BY g.dpp ASC",
            [$ubsId]
        );
    }

    /** Contagens por UBS, sem nomes nem identificadores (visão da gestora). */
    public static function contagemPorUbs(): array
    {
        return Db::linhas(
            "SELECT b.id, b.nome,
                    SUM(c.status = 'ativo') AS ativos,
                    SUM(c.status = 'encerrado') AS encerrados
               FROM ubs b
               LEFT JOIN casos c ON c.ubs_id = b.id
              GROUP BY b.id, b.nome
              ORDER BY b.nome"
        );
    }
}
