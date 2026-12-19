<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Repositories\CasoRepositorio;
use App\Services\Radar;

final class RadarController
{
    public static function index(): void
    {
        $ubs = (int) Auth::ubsId();
        View::render('radar/index', [
            'pendencias' => Radar::pendencias($ubs),
            'totalCasos' => count(CasoRepositorio::ativosDaUbs($ubs)),
        ], 'Radar do dia');
    }
}
