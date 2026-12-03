<?php

use App\Core\Auth;

$user = Auth::user() ?? ['nombre' => 'Usuario'];
$hour = (int) date('H');
$greeting = $hour < 12 ? 'Buenos días' : ($hour < 18 ? 'Buenas tardes' : 'Buenas noches');
$firstName = explode(' ', trim((string) $user['nombre']))[0] ?? 'usuario';
?>
<div class="hero-card">
    <div class="hero-card-content">
        <span class="hero-eyebrow"><i class="bi bi-stars"></i> Panel de control</span>
        <h2><?= e($greeting) ?>, <?= e($firstName) ?>.</h2>
        <p>
            Este es el resumen actualizado del sistema. Los datos se consultan directamente desde MySQL
            y se mantienen sincronizados con la API REST.
        </p>
    </div>
    <div class="hero-actions">
        <a href="<?= e(url('/aprendices/create')) ?>" class="btn btn-light">
            <i class="bi bi-person-plus-fill"></i> Nuevo aprendiz
        </a>
        <a href="<?= e(url('/reportes')) ?>" class="btn btn-outline-light">
            <i class="bi bi-bar-chart-line"></i> Ver reportes
        </a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card green">
        <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
        <div>
            <p class="stat-label">Total aprendices</p>
            <p class="stat-value"><?= e($stats['total']) ?></p>
            <p class="stat-note">Registros almacenados en MySQL</p>
        </div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon"><i class="bi bi-person-check-fill"></i></div>
        <div>
            <p class="stat-label">Aprendices activos</p>
            <p class="stat-value"><?= e($stats['activos']) ?></p>
            <p class="stat-note">Disponibles para formación</p>
        </div>
    </div>
    <div class="stat-card amber">
        <div class="stat-icon"><i class="bi bi-person-dash-fill"></i></div>
        <div>
            <p class="stat-label">Aprendices inactivos</p>
            <p class="stat-value"><?= e($stats['inactivos']) ?></p>
            <p class="stat-note">Registros sin actividad actual</p>
        </div>
    </div>
    <div class="stat-card rose">
        <div class="stat-icon"><i class="bi bi-collection-fill"></i></div>
        <div>
            <p class="stat-label">Programas</p>
            <p class="stat-value"><?= e($stats['programas']) ?></p>
            <p class="stat-note">Programas de formación registrados</p>
        </div>
    </div>
</div>

<div class="dashboard-grid">
    <div class="content-card">
        <div class="content-card-header">
            <div>
                <h3>Últimos aprendices registrados</h3>
                <p>Los seis registros más recientes del sistema</p>
            </div>
            <a href="<?= e(url('/aprendices')) ?>" class="btn btn-soft">Ver todos <i class="bi bi-arrow-right"></i></a>
        </div>

        <?php if ($recent === []): ?>
            <div class="empty-state">
                <span class="empty-icon"><i class="bi bi-person-plus"></i></span>
                <h3>Aún no hay aprendices registrados</h3>
                <p>Registra el primer aprendiz para comenzar a generar información y reportes.</p>
                <a href="<?= e(url('/aprendices/create')) ?>" class="btn btn-sena">
                    <i class="bi bi-plus-lg"></i> Registrar aprendiz
                </a>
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
                            <th class="text-end">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent as $item): ?>
                            <tr>
                                <td><span class="doc"><?= e($item['documento']) ?></span></td>
                                <td>
                                    <div class="person-cell">
                                        <span class="avatar"><?= e(initials((string) $item['nombre'])) ?></span>
                                        <div>
                                            <strong><?= e($item['nombre']) ?></strong>
                                            <small><?= e($item['correo']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= e($item['programa']) ?></td>
                                <td>
                                    <span class="status-badge <?= strtolower((string) $item['estado']) ?>">
                                        <?= e($item['estado']) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="<?= e(url('/aprendices/' . $item['id'])) ?>" class="btn-soft btn-sm-icon" title="Ver detalle">
                                        <i class="bi bi-arrow-up-right"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="side-stack">
        <div class="content-card">
            <div class="content-card-header">
                <div>
                    <h3>Distribución por programa</h3>
                    <p>Registros agrupados en MySQL</p>
                </div>
            </div>
            <div class="content-card-body">
                <?php if ($programas === []): ?>
                    <div class="empty-state py-4">
                        <span class="empty-icon" style="width:52px;height:52px;font-size:1.3rem"><i class="bi bi-bar-chart"></i></span>
                        <p class="mb-0">No hay datos para mostrar.</p>
                    </div>
                <?php else: ?>
                    <div class="program-bars">
                        <?php foreach ($programas as $programa): ?>
                            <?php $percent = (int) round(($programa['total'] / $maxPrograma) * 100); ?>
                            <div>
                                <div class="program-bar-head">
                                    <span><?= e($programa['programa']) ?></span>
                                    <strong><?= e($programa['total']) ?></strong>
                                </div>
                                <div class="program-bar"><span style="width:<?= e(max(4, $percent)) ?>%"></span></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="content-card" data-api-health data-api-url="<?= e(url('/api/health')) ?>">
            <div class="content-card-header">
                <div>
                    <h3>Estado de la API</h3>
                    <p>Comunicación con el backend PHP</p>
                </div>
                <span
                    class="api-status pending"
                    data-api-health-result
                ><i class="bi bi-arrow-repeat"></i> Verificando</span>
            </div>
            <div class="content-card-body">
                <div class="api-box">
                    <div class="api-box-head">
                        <span class="api-method">GET</span>
                        <span class="api-url"><?= e(api_url('health')) ?></span>
                    </div>
                </div>
                <div class="api-health mt-3">
                    <i class="bi bi-database-check"></i>
                    <span>La API consulta los mismos datos almacenados en MySQL.</span>
                </div>
                <a href="<?= e(api_url('aprendices')) ?>" target="_blank" rel="noopener" class="btn btn-outline-sena w-100 mt-3">
                    <i class="bi bi-braces"></i> Abrir respuesta JSON
                </a>
            </div>
        </div>

        <div class="content-card">
            <div class="content-card-header">
                <div>
                    <h3>Accesos rápidos</h3>
                    <p>Tareas frecuentes del sistema</p>
                </div>
            </div>
            <div class="content-card-body">
                <div class="quick-list">
                    <a class="quick-link" href="<?= e(url('/aprendices/create')) ?>">
                        <i class="bi bi-person-plus-fill"></i>
                        <span><strong>Registrar aprendiz</strong><small>Crear un nuevo registro</small></span>
                    </a>
                    <a class="quick-link" href="<?= e(url('/reportes')) ?>">
                        <i class="bi bi-file-earmark-bar-graph-fill"></i>
                        <span><strong>Generar reporte</strong><small>Filtrar y exportar información</small></span>
                    </a>
                    <a class="quick-link" href="<?= e(url('/reportes/imprimir')) ?>" target="_blank">
                        <i class="bi bi-printer-fill"></i>
                        <span><strong>Imprimir reporte</strong><small>Vista lista para PDF</small></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
