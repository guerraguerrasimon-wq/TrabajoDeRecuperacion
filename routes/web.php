<?php

declare(strict_types=1);

use App\Controllers\AprendizController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\ReporteController;
use App\Middleware\AuthMiddleware;

/** @var App\Core\Router $router */

$router->get('/', [AuthController::class, 'showLogin']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout'], [[AuthMiddleware::class, 'handle']]);

$router->get('/dashboard', [DashboardController::class, 'index'], [[AuthMiddleware::class, 'handle']]);

$router->get('/aprendices', [AprendizController::class, 'index'], [[AuthMiddleware::class, 'handle']]);
$router->get('/aprendices/create', [AprendizController::class, 'create'], [[AuthMiddleware::class, 'handle']]);
$router->post('/aprendices', [AprendizController::class, 'store'], [[AuthMiddleware::class, 'handle']]);
$router->get('/aprendices/{id}', [AprendizController::class, 'show'], [[AuthMiddleware::class, 'handle']]);
$router->get('/aprendices/{id}/edit', [AprendizController::class, 'edit'], [[AuthMiddleware::class, 'handle']]);
$router->post('/aprendices/{id}', [AprendizController::class, 'update'], [[AuthMiddleware::class, 'handle']]);
$router->post('/aprendices/{id}/delete', [AprendizController::class, 'destroy'], [[AuthMiddleware::class, 'handle']]);

$router->get('/reportes', [ReporteController::class, 'index'], [[AuthMiddleware::class, 'handle']]);
$router->get('/reportes/imprimir', [ReporteController::class, 'print'], [[AuthMiddleware::class, 'handle']]);
$router->get('/reportes/exportar', [ReporteController::class, 'export'], [[AuthMiddleware::class, 'handle']]);
