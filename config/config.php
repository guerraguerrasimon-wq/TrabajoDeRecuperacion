<?php

declare(strict_types=1);

/**
 * Carga un archivo .env sencillo (clave=valor) sin depender de Composer.
 */
$envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
$values = [];

if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        $values[$key] = $value;
    }
}

$env = static function (string $key, mixed $default = null) use ($values): mixed {
    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return $value;
    }

    return array_key_exists($key, $values) ? $values[$key] : $default;
};

$debug = filter_var($env('APP_DEBUG', 'true'), FILTER_VALIDATE_BOOL);

return [
    'app' => [
        'name' => (string) $env('APP_NAME', 'Plan de Mejoramiento ADSO'),
        'env' => (string) $env('APP_ENV', 'local'),
        'debug' => $debug,
        'url' => rtrim((string) $env('APP_URL', 'http://127.0.0.1:8000'), '/'),
        'timezone' => (string) $env('APP_TIMEZONE', 'America/Bogota'),
        'version' => '1.0.0',
    ],
    'db' => [
        'host' => (string) $env('DB_HOST', '127.0.0.1'),
        'port' => (int) $env('DB_PORT', 3306),
        'database' => (string) $env('DB_DATABASE', 'plan_mejora_adso'),
        'username' => (string) $env('DB_USERNAME', 'root'),
        'password' => (string) $env('DB_PASSWORD', ''),
        'charset' => 'utf8mb4',
    ],
    'session' => [
        'name' => (string) $env('SESSION_NAME', 'plan_mejora_adso_session'),
        'lifetime' => (int) $env('SESSION_LIFETIME', 7200),
    ],
    'api' => [
        'key' => (string) $env('API_KEY', 'plan-mejora-adso-api-key-2026'),
        'public_read' => true,
    ],
];
