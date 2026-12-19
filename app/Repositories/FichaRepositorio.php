<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Db;

/** Dados de um caso já autorizado (o chamador verificou a UBS antes). */
final class FichaRepositorio
{
    /** @return list<array<string,mixed>> esquemas com suas doses ativas */
    public static function esquemas(int $casoId): array
    {
        $esquemas = Db::linhas('SELECT * FROM esquemas WHERE caso_id = ? ORDER BY numero', [$casoId]);
        foreach ($esquemas as &$e) {
            $e['doses'] = Db::linhas(
                "SELECT * FROM doses WHERE esquema_id = ? AND status_registro = 'ativo' ORDER BY numero_dose",
                [$e['id']]
            );
        }
        return $esquemas;
    }

    public static function esquemaVigente(int $casoId): ?array
    {
        return Db::linha("SELECT * FROM esquemas WHERE caso_id = ? AND status = 'em_andamento' ORDER BY numero DESC LIMIT 1", [$casoId]);
    }

    public static function exames(int $casoId): array
    {
        return Db::linhas(
            "SELECT * FROM exames WHERE caso_id = ? AND status_registro = 'ativo' ORDER BY data_coleta, id",
            [$casoId]
        );
    }

    public static function parcerias(int $casoId): array
    {
        return Db::linhas('SELECT * FROM parcerias WHERE caso_id = ? ORDER BY id', [$casoId]);
    }

    public static function avaliacoes(int $casoId): array
    {
        return Db::linhas(
            "SELECT * FROM avaliacoes_clinicas WHERE caso_id = ? AND status_registro = 'ativo' ORDER BY data_avaliacao DESC, id DESC",
            [$casoId]
        );
    }
}
