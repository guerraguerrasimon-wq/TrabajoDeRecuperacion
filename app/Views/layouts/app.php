<?php
/** @var string $content */
/** @var string|null $title */
/** @var string|null $subtitle */
/** @var string|null $active */

use App\Core\Session;

$user = auth_user() ?? ['nombre' => 'Usuario', 'correo' => '', 'rol' => ''];
$success = Session::getFlash('success');
$error = Session::getFlash('error');
$warning = Session::getFlash('warning');
$info = Session::getFlash('info');
$pageTitle = $title ?? 'Dashboard';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0a4a35">
    <title><?= e($pageTitle) ?> · Plan de Mejoramiento ADSO</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="app-body">
<div class="app-shell">
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
        <div class="brand-lockup" id="sidebarLabel">
            <span class="brand-mark light"><i class="bi bi-mortarboard-fill"></i></span>
            <span class="brand-name">
                Plan Mejora
                <small>ADSO · Gestión</small>
            </span>
        </div>

        <nav class="sidebar-nav" aria-label="Navegación principal">
            <span class="nav-section">General</span>
            <a class="nav-link <?= nav_active('/dashboard') ? 'active' : '' ?>" href="<?= e(url('/dashboard')) ?>">
                <i class="bi bi-grid-1x2-fill"></i>
                <span>Dashboard</span>
                <i class="bi bi-chevron-right nav-arrow"></i>
            </a>

            <span class="nav-section">Gestión</span>
            <a class="nav-link <?= nav_active('/aprendices') ? 'active' : '' ?>" href="<?= e(url('/aprendices')) ?>">
                <i class="bi bi-people-fill"></i>
                <span>Aprendices</span>
                <i class="bi bi-chevron-right nav-arrow"></i>
            </a>
            <a class="nav-link <?= nav_active('/reportes') ? 'active' : '' ?>" href="<?= e(url('/reportes')) ?>">
                <i class="bi bi-bar-chart-line-fill"></i>
                <span>Reportes</span>
                <i class="bi bi-chevron-right nav-arrow"></i>
            </a>

            <span class="nav-section">Servicios</span>
            <a class="nav-link" href="<?= e(api_url('aprendices')) ?>" target="_blank" rel="noopener">
                <i class="bi bi-braces"></i>
                <span>API REST</span>
                <i class="bi bi-box-arrow-up-right nav-arrow"></i>
            </a>
            <a class="nav-link" href="<?= e(api_url('')) ?>" target="_blank" rel="noopener">
                <i class="bi bi-diagram-3-fill"></i>
                <span>Documentación API</span>
                <i class="bi bi-box-arrow-up-right nav-arrow"></i>
            </a>
        </nav>

        <div class="sidebar-user">
            <div class="sidebar-user-top">
                <span class="avatar"><?= e(initials((string) $user['nombre'])) ?></span>
                <div class="sidebar-user-info">
                    <strong><?= e($user['nombre']) ?></strong>
                    <span><?= e($user['rol']) ?></span>
                </div>
                <form method="post" action="<?= e(url('/logout')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="sidebar-logout" title="Cerrar sesión" aria-label="Cerrar sesión">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="app-main">
        <header class="topbar">
            <div class="topbar-title">
                <button class="btn btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Abrir menú">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <h1><?= e($pageTitle) ?></h1>
                    <p><?= e($subtitle ?? 'Sistema de gestión de aprendices') ?></p>
                </div>
            </div>
            <div class="topbar-right">
                <span class="topbar-date"><i class="bi bi-calendar3"></i> <?= e(date('d/m/Y')) ?></span>
                <div class="user-chip" title="<?= e($user['correo']) ?>">
                    <span class="avatar"><?= e(initials((string) $user['nombre'])) ?></span>
                    <span>
                        <strong><?= e($user['nombre']) ?></strong>
                        <small><?= e($user['rol']) ?></small>
                    </span>
                </div>
            </div>
        </header>

        <main class="app-content">
            <?php if ($success): ?>
                <div class="alert alert-success app-alert alert-dismissible fade show" role="alert" data-auto-dismiss>
                    <i class="bi bi-check-circle-fill"></i>
                    <div><?= e($success) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger app-alert alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-octagon-fill"></i>
                    <div><?= e($error) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endif; ?>

            <?php if ($warning): ?>
                <div class="alert alert-warning app-alert alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div><?= e($warning) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endif; ?>

            <?php if ($info): ?>
                <div class="alert alert-info app-alert alert-dismissible fade show" role="alert">
                    <i class="bi bi-info-circle-fill"></i>
                    <div><?= e($info) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endif; ?>

            <?= $content ?>
        </main>

        <footer class="app-footer">
            <span>Plan de Mejoramiento ADSO · PHP + MySQL + API REST + Kotlin</span>
            <span>Entorno local · <?= e(config('app.version', '1.0.0')) ?></span>
        </footer>
    </div>
</div>

<script src="<?= e(asset('vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
