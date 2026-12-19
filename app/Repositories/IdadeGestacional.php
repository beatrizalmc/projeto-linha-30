<?php
declare(strict_types=1);

namespace App\Repositories;

/** Cálculo da IG a partir da referência (DUM ou USG), RF05. */
final class IdadeGestacional
{
    /** @return array{semanas:int, dias:int} */
    public static function naData(string $refData, int $refSemanas, int $refDias, string $data): array
    {
        $diasNaRef = $refSemanas * 7 + $refDias;
        $diff = (int) ((strtotime($data) - strtotime($refData)) / 86400);
        $total = max(0, $diasNaRef + $diff);
        return ['semanas' => intdiv($total, 7), 'dias' => $total % 7];
    }

    public static function dpp(string $refData, int $refSemanas, int $refDias): string
    {
        $faltam = 280 - ($refSemanas * 7 + $refDias);
        return date('Y-m-d', strtotime($refData . ' +' . $faltam . ' days'));
    }
}
