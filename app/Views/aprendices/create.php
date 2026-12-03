<?php

$formAction = url('/aprendices');
$submitLabel = 'Registrar aprendiz';
$isEdit = false;
?>
<div class="page-heading">
    <div>
        <h2>Registrar nuevo aprendiz</h2>
        <p>Completa la información. El registro se almacena directamente en MySQL.</p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(url('/aprendices')) ?>" class="btn btn-soft">
            <i class="bi bi-arrow-left"></i> Volver al listado
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <?php require __DIR__ . '/_form.php'; ?>
    </div>
    <div class="col-lg-4">
        <div class="content-card">
            <div class="content-card-header">
                <div>
                    <h3>Validaciones aplicadas</h3>
                    <p>Controles ejecutados en el backend</p>
                </div>
            </div>
            <div class="content-card-body">
                <ul class="list-unstyled d-grid gap-3 mb-0" style="font-size:.78rem">
                    <li class="d-flex gap-2">
                        <i class="bi bi-check-circle-fill" style="color:#39a900"></i>
                        <span>Documento obligatorio, numérico y único.</span>
                    </li>
                    <li class="d-flex gap-2">
                        <i class="bi bi-check-circle-fill" style="color:#39a900"></i>
                        <span>Nombre obligatorio de mínimo 3 caracteres.</span>
                    </li>
                    <li class="d-flex gap-2">
                        <i class="bi bi-check-circle-fill" style="color:#39a900"></i>
                        <span>Correo con formato válido mediante <code>filter_var</code>.</span>
                    </li>
                    <li class="d-flex gap-2">
                        <i class="bi bi-check-circle-fill" style="color:#39a900"></i>
                        <span>Programa y estado obligatorios.</span>
                    </li>
                    <li class="d-flex gap-2">
                        <i class="bi bi-shield-lock-fill" style="color:#176b9b"></i>
                        <span>Consultas preparadas con PDO para prevenir inyección SQL.</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="content-card">
            <div class="content-card-header">
                <div>
                    <h3>Integración</h3>
                    <p>El mismo registro quedará disponible en la API</p>
                </div>
            </div>
            <div class="content-card-body">
                <div class="api-box">
                    <div class="api-box-head">
                        <span class="api-method">POST</span>
                        <span class="api-url"><?= e(api_url('aprendices')) ?></span>
                    </div>
                </div>
                <p class="text-muted mt-3 mb-0" style="font-size:.73rem;line-height:1.6">
                    Después de guardar podrás consultar el registro desde la API REST y verificar
                    la información almacenada en MySQL.
                </p>
            </div>
        </div>
    </div>
</div>
