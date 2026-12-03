<?php

$hasFilters = $filters['search'] !== '' || $filters['estado'] !== '' || $filters['programa'] !== '';
$queryString = http_build_query(array_filter($filters, static fn (string $value): bool => $value !== ''));
$querySuffix = $queryString !== '' ? '?' . $queryString : '';
$printUrl = url('/reportes/imprimir') . $querySuffix;
$exportUrl = url('/reportes/exportar') . $querySuffix;
?>
<div class="page-heading">
    <div>
        <h2>Reporte de aprendices</h2>
        <p>Consulta información real de MySQL, aplica filtros, imprime o exporta a CSV.</p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e($exportUrl) ?>" class="btn btn-outline-sena">
            <i class="bi bi-filetype-csv"></i> Exportar CSV
        </a>
        <a href="<?= e($printUrl) ?>" target="_blank" class="btn btn-sena">
            <i class="bi bi-printer"></i> Imprimir / PDF
        </a>
    </div>
</div>

<form method="get" action="<?= e(url('/reportes')) ?>" class="filter-card">
    <div class="row g-2 align-items-end">
        <div class="col-lg-4">
            <label class="form-label" for="search">Buscar</label>
            <div class="search-box">
                <i class="bi bi-search"></i>
                <input
                    type="search"
                    class="form-control"
                    id="search"
                    name="search"
                    value="<?= e($filters['search']) ?>"
                    placeholder="Documento, nombre o correo"
                >
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="estado">Estado</label>
            <select class="form-select" id="estado" name="estado" data-auto-submit>
                <option value="">Todos</option>
                <option value="Activo" <?= $filters['estado'] === 'Activo' ? 'selected' : '' ?>>Activo</option>
                <option value="Inactivo" <?= $filters['estado'] === 'Inactivo' ? 'selected' : '' ?>>Inactivo</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-3">
            <label class="form-label" for="programa">Programa</label>
            <select class="form-select" id="programa" name="programa" data-auto-submit>
                <option value="">Todos los programas</option>
                <?php foreach ($programas as $programa): ?>
                    <option value="<?= e($programa) ?>" <?= $filters['programa'] === $programa ? 'selected' : '' ?>>
                        <?= e($programa) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-3 d-flex gap-2">
            <button type="submit" class="btn btn-sena flex-grow-1">
                <i class="bi bi-funnel"></i> Aplicar filtros
            </button>
            <?php if ($hasFilters): ?>
                <a href="<?= e(url('/reportes')) ?>" class="btn btn-soft" title="Limpiar filtros">
                    <i class="bi bi-x-lg"></i>
                </a>
            <?php endif; ?>
        </div>
    </div>
</form>

<div class="stat-grid">
    <div class="stat-card green">
        <div class="stat-icon"><i class="bi bi-funnel-fill"></i></div>
        <div>
            <p class="stat-label">Registros filtrados</p>
            <p class="stat-value"><?= e($stats['total']) ?></p>
            <p class="stat-note">Coinciden con el filtro actual</p>
        </div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon"><i class="bi bi-person-check-fill"></i></div>
        <div>
            <p class="stat-label">Activos del filtro</p>
            <p class="stat-value"><?= e($stats['activos']) ?></p>
            <p class="stat-note">Estado Activo</p>
        </div>
    </div>
    <div class="stat-card amber">
        <div class="stat-icon"><i class="bi bi-person-dash-fill"></i></div>
        <div>
            <p class="stat-label">Inactivos del filtro</p>
            <p class="stat-value"><?= e($stats['inactivos']) ?></p>
            <p class="stat-note">Estado Inactivo</p>
        </div>
    </div>
    <div class="stat-card rose">
        <div class="stat-icon"><i class="bi bi-database-fill"></i></div>
        <div>
            <p class="stat-label">Total general</p>
            <p class="stat-value"><?= e($globalStats['total']) ?></p>
            <p class="stat-note">Todos los registros en MySQL</p>
        </div>
    </div>
</div>

<div class="content-card">
    <div class="content-card-header">
        <div>
            <h3>Reporte generado</h3>
            <p>
                <i class="bi bi-funnel me-1"></i><?= e($filtersLabel) ?>
                · <?= e($stats['total']) ?> registro<?= $stats['total'] === 1 ? '' : 's' ?>
            </p>
        </div>
        <div class="report-summary">
            <span class="report-chip"><i class="bi bi-database-check"></i> Datos desde MySQL</span>
            <span class="report-chip"><i class="bi bi-clock"></i> <?= e(date('d/m/Y H:i')) ?></span>
        </div>
    </div>

    <?php if ($aprendices === []): ?>
        <div class="empty-state">
            <span class="empty-icon"><i class="bi bi-file-earmark-x"></i></span>
            <h3>No hay registros para este reporte</h3>
            <p>Los filtros seleccionados no coinciden con ningún aprendiz almacenado. Ajusta los filtros e intenta nuevamente.</p>
            <a href="<?= e(url('/reportes')) ?>" class="btn btn-outline-sena"><i class="bi bi-x-circle"></i> Limpiar filtros</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-app align-middle">
                <thead>
                    <tr>
                        <th>Documento</th>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Programa</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($aprendices as $aprendiz): ?>
                        <tr>
                            <td><span class="doc"><?= e($aprendiz['documento']) ?></span></td>
                            <td><strong style="font-size:.79rem;color:#29454b"><?= e($aprendiz['nombre']) ?></strong></td>
                            <td><?= e($aprendiz['correo']) ?></td>
                            <td><?= e($aprendiz['programa']) ?></td>
                            <td>
                                <span class="status-badge <?= strtolower((string) $aprendiz['estado']) ?>">
                                    <?= e($aprendiz['estado']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 px-3 py-3 border-top">
            <div class="report-summary">
                <span class="report-chip">Total: <strong><?= e($stats['total']) ?></strong></span>
                <span class="report-chip">Activos: <strong><?= e($stats['activos']) ?></strong></span>
                <span class="report-chip">Inactivos: <strong><?= e($stats['inactivos']) ?></strong></span>
                <span class="report-chip">Programas: <strong><?= e($stats['programas']) ?></strong></span>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= e($exportUrl) ?>" class="btn btn-soft">
                    <i class="bi bi-download"></i> Exportar
                </a>
                <a href="<?= e($printUrl) ?>" target="_blank" class="btn btn-soft">
                    <i class="bi bi-printer"></i> Imprimir
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="content-card">
    <div class="content-card-header">
        <div>
            <h3>Cómo se calcula este reporte</h3>
            <p>Trazabilidad para la sustentación</p>
        </div>
    </div>
    <div class="content-card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="detail-item h-100">
                    <span class="mini-label">Fuente de datos</span>
                    <div class="mini-value">Tabla <code>aprendices</code> de MySQL.</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="detail-item h-100">
                    <span class="mini-label">Consulta</span>
                    <div class="mini-value">Filtros con consultas preparadas y totales con <code>COUNT</code> / <code>SUM</code>.</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="detail-item h-100">
                    <span class="mini-label">Salida</span>
                    <div class="mini-value">Vista web, documento imprimible y archivo CSV exportado.</div>
                </div>
            </div>
        </div>
    </div>
</div>
