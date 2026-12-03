<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

/**
 * Escapa cualquier valor antes de imprimirlo en HTML.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $base = Request::basePath();
    $path = ltrim($path, '/');

    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }

    return ($base === '' ? '' : $base) . '/' . $path;
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function api_url(string $path = ''): string
{
    return rtrim((string) config('app.url'), '/') . '/api/' . ltrim($path, '/');
}

function csrf_token(): string
{
    return Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function old(string $key, mixed $default = ''): mixed
{
    $old = Session::get('old', []);
    return is_array($old) && array_key_exists($key, $old) ? $old[$key] : $default;
}

/**
 * @return array<string, string>
 */
function validation_errors(): array
{
    $errors = Session::get('errors', []);
    return is_array($errors) ? $errors : [];
}

function has_error(string $field): bool
{
    return array_key_exists($field, validation_errors());
}

function error_for(string $field): string
{
    return validation_errors()[$field] ?? '';
}

function auth_user(): ?array
{
    return Auth::user();
}

function format_date(?string $date, string $format = 'd/m/Y H:i'): string
{
    if (!$date) {
        return '—';
    }

    $timestamp = strtotime($date);
    return $timestamp ? date($format, $timestamp) : '—';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';

    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }

    return $initials !== '' ? $initials : 'U';
}

function nav_active(string $prefix): bool
{
    $path = Request::path();

    if ($prefix === '/dashboard') {
        return $path === '/' || $path === '/dashboard';
    }

    return $path === $prefix || str_starts_with($path, $prefix . '/');
}

function query_url(array $params): string
{
    $current = $_GET;
    foreach ($params as $key => $value) {
        if ($value === null || $value === '') {
            unset($current[$key]);
        } else {
            $current[$key] = $value;
        }
    }

    $query = http_build_query($current);
    return $query === '' ? Request::path() : Request::path() . '?' . $query;
}

function redirect_back(string $fallback): string
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    if ($referer !== '') {
        $path = parse_url($referer, PHP_URL_PATH) ?: '';
        $query = parse_url($referer, PHP_URL_QUERY);
        if ($path !== '') {
            return $path . ($query ? '?' . $query : '');
        }
    }

    return $fallback;
}
