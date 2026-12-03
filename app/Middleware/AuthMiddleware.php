<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class AuthMiddleware
{
    /**
     * @param array<string, string> $params
     */
    public static function handle(array $params = []): void
    {
        if (Auth::check()) {
            return;
        }

        $path = Request::path();
        $query = $_SERVER['QUERY_STRING'] ?? '';

        if ($query !== '') {
            $path .= '?' . $query;
        }

        Auth::setIntended($path);
        Session::flash('error', 'Debes iniciar sesión para acceder a esta sección.');
        Response::redirect('/login');
    }
}
