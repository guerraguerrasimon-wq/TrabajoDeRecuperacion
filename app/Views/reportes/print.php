<?php
$queryString = http_build_query(array_filter($filters, static fn (string $value): bool => $value !== ''));
$querySuffix = $queryString !== '' ? '?' . $queryString : '';
?>
<div class="print-actions no-print">
    <a href="<?= e(url('/reportes' . $querySuffix)) ?>" class="btn btn-soft">
        <i class="bi bi-arrow-left"></i> Volver
    </a>
    <button type="button" class="btn btn-sena" onclick="window.print()">
        <i class="bi bi-printer"></i> Imprimir / Guardar PDF
    </button>
</div>

<div class="print-document">
    <header class="print-header">
        <div class="print-brand">
            <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
            <div>
                <strong>Plan de Mejoramiento ADSO</strong>
                <span>Sistema de Gestión de Aprendices</span>
            </div>
        </div>
        <div class="print-meta">
            <div><strong>Reporte de aprendices</strong></div>
            <div>Generado: <?= e($generatedAt) ?></div>
            <div>Filtro: <?= e($filtersLabel) ?></div>
        </div>
    </header>

    <h1 class="print-title">Reporte general de aprendices</h1>
    <p class="print-subtitle">
        Información consultada directamente desde MySQL. Documento generado para evidenciar
        la Actividad 5 del Plan de Mejoramiento ADSO.
    </p>

    <div class="print-stats">
        <div class="print-stat">
            <span>Registros del reporte</span>
            <strong><?= e($stats['total']) ?></strong>
        </div>
        <div class="print-stat">
            <span>Activos</span>
            <strong><?= e($stats['activos']) ?></strong>
        </div>
        <div class="print-stat">
            <span>Inactivos</span>
            <strong><?= e($stats['inactivos']) ?></strong>
        </div>
        <div class="print-stat">
            <span>Total general</span>
            <strong><?= e($globalStats['total']) ?></strong>
        </div>
    </div>

    <?php if ($aprendices === []): ?>
        <div class="print-empty">No hay aprendices que coincidan con los filtros seleccionados.</div>
    <?php else: ?>
        <table class="print-table">
            <thead>
                <tr>
                    <th style="width:13%">Documento</th>
                    <th style="width:23%">Nombre</th>
                    <th style="width:28%">Correo</th>
                    <th style="width:24%">Programa</th>
                    <th style="width:12%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($aprendices as $aprendiz): ?>
                    <tr>
                        <td><?= e($aprendiz['documento']) ?></td>
                        <td><?= e($aprendiz['nombre']) ?></td>
                        <td><?= e($aprendiz['correo']) ?></td>
                        <td><?= e($aprendiz['programa']) ?></td>
                        <td><?= e($aprendiz['estado']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <footer class="print-footer">
        <span>Plan de Mejoramiento ADSO · PHP + MySQL + API REST</span>
        <span>Total de registros del reporte: <?= e($stats['total']) ?></span>
    </footer>
</div>
