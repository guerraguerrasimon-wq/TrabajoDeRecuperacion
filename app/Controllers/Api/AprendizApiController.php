<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\ValidationException;
use App\Models\Aprendiz;
use App\Support\AprendizValidator;
use PDOException;

final class AprendizApiController extends ApiController
{
    public function index(): never
    {
        $estado = trim((string) Request::query('estado', ''));
        $programa = trim((string) Request::query('programa', ''));
        $search = trim((string) Request::query('search', ''));

        $errors = [];

        if ($estado !== '' && !in_array($estado, ['Activo', 'Inactivo'], true)) {
            $errors['estado'] = 'El estado debe ser Activo o Inactivo.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors, 'Los filtros enviados no son válidos.');
        }

        $filters = [
            'estado' => $estado,
            'programa' => $programa,
            'search' => $search,
        ];

        $page = max(1, (int) Request::query('page', 1));
        $perPage = max(1, min(100, (int) Request::query('per_page', 50)));
        $total = Aprendiz::count($filters);
        $totalPages = max(1, (int) ceil($total / $perPage));

        $this->success(
            Aprendiz::all($filters, $page, $perPage),
            'Aprendices consultados correctamente.',
            200,
            [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => $totalPages,
                'filters' => array_filter($filters, static fn (string $value): bool => $value !== ''),
            ]
        );
    }

    public function show(int $id): never
    {
        $aprendiz = Aprendiz::find($id);

        if ($aprendiz === null) {
            $this->error('Aprendiz no encontrado.', 404, [], ['id' => $id]);
        }

        $this->success($aprendiz, 'Aprendiz consultado correctamente.');
    }

    public function store(): never
    {
        $data = $this->jsonPayload();

        [$errors, $clean] = AprendizValidator::validate($data);

        if ($errors !== []) {
            throw new ValidationException($errors, 'No fue posible crear el aprendiz. Revisa los datos enviados.');
        }

        try {
            $id = Aprendiz::create($clean);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new ValidationException(['documento' => 'Ya existe un aprendiz con este documento.'], 'El documento ya está registrado.');
            }
            throw $exception;
        }

        $aprendiz = Aprendiz::find($id);

        $this->success(
            $aprendiz ?? $clean,
            'Aprendiz creado correctamente.',
            201,
            [],
            ['Location' => url('/api/aprendices/' . $id)]
        );
    }

    public function update(int $id): never
    {
        $aprendiz = Aprendiz::find($id);

        if ($aprendiz === null) {
            $this->error('Aprendiz no encontrado.', 404, [], ['id' => $id]);
        }

        $data = $this->jsonPayload();

        [$errors, $clean] = AprendizValidator::validate($data, $id);

        if ($errors !== []) {
            throw new ValidationException($errors, 'No fue posible actualizar el aprendiz. Revisa los datos enviados.');
        }

        try {
            Aprendiz::update($id, $clean);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new ValidationException(['documento' => 'Ya existe otro aprendiz con este documento.'], 'El documento ya está registrado.');
            }
            throw $exception;
        }

        $this->success(Aprendiz::find($id) ?? $clean, 'Aprendiz actualizado correctamente.');
    }

    public function destroy(int $id): never
    {
        $aprendiz = Aprendiz::find($id);

        if ($aprendiz === null) {
            $this->error('Aprendiz no encontrado.', 404, [], ['id' => $id]);
        }

        Aprendiz::delete($id);

        $this->success(
            ['id' => $id, 'documento' => $aprendiz['documento'], 'nombre' => $aprendiz['nombre']],
            'Aprendiz eliminado correctamente.'
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonPayload(): array
    {
        if (!Request::isJson()) {
            throw new HttpException(415, 'El contenido debe enviarse como application/json.');
        }

        $data = Request::json();

        if ($data === null) {
            throw new HttpException(400, 'El cuerpo JSON está vacío o tiene un formato inválido.');
        }

        return $data;
    }
}
