<?php
declare(strict_types=1);

namespace App\Core;

/** Lê os parâmetros das regras R e V da tabela parametros_clinicos (RF36). */
final class Parametros
{
    /** @var array<string, string>|null */
    private static ?array $cache = null;

    public static function int(string $chave, int $padrao): int
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (Db::linhas('SELECT chave, valor FROM parametros_clinicos') as $p) {
                self::$cache[$p['chave']] = $p['valor'];
            }
        }
        return isset(self::$cache[$chave]) ? (int) self::$cache[$chave] : $padrao;
    }
}
