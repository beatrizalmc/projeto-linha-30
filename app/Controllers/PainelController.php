<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Repositories\CasoRepositorio;

final class PainelController
{
    public static function index(): void
    {
        View::render('painel/index', ['porUbs' => CasoRepositorio::contagemPorUbs()], 'Painel da gestão');
    }
}
