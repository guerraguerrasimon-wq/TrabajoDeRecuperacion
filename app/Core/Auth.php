<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

final class Auth
{
    public static function attempt(string $email, string $password): bool
    {
        $user = User::findByEmail($email);

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            return false;
        }

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            User::updatePasswordHash((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        self::login($user);
        return true;
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function login(array $user): void
    {
        Session::regenerate();

        $_SESSION['auth_user'] = [
            'id' => (int) $user['id'],
            'nombre' => (string) $user['nombre'],
            'correo' => (string) $user['correo'],
            'rol' => (string) ($user['rol'] ?? 'Administrador'),
        ];
        $_SESSION['auth_time'] = time();

        User::updateLastLogin((int) $user['id']);
    }

    public static function check(): bool
    {
        Session::start();

        if (!isset($_SESSION['auth_user']) || !is_array($_SESSION['auth_user'])) {
            return false;
        }

        $lifetime = (int) Config::get('session.lifetime', 7200);
        $lastActivity = (int) ($_SESSION['auth_time'] ?? 0);

        if ($lastActivity > 0 && (time() - $lastActivity) > $lifetime) {
            self::logout(false);
            Session::flash('error', 'Tu sesión expiró por inactividad. Ingresa nuevamente.');
            return false;
        }

        $_SESSION['auth_time'] = time();
        return true;
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }

        $user = $_SESSION['auth_user'] ?? null;
        return is_array($user) ? $user : null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function logout(bool $destroy = true): void
    {
        Session::start();
        unset($_SESSION['auth_user'], $_SESSION['auth_time']);

        if ($destroy) {
            Session::destroy();
        }
    }

    public static function setIntended(string $path): void
    {
        Session::set('intended_url', $path);
    }

    public static function pullIntended(): ?string
    {
        $path = Session::get('intended_url');
        Session::remove('intended_url');
        return is_string($path) && $path !== '' ? $path : null;
    }
}
