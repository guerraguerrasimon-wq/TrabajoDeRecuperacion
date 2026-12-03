<?php

$formAction = url('/aprendices/' . $aprendiz['id']);
$submitLabel = 'Guardar cambios';
$isEdit = true;
?>
<div class="page-heading">
    <div>
        <h2>Editar aprendiz</h2>
        <p>Actualiza el registro de <?= e($aprendiz['nombre']) ?> y guarda los cambios en MySQL.</p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(url('/aprendices/' . $aprendiz['id'])) ?>" class="btn btn-soft">
            <i class="bi bi-arrow-left"></i> Ver detalle
        </a>
        <a href="<?= e(url('/aprendices')) ?>" class="btn btn-soft">
            <i class="bi bi-list-ul"></i> Listado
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
                    <h3>Información del registro</h3>
                    <p>Datos internos de trazabilidad</p>
                </div>
            </div>
            <div class="content-card-body">
                <div class="d-grid gap-3">
                    <div>
                        <span class="mini-label">ID interno</span>
                        <div class="mini-value">#<?= e($aprendiz['id']) ?></div>
                    </div>
                    <div>
                        <span class="mini-label">Documento actual</span>
                        <div class="mini-value"><?= e($aprendiz['documento']) ?></div>
                    </div>
                    <div>
                        <span class="mini-label">Estado actual</span>
                        <div><span class="status-badge <?= strtolower((string) $aprendiz['estado']) ?>"><?= e($aprendiz['estado']) ?></span></div>
                    </div>
                    <div>
                        <span class="mini-label">Creado</span>
                        <div class="mini-value"><?= e(format_date($aprendiz['created_at'])) ?></div>
                    </div>
                    <div>
                        <span class="mini-label">Última actualización</span>
                        <div class="mini-value"><?= e(format_date($aprendiz['updated_at'])) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="content-card">
            <div class="content-card-header">
                <div>
                    <h3>Verificación posterior</h3>
                    <p>Consistencia entre componentes</p>
                </div>
            </div>
            <div class="content-card-body">
                <p class="text-muted mb-3" style="font-size:.74rem;line-height:1.65">
                    Al guardar, la vista de detalle te permitirá consultar el mismo registro
                    mediante la API REST y comprobar que los datos actualizados coinciden.
                </p>
                <a href="<?= e(api_url('aprendices/' . $aprendiz['id'])) ?>" target="_blank" rel="noopener" class="btn btn-outline-sena w-100">
                    <i class="bi bi-braces"></i> Ver JSON actual
                </a>
            </div>
        </div>
    </div>
</div>
