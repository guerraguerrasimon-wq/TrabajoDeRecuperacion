<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Session;
use App\Models\Aprendiz;
use App\Support\AprendizValidator;
use PDOException;

final class AprendizController extends Controller
{
    public function index(): void
    {
        $filters = [
            'search' => trim((string) Request::query('search', '')),
            'estado' => trim((string) Request::query('estado', '')),
            'programa' => trim((string) Request::query('programa', '')),
        ];

        $page = max(1, (int) Request::query('page', 1));
        $perPage = 8;
        $total = Aprendiz::count($filters);
        $totalPages = max(1, (int) ceil($total / $perPage));

        if ($page > $totalPages) {
            $page = $totalPages;
        }

        $this->render('aprendices.index', [
            'title' => 'Aprendices',
            'subtitle' => 'Administra el registro de aprendices del centro de formación',
            'active' => 'aprendices',
            'aprendices' => Aprendiz::all($filters, $page, $perPage),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'filters' => $filters,
            'programas' => Aprendiz::programas(),
            'stats' => Aprendiz::stats(),
        ]);
    }

    public function create(): void
    {
        $this->render('aprendices.create', [
            'title' => 'Nuevo aprendiz',
            'subtitle' => 'Registra un aprendiz con documento único',
            'active' => 'aprendices',
            'programas' => Aprendiz::programas(),
            'aprendiz' => [
                'documento' => '',
                'nombre' => '',
                'correo' => '',
                'programa' => '',
                'estado' => 'Activo',
            ],
        ]);
    }

    public function store(): void
    {
        $this->verifyCsrf();

        $data = [
            'documento' => trim((string) Request::input('documento', '')),
            'nombre' => trim((string) Request::input('nombre', '')),
            'correo' => mb_strtolower(trim((string) Request::input('correo', ''))),
            'programa' => trim((string) Request::input('programa', '')),
            'estado' => trim((string) Request::input('estado', 'Activo')),
        ];

        [$errors, $clean] = AprendizValidator::validate($data);

        if ($errors !== []) {
            Session::set('errors', $errors);
            Session::set('old', $data);
            Session::flash('error', 'No se pudo guardar el aprendiz. Corrige los campos marcados.');
            $this->redirect('/aprendices/create');
        }

        try {
            $id = Aprendiz::create($clean);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                Session::set('old', $data);
                Session::set('errors', ['documento' => 'Ya existe un aprendiz con ese documento.']);
                Session::flash('error', 'Ya existe un aprendiz con ese documento. No se permiten duplicados.');
                $this->redirect('/aprendices/create');
            }
            throw $exception;
        }

        Session::flash('success', 'Aprendiz registrado correctamente. Los datos ya están almacenados en MySQL.');
        $this->redirect('/aprendices/' . $id);
    }

    public function show(int $id): void
    {
        $this->render('aprendices.show', [
            'title' => 'Detalle del aprendiz',
            'subtitle' => 'Consulta la información y verifica el registro mediante la API',
            'active' => 'aprendices',
            'aprendiz' => $this->findAprendizOrFail($id),
        ]);
    }

    public function edit(int $id): void
    {
        $this->render('aprendices.edit', [
            'title' => 'Editar aprendiz',
            'subtitle' => 'Actualiza la información del registro seleccionado',
            'active' => 'aprendices',
            'aprendiz' => $this->findAprendizOrFail($id),
            'programas' => Aprendiz::programas(),
        ]);
    }

    public function update(int $id): void
    {
        $current = $this->findAprendizOrFail($id);
        $this->verifyCsrf();

        $data = [
            'documento' => trim((string) Request::input('documento', '')),
            'nombre' => trim((string) Request::input('nombre', '')),
            'correo' => mb_strtolower(trim((string) Request::input('correo', ''))),
            'programa' => trim((string) Request::input('programa', '')),
            'estado' => trim((string) Request::input('estado', 'Activo')),
        ];

        [$errors, $clean] = AprendizValidator::validate($data, (int) $current['id']);

        if ($errors !== []) {
            Session::set('errors', $errors);
            Session::set('old', $data);
            Session::flash('error', 'No se pudo actualizar el aprendiz. Corrige los campos marcados.');
            $this->redirect('/aprendices/' . $id . '/edit');
        }

        try {
            Aprendiz::update($id, $clean);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                Session::set('old', $data);
                Session::set('errors', ['documento' => 'Ya existe otro aprendiz con ese documento.']);
                Session::flash('error', 'Ya existe otro aprendiz con ese documento. No se permiten duplicados.');
                $this->redirect('/aprendices/' . $id . '/edit');
            }
            throw $exception;
        }

        Session::flash('success', 'Aprendiz actualizado correctamente. Los cambios ya están guardados en MySQL.');
        $this->redirect('/aprendices/' . $id);
    }

    public function destroy(int $id): void
    {
        $aprendiz = $this->findAprendizOrFail($id);
        $this->verifyCsrf();

        Aprendiz::delete($id);

        Session::flash('success', 'El aprendiz ' . $aprendiz['nombre'] . ' (documento ' . $aprendiz['documento'] . ') fue eliminado correctamente.');
        $this->redirect('/aprendices');
    }
}
