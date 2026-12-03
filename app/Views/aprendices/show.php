<?php
$apiEndpoint = api_url('aprendices/' . $aprendiz['id']);
?>
<div class="page-heading">
    <div>
        <h2><?= e($aprendiz['nombre']) ?></h2>
        <p>Registro #<?= e($aprendiz['id']) ?> · Documento <?= e($aprendiz['documento']) ?></p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(url('/aprendices')) ?>" class="btn btn-soft">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
        <a href="<?= e(url('/aprendices/' . $aprendiz['id'] . '/edit')) ?>" class="btn btn-sena">
            <i class="bi bi-pencil"></i> Editar
        </a>
        <button
            type="button"
            class="btn btn-outline-danger"
            data-bs-toggle="modal"
            data-bs-target="#deleteModal"
            data-delete-url="<?= e(url('/aprendices/' . $aprendiz['id'] . '/delete')) ?>"
            data-delete-name="<?= e($aprendiz['nombre']) ?>"
            data-delete-doc="<?= e($aprendiz['documento']) ?>"
            style="border-radius:10px;font-size:.8rem"
        >
            <i class="bi bi-trash3"></i> Eliminar
        </button>
    </div>
</div>

<div class="content-card">
    <div class="content-card-header">
        <div class="person-cell">
            <span class="avatar lg"><?= e(initials((string) $aprendiz['nombre'])) ?></span>
            <div>
                <h3 style="font-size:1rem"><?= e($aprendiz['nombre']) ?></h3>
                <p><?= e($aprendiz['programa']) ?></p>
            </div>
        </div>
        <span class="status-badge <?= strtolower((string) $aprendiz['estado']) ?>"><?= e($aprendiz['estado']) ?></span>
    </div>

    <div class="detail-grid">
        <div class="detail-item">
            <span class="mini-label">Documento</span>
            <div class="mini-value"><?= e($aprendiz['documento']) ?></div>
        </div>
        <div class="detail-item">
            <span class="mini-label">ID interno</span>
            <div class="mini-value">#<?= e($aprendiz['id']) ?></div>
        </div>
        <div class="detail-item">
            <span class="mini-label">Correo electrónico</span>
            <div class="mini-value"><a href="mailto:<?= e($aprendiz['correo']) ?>"><?= e($aprendiz['correo']) ?></a></div>
        </div>
        <div class="detail-item">
            <span class="mini-label">Programa de formación</span>
            <div class="mini-value"><?= e($aprendiz['programa']) ?></div>
        </div>
        <div class="detail-item">
            <span class="mini-label">Fecha de registro</span>
            <div class="mini-value"><?= e(format_date($aprendiz['created_at'])) ?></div>
        </div>
        <div class="detail-item">
            <span class="mini-label">Última actualización</span>
            <div class="mini-value"><?= e(format_date($aprendiz['updated_at'])) ?></div>
        </div>
    </div>
</div>

<div class="content-card">
    <div class="content-card-header">
        <div>
            <h3>Verificación mediante API REST</h3>
            <p>Consulta el mismo registro desde el endpoint público de la API</p>
        </div>
        <span class="api-status pending" id="apiStatus"><i class="bi bi-hourglass-split"></i> Sin consultar</span>
    </div>
    <div class="content-card-body">
        <div class="api-box">
            <div class="api-box-head">
                <span class="api-method">GET</span>
                <span class="api-url flex-grow-1"><?= e($apiEndpoint) ?></span>
                <button type="button" class="btn-soft py-1 px-2" data-copy="<?= e($apiEndpoint) ?>" title="Copiar URL">
                    <i class="bi bi-clipboard"></i>
                </button>
            </div>
            <pre class="api-response empty" id="apiResponse">Presiona «Consultar por API» para ejecutar la petición GET y ver la respuesta JSON real.</pre>
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-3">
            <p class="text-muted mb-0" style="font-size:.74rem">
                La API lee el registro desde MySQL. Si editas los datos y recargas esta consulta, verás los cambios.
            </p>
            <button
                type="button"
                class="btn btn-sena"
                data-api-consulta="<?= e($apiEndpoint) ?>"
                data-target="apiResponse"
                data-status="apiStatus"
            >
                <i class="bi bi-arrow-repeat"></i> Consultar por API
            </button>
        </div>
    </div>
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
                    <strong data-delete-name><?= e($aprendiz['nombre']) ?></strong>
                    <span class="text-muted"> · Documento <span data-delete-doc><?= e($aprendiz['documento']) ?></span></span>
                </div>
                <p class="text-muted small mb-0 mt-3">
                    Esta acción elimina el registro de MySQL y no se puede deshacer.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancelar</button>
                <form method="post" action="<?= e(url('/aprendices/' . $aprendiz['id'] . '/delete')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash3"></i> Sí, eliminar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
