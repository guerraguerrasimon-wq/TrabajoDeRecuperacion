<?php

$isEdit = (bool) ($isEdit ?? false);
$formAction = $formAction ?? url('/aprendices');
$submitLabel = $submitLabel ?? 'Guardar aprendiz';
?>
<div class="content-card">
    <div class="content-card-header">
        <div>
            <h3><?= $isEdit ? 'Datos del aprendiz' : 'Formulario de registro' ?></h3>
            <p>Los campos marcados con <span class="text-danger">*</span> son obligatorios.</p>
        </div>
        <span class="report-badge"><i class="bi bi-shield-check"></i> Validación del servidor</span>
    </div>

    <div class="content-card-body">
        <form method="post" action="<?= e($formAction) ?>" novalidate data-loading>
            <?= csrf_field() ?>

            <div class="row g-4">
                <div class="col-md-5">
                    <label for="documento" class="form-label">Documento <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        class="form-control <?= has_error('documento') ? 'is-invalid' : '' ?>"
                        id="documento"
                        name="documento"
                        value="<?= e(old('documento', $aprendiz['documento'] ?? '')) ?>"
                        placeholder="Ej. 1001234567"
                        inputmode="numeric"
                        maxlength="15"
                        autocomplete="off"
                    >
                    <?php if (has_error('documento')): ?>
                        <div class="invalid-feedback"><?= e(error_for('documento')) ?></div>
                    <?php else: ?>
                        <div class="form-text">Entre 6 y 15 dígitos. Debe ser único.</div>
                    <?php endif; ?>
                </div>

                <div class="col-md-7">
                    <label for="nombre" class="form-label">Nombre completo <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        class="form-control <?= has_error('nombre') ? 'is-invalid' : '' ?>"
                        id="nombre"
                        name="nombre"
                        value="<?= e(old('nombre', $aprendiz['nombre'] ?? '')) ?>"
                        placeholder="Ej. Laura Méndez"
                        maxlength="150"
                        autocomplete="name"
                    >
                    <?php if (has_error('nombre')): ?>
                        <div class="invalid-feedback"><?= e(error_for('nombre')) ?></div>
                    <?php else: ?>
                        <div class="form-text">Nombre y apellidos del aprendiz.</div>
                    <?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label for="correo" class="form-label">Correo electrónico <span class="text-danger">*</span></label>
                    <input
                        type="email"
                        class="form-control <?= has_error('correo') ? 'is-invalid' : '' ?>"
                        id="correo"
                        name="correo"
                        value="<?= e(old('correo', $aprendiz['correo'] ?? '')) ?>"
                        placeholder="aprendiz@correo.com"
                        maxlength="150"
                        autocomplete="email"
                    >
                    <?php if (has_error('correo')): ?>
                        <div class="invalid-feedback"><?= e(error_for('correo')) ?></div>
                    <?php else: ?>
                        <div class="form-text">Se valida el formato con la función del servidor.</div>
                    <?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label for="programa" class="form-label">Programa de formación <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        class="form-control <?= has_error('programa') ? 'is-invalid' : '' ?>"
                        id="programa"
                        name="programa"
                        value="<?= e(old('programa', $aprendiz['programa'] ?? '')) ?>"
                        placeholder="Ej. ADSO"
                        list="programasList"
                        maxlength="150"
                    >
                    <datalist id="programasList">
                        <?php foreach ($programas as $programa): ?>
                            <option value="<?= e($programa) ?>"></option>
                        <?php endforeach; ?>
                        <option value="ADSO"></option>
                        <option value="Programación de Software"></option>
                        <option value="Análisis y Desarrollo de Software"></option>
                    </datalist>
                    <?php if (has_error('programa')): ?>
                        <div class="invalid-feedback"><?= e(error_for('programa')) ?></div>
                    <?php else: ?>
                        <div class="form-text">Puedes seleccionar uno existente o escribir uno nuevo.</div>
                    <?php endif; ?>
                </div>

                <div class="col-12">
                    <span class="form-label d-block">Estado <span class="text-danger">*</span></span>
                    <div class="estado-options">
                        <div class="estado-option">
                            <input
                                type="radio"
                                id="estado_activo"
                                name="estado"
                                value="Activo"
                                <?= old('estado', $aprendiz['estado'] ?? 'Activo') === 'Activo' ? 'checked' : '' ?>
                            >
                            <label for="estado_activo"><i class="bi bi-check-circle"></i> Activo</label>
                        </div>
                        <div class="estado-option">
                            <input
                                type="radio"
                                id="estado_inactivo"
                                name="estado"
                                value="Inactivo"
                                <?= old('estado', $aprendiz['estado'] ?? 'Activo') === 'Inactivo' ? 'checked' : '' ?>
                            >
                            <label for="estado_inactivo"><i class="bi bi-pause-circle"></i> Inactivo</label>
                        </div>
                    </div>
                    <?php if (has_error('estado')): ?>
                        <div class="text-danger mt-1" style="font-size:.7rem"><?= e(error_for('estado')) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 justify-content-end mt-4 pt-3 border-top">
                <a href="<?= e($isEdit ? url('/aprendices/' . $aprendiz['id']) : url('/aprendices')) ?>" class="btn btn-soft">
                    Cancelar
                </a>
                <button type="submit" class="btn btn-sena">
                    <i class="bi bi-check2-circle"></i> <?= e($submitLabel) ?>
                </button>
            </div>
        </form>
    </div>
</div>
