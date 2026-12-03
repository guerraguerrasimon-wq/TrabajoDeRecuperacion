<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Config;
use App\Core\HttpException;
use App\Core\Request;

final class ApiKeyMiddleware
{
    /**
     * Las operaciones de escritura de la API se permiten con una sesión web válida
     * o con la cabecera X-API-Key / Authorization: Bearer.
     *
     * @param array<string, string> $params
     */
    public static function handle(array $params = []): void
    {
        if (Auth::check()) {
            return;
        }

        $provided = Request::header('X-API-Key') ?? Request::bearerToken();
        $expected = (string) Config::get('api.key', '');

        if ($provided === null || $provided === '' || !hash_equals($expected, $provided)) {
            throw new HttpException(
                401,
                'No autorizado. Envía una cabecera X-API-Key válida para modificar datos.',
                ['WWW-Authenticate' => 'Bearer']
            );
        }
    }
}
