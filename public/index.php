<?php

declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $requestedPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $requestedPath = is_string($requestedPath) ? $requestedPath : '/';
    $staticFile = __DIR__ . $requestedPath;

    if ($requestedPath !== '/' && is_file($staticFile)) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\Api\AprendizApiController;
use App\Controllers\Api\HealthController;
use App\Controllers\AprendizController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\ReporteController;
use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\ValidationException;
use App\Core\View;
use App\Middleware\ApiKeyMiddleware;
use App\Middleware\AuthMiddleware;

$isApi = Request::isApi();

if ($isApi) {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-API-Key, Authorization');
    header('Access-Control-Max-Age: 86400');

    if (Request::method() === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

$router = new Router();
require BASE_PATH . '/routes/web.php';
require BASE_PATH . '/routes/api.php';

try {
    $router->dispatch();
} catch (ValidationException $exception) {
    if ($isApi) {
        Response::json([
            'success' => false,
            'message' => $exception->getMessage(),
            'errors' => $exception->errors(),
        ], 422);
    }

    http_response_code(422);
    View::render('errors.error', [
        'title' => 'Datos no válidos',
        'status' => 422,
        'message' => $exception->getMessage(),
        'active' => '',
    ], Auth::check() ? 'layouts/app' : 'layouts.guest');
} catch (HttpException $exception) {
    foreach ($exception->headers() as $name => $value) {
        header($name . ': ' . $value);
    }

    if ($isApi) {
        Response::json([
            'success' => false,
            'message' => $exception->getMessage(),
        ], $exception->statusCode());
    }

    http_response_code($exception->statusCode());
    View::render('errors.error', [
        'title' => match ($exception->statusCode()) {
            404 => 'Página no encontrada',
            419 => 'Sesión expirada',
            405 => 'Método no permitido',
            default => 'No fue posible completar la solicitud',
        },
        'status' => $exception->statusCode(),
        'message' => $exception->getMessage(),
        'active' => '',
    ], Auth::check() ? 'layouts/app' : 'layouts.guest');
} catch (Throwable $exception) {
    error_log(sprintf(
        "[%s] %s in %s:%d\n%s",
        date('Y-m-d H:i:s'),
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        $exception->getTraceAsString()
    ));

    if ($isApi) {
        $payload = [
            'success' => false,
            'message' => 'Ocurrió un error interno en el servidor. Intenta nuevamente.',
        ];

        if ((bool) config('app.debug', false)) {
            $payload['debug'] = $exception->getMessage();
        }

        Response::json($payload, 500);
    }

    http_response_code(500);
    View::render('errors.error', [
        'title' => 'Error interno',
        'status' => 500,
        'message' => (bool) config('app.debug', false)
            ? $exception->getMessage()
            : 'Ocurrió un error interno. Consulta el log del servidor.',
        'active' => '',
    ], Auth::check() ? 'layouts/app' : 'layouts.guest');
}
