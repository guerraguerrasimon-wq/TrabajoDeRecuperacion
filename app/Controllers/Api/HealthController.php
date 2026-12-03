<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Config;
use App\Core\Database;
use App\Models\Aprendiz;
use Throwable;

final class HealthController extends ApiController
{
    public function index(): never
    {
        try {
            $pdo = Database::connection();
            $pdo->query('SELECT 1');
            $stats = Aprendiz::stats();
        } catch (Throwable $exception) {
            $this->error('El servidor está activo, pero no fue posible conectar con MySQL.', 503, [], [
                'database' => 'disconnected',
                'timestamp' => date('c'),
            ]);
        }

        $this->success([
            'status' => 'ok',
            'service' => 'Plan de Mejoramiento ADSO API',
            'version' => (string) Config::get('app.version', '1.0.0'),
            'database' => 'connected',
            'totals' => $stats,
            'timestamp' => date('c'),
        ], 'API y base de datos funcionando correctamente.');
    }

    public function info(): never
    {
        $this->success([
            'name' => 'API REST - Plan de Mejoramiento ADSO',
            'version' => (string) Config::get('app.version', '1.0.0'),
            'authentication' => 'GET público. POST, PUT y DELETE requieren X-API-Key.',
            'endpoints' => [
                ['method' => 'GET', 'path' => '/api/health', 'description' => 'Estado de la API y MySQL'],
                ['method' => 'GET', 'path' => '/api/aprendices', 'description' => 'Listar y filtrar aprendices'],
                ['method' => 'GET', 'path' => '/api/aprendices/{id}', 'description' => 'Consultar un aprendiz'],
                ['method' => 'POST', 'path' => '/api/aprendices', 'description' => 'Crear aprendiz (requiere API key)'],
                ['method' => 'PUT', 'path' => '/api/aprendices/{id}', 'description' => 'Actualizar aprendiz (requiere API key)'],
                ['method' => 'DELETE', 'path' => '/api/aprendices/{id}', 'description' => 'Eliminar aprendiz (requiere API key)'],
            ],
            'filters' => ['estado', 'programa', 'search', 'page', 'per_page'],
        ], 'Documentación básica de la API.');
    }
}
