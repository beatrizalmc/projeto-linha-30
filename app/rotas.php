<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\CasoController;
use App\Controllers\GestanteController;
use App\Controllers\PainelController;
use App\Controllers\RadarController;
use App\Core\Auth;
use App\Core\Router;

$E = [Auth::PERFIL_ENFERMEIRA];
$G = [Auth::PERFIL_GESTORA];

$r = new Router();
$r->add('GET',  '/login', [AuthController::class, 'formulario'], null);
$r->add('POST', '/login', [AuthController::class, 'entrar'], null);
$r->add('POST', '/sair',  [AuthController::class, 'sair']);
$r->add('GET',  '/',      [AuthController::class, 'inicio']);
$r->add('GET',  '/radar', [RadarController::class, 'index'], $E);
$r->add('GET',  '/casos/{id}', [CasoController::class, 'mostrar'], $E);
$r->add('GET',  '/gestantes/nova', [GestanteController::class, 'nova'], $E);
$r->add('POST', '/gestantes', [GestanteController::class, 'criar'], $E);
$r->add('POST', '/casos/{id}/esquemas', [CasoController::class, 'iniciarEsquema'], $E);
$r->add('POST', '/casos/{id}/reinicio', [CasoController::class, 'reiniciar'], $E);
$r->add('POST', '/casos/{id}/doses', [CasoController::class, 'registrarDose'], $E);
$r->add('POST', '/casos/{id}/exames', [CasoController::class, 'registrarExame'], $E);
$r->add('POST', '/casos/{id}/parcerias', [CasoController::class, 'novaParceria'], $E);
$r->add('POST', '/casos/{id}/parcerias/{pid}', [CasoController::class, 'atualizarParceria'], $E);
$r->add('POST', '/casos/{id}/avaliacoes', [CasoController::class, 'registrarAvaliacao'], $E);
$r->add('POST', '/casos/{id}/laudo', [CasoController::class, 'lerLaudo'], $E);
$r->add('POST', '/casos/{id}/laudo/descartar', [CasoController::class, 'descartarLaudo'], $E);
$r->add('POST', '/casos/{id}/encerramento', [CasoController::class, 'encerrar'], $E);
$r->add('GET',  '/painel', [PainelController::class, 'index'], $G);

return $r;
