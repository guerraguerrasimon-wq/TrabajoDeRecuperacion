<?php

$hasFilters = $filters['search'] !== '' || $filters['estado'] !== '' || $filters['programa'] !== '';
$from = $total === 0 ? 0 : (($page - 1) * $perPage) + 1;
$to = min($total, $page * $perPage);
?>
<div class="page-heading">
    <div>
        <h2>Gestión de aprendices</h2>
        <p>Registra, consulta, actualiza y elimina aprendices con validaciones del servidor.</p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(url('/reportes')) ?>" class="btn btn-outline-sena">
            <i class="bi bi-file-earmark-bar-graph"></i> Reportes
        </a>
        <a href="<?= e(url('/aprendices/create')) ?>" class="btn btn-sena">
            <i class="bi bi-plus-lg"></i> Nuevo aprendiz
        </a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card green">
        <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
        <div>
            <p class="stat-label">Total registrados</p>
            <p class="stat-value"><?= e($stats['total']) ?></p>
            <p class="stat-note">Información actual en MySQL</p>
        </div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon"><i class="bi bi-person-check-fill"></i></div>
        <div>
            <p class="stat-label">Activos</p>
            <p class="stat-value"><?= e($stats['activos']) ?></p>
            <p class="stat-note">Aprendices con estado activo</p>
        </div>
    </div>
    <div class="stat-card amber">
        <div class="stat-icon"><i class="bi bi-person-dash-fill"></i></div>
        <div>
            <p class="stat-label">Inactivos</p>
            <p class="stat-value"><?= e($stats['inactivos']) ?></p>
            <p class="stat-note">Aprendices con estado inactivo</p>
        </div>
    </div>
</div>

<form method="get" action="<?= e(url('/aprendices')) ?>" class="filter-card">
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
                <i class="bi bi-funnel"></i> Filtrar
            </button>
            <?php if ($hasFilters): ?>
                <a href="<?= e(url('/aprendices')) ?>" class="btn btn-soft" title="Limpiar filtros">
                    <i class="bi bi-x-lg"></i>
                </a>
            <?php endif; ?>
        </div>
    </div>
</form>

<div class="content-card">
    <div class="content-card-header">
        <div>
            <h3>Listado de aprendices</h3>
            <p>
                <?php if ($total > 0): ?>
                    Mostrando <?= e($from) ?>–<?= e($to) ?> de <?= e($total) ?> registro<?= $total === 1 ? '' : 's' ?>
                    <?= $hasFilters ? ' con filtros aplicados' : '' ?>.
                <?php else: ?>
                    Sin resultados para la consulta actual.
                <?php endif; ?>
            </p>
        </div>
        <?php if ($hasFilters): ?>
            <span class="report-badge"><i class="bi bi-funnel-fill"></i> Filtros activos</span>
        <?php endif; ?>
    </div>

    <?php if ($aprendices === []): ?>
        <div class="empty-state">
            <span class="empty-icon"><i class="bi <?= $hasFilters ? 'bi-search' : 'bi-person-plus' ?>"></i></span>
            <h3><?= $hasFilters ? 'No encontramos aprendices con esos filtros' : 'Aún no hay aprendices registrados' ?></h3>
            <p>
                <?= $hasFilters
                    ? 'Prueba con otro documento, nombre, programa o cambia el estado seleccionado.'
                    : 'Registra el primer aprendiz para comenzar a administrar la información del centro de formación.' ?>
            </p>
            <?php if ($hasFilters): ?>
                <a href="<?= e(url('/aprendices')) ?>" class="btn btn-outline-sena"><i class="bi bi-x-circle"></i> Limpiar filtros</a>
            <?php else: ?>
                <a href="<?= e(url('/aprendices/create')) ?>" class="btn btn-sena"><i class="bi bi-plus-lg"></i> Registrar aprendiz</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-app align-middle">
                <thead>
                    <tr>
                        <th>Documento</th>
                        <th>Aprendiz</th>
                        <th>Programa</th>
                        <th>Estado</th>
                        <th>Registrado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($aprendices as $aprendiz): ?>
                        <tr>
                            <td><span class="doc"><?= e($aprendiz['documento']) ?></span></td>
                            <td>
                                <div class="person-cell">
                                    <span class="avatar"><?= e(initials((string) $aprendiz['nombre'])) ?></span>
                                    <div>
                                        <strong><?= e($aprendiz['nombre']) ?></strong>
                                        <small><?= e($aprendiz['correo']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($aprendiz['programa']) ?></td>
                            <td>
                                <span class="status-badge <?= strtolower((string) $aprendiz['estado']) ?>">
                                    <?= e($aprendiz['estado']) ?>
                                </span>
                            </td>
                            <td><span class="text-muted"><?= e(format_date($aprendiz['created_at'], 'd/m/Y')) ?></span></td>
                            <td>
                                <div class="actions justify-content-end">
                                    <a href="<?= e(url('/aprendices/' . $aprendiz['id'])) ?>" class="btn-soft btn-sm-icon" title="Consultar">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="<?= e(url('/aprendices/' . $aprendiz['id'] . '/edit')) ?>" class="btn-soft btn-sm-icon" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button
                                        type="button"
                                        class="btn-soft btn-sm-icon danger"
                                        title="Eliminar"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteModal"
                                        data-delete-url="<?= e(url('/aprendices/' . $aprendiz['id'] . '/delete')) ?>"
                                        data-delete-name="<?= e($aprendiz['nombre']) ?>"
                                        data-delete-doc="<?= e($aprendiz['documento']) ?>"
                                    ><i class="bi bi-trash3"></i></button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 px-3 py-3 border-top">
                <span class="text-muted" style="font-size:.7rem">Página <?= e($page) ?> de <?= e($totalPages) ?></span>
                <nav aria-label="Paginación de aprendices">
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(url(query_url(['page' => $page - 1]))) ?>">Anterior</a>
                        </li>
                        <?php
                        $start = max(1, $page - 2);
                        $end = min($totalPages, $page + 2);
                        for ($i = $start; $i <= $end; $i++):
                        ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e(url(query_url(['page' => $i]))) ?>"><?= e($i) ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(url(query_url(['page' => $page + 1]))) ?>">Siguiente</a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="deleteModalLabel">
                    <i class="bi bi-exclamation-triangle-fill text-danger me-1"></i> Confirmar eliminación
                </h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">¿Estás seguro de eliminar este aprendiz?</p>
                <div class="p-3 rounded-3" style="background:#f8faf8;border:1px solid #e7eee9">
                    <strong data-delete-name>este aprendiz</strong>
                    <span class="text-muted"> · Documento <span data-delete-doc></span></span>
                </div>
                <p class="text-muted small mb-0 mt-3">
                    Esta acción elimina el registro de MySQL y no se puede deshacer.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancelar</button>
                <form method="post" action="<?= e(url('/aprendices/0/delete')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash3"></i> Sí, eliminar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
