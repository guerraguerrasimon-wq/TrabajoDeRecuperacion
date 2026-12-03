<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private static ?string $basePath = null;

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function basePath(): string
    {
        if (self::$basePath !== null) {
            return self::$basePath;
        }

        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $base = str_replace('\\', '/', dirname($script));
        $base = rtrim($base, '/');

        if ($base === '.' || $base === '/') {
            $base = '';
        }

        self::$basePath = $base;
        return self::$basePath;
    }

    public static function path(): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $uri = is_string($uri) ? rawurldecode($uri) : '/';
        $base = self::basePath();

        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }

        $uri = '/' . ltrim($uri, '/');

        if ($uri !== '/' && str_ends_with($uri, '/')) {
            $uri = rtrim($uri, '/');
        }

        return $uri;
    }

    public static function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $_POST)) {
            return $_POST[$key];
        }

        return $_GET[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return array_merge($_GET, $_POST);
    }

    public static function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    public static function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));

        if (isset($_SERVER[$key])) {
            return (string) $_SERVER[$key];
        }

        if (strcasecmp($name, 'Content-Type') === 0 && isset($_SERVER['CONTENT_TYPE'])) {
            return (string) $_SERVER['CONTENT_TYPE'];
        }

        return null;
    }

    public static function contentType(): string
    {
        return strtolower(trim(explode(';', (string) self::header('Content-Type'))[0]));
    }

    public static function isJson(): bool
    {
        return self::contentType() === 'application/json';
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function json(): ?array
    {
        static $cached = null;
        static $read = false;

        if ($read) {
            return $cached;
        }

        $read = true;
        $raw = file_get_contents('php://input');

        if ($raw === false || trim($raw) === '') {
            return $cached = null;
        }

        // Algunos clientes agregan BOM UTF-8; json_decode no lo acepta.
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $decoded = json_decode($raw, true);
        return $cached = is_array($decoded) ? $decoded : null;
    }

    public static function bearerToken(): ?string
    {
        $authorization = self::header('Authorization');

        if ($authorization && preg_match('/^Bearer\s+(.+)$/i', $authorization, $matches)) {
            return trim($matches[1]);
        }

        return null;
    }

    public static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    }

    public static function isApi(): bool
    {
        return str_starts_with(self::path(), '/api');
    }
}
