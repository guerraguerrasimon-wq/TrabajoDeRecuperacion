<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }

        $this->render('auth.login', [
            'title' => 'Iniciar sesión',
            'subtitle' => 'Accede al sistema de gestión de aprendices',
        ], 'layouts.guest');
    }

    public function login(): void
    {
        $this->verifyCsrf();

        $email = mb_strtolower(trim((string) Request::input('email', '')));
        $password = (string) Request::input('password', '');
        $errors = [];

        if ($email === '') {
            $errors['email'] = 'El correo electrónico es obligatorio.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Ingresa un correo electrónico válido.';
        }

        if ($password === '') {
            $errors['password'] = 'La contraseña es obligatoria.';
        }

        if ($errors !== []) {
            Session::set('errors', $errors);
            Session::set('old', ['email' => $email]);
            Session::flash('error', 'Revisa los campos marcados e intenta nuevamente.');
            $this->redirect('/login');
        }

        if (!Auth::attempt($email, $password)) {
            Session::set('old', ['email' => $email]);
            Session::flash('error', 'Correo o contraseña incorrectos. Verifica tus credenciales.');
            $this->redirect('/login');
        }

        $user = Auth::user();
        $intended = Auth::pullIntended();
        Session::flash('success', 'Bienvenido, ' . ($user['nombre'] ?? 'usuario') . '. Sesión iniciada correctamente.');

        $this->redirect($intended ?? '/dashboard');
    }

    public function logout(): void
    {
        $this->verifyCsrf();
        $user = Auth::user();

        Auth::logout();
        Session::restart();
        Session::flash('success', 'Sesión cerrada correctamente. ' . ($user ? 'Hasta pronto, ' . $user['nombre'] . '.' : ''));

        $this->redirect('/login');
    }
}
