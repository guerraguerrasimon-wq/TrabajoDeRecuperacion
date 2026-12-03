<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class User
{
    public static function findByEmail(string $email): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM usuarios WHERE correo = :correo LIMIT 1');
        $statement->bindValue(':correo', mb_strtolower(trim($email)));
        $statement->execute();
        $row = $statement->fetch();
        return $row ?: null;
    }

    public static function updateLastLogin(int $id): void
    {
        $statement = Database::connection()->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }

    public static function updatePasswordHash(int $id, string $hash): void
    {
        $statement = Database::connection()->prepare('UPDATE usuarios SET password_hash = :hash WHERE id = :id');
        $statement->bindValue(':hash', $hash);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }
}
