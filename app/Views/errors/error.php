<?php

use App\Core\Auth;

$status = (int) ($status ?? 404);
$message = $message ?? 'No fue posible completar la solicitud.';
$pageTitle = $title ?? 'Error';
$backUrl = Auth::check() ? url('/dashboard') : url('/login');
$backLabel = Auth::check() ? 'Volver al dashboard' : 'Ir al inicio de sesión';
?>
<div class="error-page">
    <div class="error-card">
        <div class="error-code"><?= e($status) ?></div>
        <h1><?= e($pageTitle) ?></h1>
        <p><?= e($message) ?></p>
        <a href="<?= e($backUrl) ?>" class="btn btn-sena">
            <i class="bi bi-arrow-left"></i> <?= e($backLabel) ?>
        </a>
    </div>
</div>
