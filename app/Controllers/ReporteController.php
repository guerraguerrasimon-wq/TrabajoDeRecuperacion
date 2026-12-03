<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\Aprendiz;

final class ReporteController extends Controller
{
    /**
     * @return array{search: string, estado: string, programa: string}
     */
    private function filters(): array
    {
        return [
            'search' => trim((string) Request::query('search', '')),
            'estado' => trim((string) Request::query('estado', '')),
            'programa' => trim((string) Request::query('programa', '')),
        ];
    }

    /**
     * @param array{search: string, estado: string, programa: string} $filters
     */
    private function filtersLabel(array $filters): string
    {
        $parts = [];

        if ($filters['estado'] !== '') {
            $parts[] = 'Estado: ' . $filters['estado'];
        }

        if ($filters['programa'] !== '') {
            $parts[] = 'Programa: ' . $filters['programa'];
        }

        if ($filters['search'] !== '') {
            $parts[] = 'Búsqueda: "' . $filters['search'] . '"';
        }

        return $parts === [] ? 'Todos los registros' : implode(' · ', $parts);
    }

    public function index(): void
    {
        $filters = $this->filters();

        $this->render('reportes.index', [
            'title' => 'Reportes',
            'subtitle' => 'Información real almacenada en MySQL, con filtros y exportación',
            'active' => 'reportes',
            'aprendices' => Aprendiz::report($filters),
            'stats' => Aprendiz::stats($filters),
            'globalStats' => Aprendiz::stats(),
            'programas' => Aprendiz::programas(),
            'filters' => $filters,
            'filtersLabel' => $this->filtersLabel($filters),
        ]);
    }

    public function print(): void
    {
        $filters = $this->filters();

        $this->render('reportes.print', [
            'title' => 'Reporte de aprendices',
            'aprendices' => Aprendiz::report($filters),
            'stats' => Aprendiz::stats($filters),
            'globalStats' => Aprendiz::stats(),
            'filters' => $filters,
            'filtersLabel' => $this->filtersLabel($filters),
            'generatedAt' => date('d/m/Y H:i:s'),
        ], 'layouts.print');
    }

    public function export(): never
    {
        $filters = $this->filters();
        $records = Aprendiz::report($filters);
        $stats = Aprendiz::stats($filters);

        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            $this->abort(500, 'No fue posible preparar el archivo de exportación.');
        }

        // BOM para que Excel reconozca UTF-8 y separador ; habitual en español.
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, ['Documento', 'Nombre', 'Correo', 'Programa', 'Estado'], ';');

        foreach ($records as $record) {
            fputcsv($stream, [
                $record['documento'],
                $record['nombre'],
                $record['correo'],
                $record['programa'],
                $record['estado'],
            ], ';');
        }

        fputcsv($stream, [], ';');
        fputcsv($stream, ['Total registros', (string) $stats['total']], ';');
        fputcsv($stream, ['Activos', (string) $stats['activos']], ';');
        fputcsv($stream, ['Inactivos', (string) $stats['inactivos']], ';');

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        $filename = 'reporte_aprendices_' . date('Ymd_His') . '.csv';

        Response::download($filename, $csv, 'text/csv; charset=UTF-8');
    }
}
