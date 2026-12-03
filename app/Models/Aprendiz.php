<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class Aprendiz
{
    /**
     * @param array{search?: string, estado?: string, programa?: string} $filters
     * @return array{0: string, 1: array<string, mixed>}
     */
    private static function buildWhere(array $filters): array
    {
        $where = [];
        $params = [];

        $estado = trim((string) ($filters['estado'] ?? ''));
        if (in_array($estado, ['Activo', 'Inactivo'], true)) {
            $where[] = 'estado = :estado';
            $params[':estado'] = $estado;
        }

        $programa = trim((string) ($filters['programa'] ?? ''));
        if ($programa !== '') {
            $where[] = 'programa = :programa';
            $params[':programa'] = $programa;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = '(documento LIKE :search_documento OR nombre LIKE :search_nombre OR correo LIKE :search_correo)';
            $like = '%' . $search . '%';
            $params[':search_documento'] = $like;
            $params[':search_nombre'] = $like;
            $params[':search_correo'] = $like;
        }

        return [$where === [] ? '' : ' WHERE ' . implode(' AND ', $where), $params];
    }

    /**
     * @param array{search?: string, estado?: string, programa?: string} $filters
     */
    public static function count(array $filters = []): int
    {
        [$where, $params] = self::buildWhere($filters);
        $statement = Database::connection()->prepare('SELECT COUNT(*) FROM aprendices' . $where);
        $statement->execute($params);
        return (int) $statement->fetchColumn();
    }

    /**
     * @param array{search?: string, estado?: string, programa?: string} $filters
     * @return array<int, array<string, mixed>>
     */
    public static function all(array $filters = [], int $page = 1, int $perPage = 10): array
    {
        [$where, $params] = self::buildWhere($filters);
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $sql = 'SELECT * FROM aprendices' . $where . ' ORDER BY nombre ASC, id ASC LIMIT :limit OFFSET :offset';
        $statement = Database::connection()->prepare($sql);

        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }

        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    /**
     * @param array{search?: string, estado?: string, programa?: string} $filters
     * @return array<int, array<string, mixed>>
     */
    public static function report(array $filters = []): array
    {
        [$where, $params] = self::buildWhere($filters);
        $statement = Database::connection()->prepare(
            'SELECT documento, nombre, correo, programa, estado FROM aprendices' . $where . ' ORDER BY nombre ASC, id ASC'
        );
        $statement->execute($params);
        return $statement->fetchAll();
    }

    /**
     * @param array{search?: string, estado?: string, programa?: string} $filters
     * @return array{total: int, activos: int, inactivos: int, programas: int}
     */
    public static function stats(array $filters = []): array
    {
        [$where, $params] = self::buildWhere($filters);
        $statement = Database::connection()->prepare(
            'SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN estado = "Activo" THEN 1 ELSE 0 END) AS activos,
                SUM(CASE WHEN estado = "Inactivo" THEN 1 ELSE 0 END) AS inactivos,
                COUNT(DISTINCT programa) AS programas
             FROM aprendices' . $where
        );
        $statement->execute($params);
        $row = $statement->fetch() ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'activos' => (int) ($row['activos'] ?? 0),
            'inactivos' => (int) ($row['inactivos'] ?? 0),
            'programas' => (int) ($row['programas'] ?? 0),
        ];
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM aprendices WHERE id = :id LIMIT 1');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();
        return $row ?: null;
    }

    public static function findByDocumento(string $documento): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM aprendices WHERE documento = :documento LIMIT 1');
        $statement->bindValue(':documento', $documento);
        $statement->execute();
        $row = $statement->fetch();
        return $row ?: null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO aprendices (documento, nombre, correo, programa, estado, created_at, updated_at)
             VALUES (:documento, :nombre, :correo, :programa, :estado, NOW(), NOW())'
        );

        $statement->execute([
            ':documento' => (string) $data['documento'],
            ':nombre' => (string) $data['nombre'],
            ':correo' => (string) $data['correo'],
            ':programa' => (string) $data['programa'],
            ':estado' => (string) $data['estado'],
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function update(int $id, array $data): bool
    {
        $statement = Database::connection()->prepare(
            'UPDATE aprendices
             SET documento = :documento,
                 nombre = :nombre,
                 correo = :correo,
                 programa = :programa,
                 estado = :estado,
                 updated_at = NOW()
             WHERE id = :id'
        );

        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':documento', (string) $data['documento']);
        $statement->bindValue(':nombre', (string) $data['nombre']);
        $statement->bindValue(':correo', (string) $data['correo']);
        $statement->bindValue(':programa', (string) $data['programa']);
        $statement->bindValue(':estado', (string) $data['estado']);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    public static function delete(int $id): bool
    {
        $statement = Database::connection()->prepare('DELETE FROM aprendices WHERE id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        return $statement->rowCount() > 0;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function latest(int $limit = 6): array
    {
        $limit = max(1, min(50, $limit));
        $statement = Database::connection()->prepare(
            'SELECT * FROM aprendices ORDER BY created_at DESC, id DESC LIMIT :limit'
        );
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    /**
     * @return array<int, string>
     */
    public static function programas(): array
    {
        $rows = Database::connection()
            ->query('SELECT DISTINCT programa FROM aprendices ORDER BY programa ASC')
            ->fetchAll(PDO::FETCH_COLUMN);

        return array_values(array_filter(array_map('strval', $rows), static fn (string $p): bool => $p !== ''));
    }

    /**
     * @return array<int, array{programa: string, total: int, activos: int}>
     */
    public static function porPrograma(): array
    {
        $statement = Database::connection()->query(
            'SELECT programa,
                    COUNT(*) AS total,
                    SUM(CASE WHEN estado = "Activo" THEN 1 ELSE 0 END) AS activos
             FROM aprendices
             GROUP BY programa
             ORDER BY total DESC, programa ASC'
        );

        return array_map(static fn (array $row): array => [
            'programa' => (string) $row['programa'],
            'total' => (int) $row['total'],
            'activos' => (int) $row['activos'],
        ], $statement->fetchAll());
    }
}
