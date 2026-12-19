<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Http;
use App\Core\Session;
use App\Core\View;

final class AuthController
{
    public static function formulario(): void
    {
        if (Auth::usuario() !== null) {
            Http::redirecionar('');
        }
        Http::semCache();
        View::render('auth/login', [
            'erro'  => Session::flash('erro'),
            'aviso' => Session::flash('aviso'),
            'email' => Session::flash('email') ?? '',
        ], 'Entrar', 'layout_publico');
    }

    public static function entrar(): void
    {
        $email = (string) ($_POST['email'] ?? '');
        $erro = Auth::entrar($email, (string) ($_POST['senha'] ?? ''));
        if ($erro !== null) {
            Session::flash('erro', $erro);
            Session::flash('email', $email);
            Http::redirecionar('login');
        }
        Http::redirecionar('');
    }

    public static function sair(): void
    {
        Auth::sair();
        Session::iniciar();
        Session::flash('aviso', 'Você saiu do sistema.');
        Http::redirecionar('login');
    }

    public static function inicio(): void
    {
        Http::redirecionar(Auth::perfil() === Auth::PERFIL_GESTORA ? 'painel' : 'radar');
    }
}
