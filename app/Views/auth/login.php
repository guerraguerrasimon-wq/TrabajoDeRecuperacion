<?php

use App\Core\Session;

$errors = validation_errors();
$success = Session::getFlash('success');
$error = Session::getFlash('error');
$info = Session::getFlash('info');
$emailValue = (string) old('email', '');
?>
<div class="login-page">
    <section class="login-brand" aria-label="Información del sistema">
        <div class="brand-lockup">
            <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
            <span class="brand-name">
                Plan de Mejoramiento
                <small>ADSO · SENA</small>
            </span>
        </div>

        <div class="login-copy">
            <span class="login-eyebrow"><i class="bi bi-shield-check"></i> Acceso seguro</span>
            <h1>Gestión de aprendices, <span>simple y conectada.</span></h1>
            <p>
                Administra registros, consulta información en tiempo real y genera reportes
                desde una aplicación web integrada con API REST y MySQL.
            </p>

            <div class="login-features">
                <div class="login-feature"><i class="bi bi-people-fill"></i> CRUD de aprendices</div>
                <div class="login-feature"><i class="bi bi-braces"></i> API REST documentada</div>
                <div class="login-feature"><i class="bi bi-bar-chart-fill"></i> Reportes y exportación</div>
                <div class="login-feature"><i class="bi bi-phone-fill"></i> Componente Android</div>
            </div>
        </div>

        <div class="login-brand-foot">
            <span>Tecnólogo en Análisis y Desarrollo de Software</span>
            <span>Plan de mejoramiento · 2026</span>
        </div>
    </section>

    <section class="login-form-side">
        <div class="login-card">
            <div class="mobile-brand">
                <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
                <span class="brand-name" style="color:#163a2a">
                    Plan de Mejoramiento ADSO
                    <small style="color:#7b9086">Sistema de gestión</small>
                </span>
            </div>

            <span class="login-eyebrow" style="color:#2d7c05;background:#edf8e7;border-color:#d6ebcc">
                <i class="bi bi-lock-fill"></i> Autenticación
            </span>
            <h2>Iniciar sesión</h2>
            <p class="login-subtitle">Ingresa tus credenciales para acceder al panel de administración.</p>

            <?php if ($success): ?>
                <div class="alert alert-success app-alert alert-dismissible fade show" role="alert">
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

            <?php if ($info): ?>
                <div class="alert alert-info app-alert alert-dismissible fade show" role="alert">
                    <i class="bi bi-info-circle-fill"></i>
                    <div><?= e($info) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('/login')) ?>" novalidate>
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="email" class="form-label">Correo electrónico</label>
                    <div class="input-icon">
                        <i class="bi bi-envelope"></i>
                        <input
                            type="email"
                            class="form-control <?= has_error('email') ? 'is-invalid' : '' ?>"
                            id="email"
                            name="email"
                            value="<?= e($emailValue) ?>"
                            placeholder="admin@sena.edu.co"
                            autocomplete="username"
                            autofocus
                        >
                    </div>
                    <?php if (has_error('email')): ?>
                        <div class="invalid-feedback d-block"><?= e(error_for('email')) ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">Contraseña</label>
                    <div class="input-icon">
                        <i class="bi bi-key"></i>
                        <input
                            type="password"
                            class="form-control <?= has_error('password') ? 'is-invalid' : '' ?>"
                            id="password"
                            name="password"
                            placeholder="Ingresa tu contraseña"
                            autocomplete="current-password"
                            style="padding-right:48px"
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            data-toggle-password="password"
                            aria-label="Mostrar contraseña"
                        ><i class="bi bi-eye"></i></button>
                    </div>
                    <?php if (has_error('password')): ?>
                        <div class="invalid-feedback d-block"><?= e(error_for('password')) ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn login-submit w-100" data-loading>
                    <i class="bi bi-box-arrow-in-right me-1"></i> Ingresar al sistema
                </button>
            </form>

            <div class="demo-box">
                <div class="demo-box-header">
                    <span><i class="bi bi-info-circle me-1"></i> Credenciales de prueba</span>
                    <button
                        type="button"
                        class="btn btn-soft btn-sm py-1 px-2"
                        data-demo-fill
                        data-demo-email="admin@sena.edu.co"
                        data-demo-password="Admin123*"
                    >Usar</button>
                </div>
                <div class="demo-credentials">
                    <span>Correo: <code>admin@sena.edu.co</code></span>
                    <span>Contraseña: <code>Admin123*</code></span>
                </div>
            </div>

            <p class="login-footnote">
                Sesión protegida con PHP · contraseñas con <code>password_hash()</code> · CSRF
            </p>
        </div>
    </section>
</div>
