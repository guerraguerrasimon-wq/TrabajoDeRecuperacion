<?php

declare(strict_types=1);

use App\Controllers\Api\AprendizApiController;
use App\Controllers\Api\HealthController;
use App\Middleware\ApiKeyMiddleware;

/** @var App\Core\Router $router */

$router->get('/api', [HealthController::class, 'info']);
$router->get('/api/health', [HealthController::class, 'index']);

$router->get('/api/aprendices', [AprendizApiController::class, 'index']);
$router->get('/api/aprendices/{id}', [AprendizApiController::class, 'show']);

$router->post('/api/aprendices', [AprendizApiController::class, 'store'], [[ApiKeyMiddleware::class, 'handle']]);
$router->put('/api/aprendices/{id}', [AprendizApiController::class, 'update'], [[ApiKeyMiddleware::class, 'handle']]);
$router->delete('/api/aprendices/{id}', [AprendizApiController::class, 'destroy'], [[ApiKeyMiddleware::class, 'handle']]);
