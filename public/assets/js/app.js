document.addEventListener('DOMContentLoaded', () => {
    // Mostrar / ocultar contraseña.
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.togglePassword);
            if (!input) {
                return;
            }

            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.setAttribute('aria-label', showing ? 'Mostrar contraseña' : 'Ocultar contraseña');

            const icon = button.querySelector('i');
            if (icon) {
                icon.className = showing ? 'bi bi-eye' : 'bi bi-eye-slash';
            }
        });
    });

    // Rellenar credenciales de demostración.
    document.querySelectorAll('[data-demo-fill]').forEach((button) => {
        button.addEventListener('click', () => {
            const email = document.getElementById('email');
            const password = document.getElementById('password');

            if (email) {
                email.value = button.dataset.demoEmail || '';
                email.focus();
            }

            if (password) {
                password.value = button.dataset.demoPassword || '';
            }
        });
    });

    // Confirmación de eliminación con modal Bootstrap.
    const deleteModal = document.getElementById('deleteModal');
    if (deleteModal) {
        deleteModal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            const form = deleteModal.querySelector('form');

            if (!trigger || !form) {
                return;
            }

            form.action = trigger.dataset.deleteUrl || form.action;

            const name = deleteModal.querySelector('[data-delete-name]');
            const doc = deleteModal.querySelector('[data-delete-doc]');

            if (name) {
                name.textContent = trigger.dataset.deleteName || 'este aprendiz';
            }

            if (doc) {
                doc.textContent = trigger.dataset.deleteDoc || '';
            }
        });
    }

    // Auto-envío de filtros al cambiar un select.
    document.querySelectorAll('[data-auto-submit]').forEach((select) => {
        select.addEventListener('change', () => {
            const form = select.closest('form');
            if (form) {
                form.submit();
            }
        });
    });

    // Estado de la API en el dashboard.
    document.querySelectorAll('[data-api-health]').forEach((container) => {
        const url = container.dataset.apiUrl;
        const target = container.querySelector('[data-api-health-result]');

        if (!url || !target) {
            return;
        }

        fetch(url, { headers: { Accept: 'application/json' } })
            .then(async (response) => {
                const json = await response.json().catch(() => null);

                if (!response.ok) {
                    throw new Error((json && json.message) || 'La API no respondió correctamente.');
                }

                return json;
            })
            .then((json) => {
                const totals = json.data && json.data.totals ? json.data.totals : null;
                target.className = 'api-status';
                target.innerHTML = '<i class="bi bi-check-circle-fill"></i> API en línea' +
                    (totals ? ' · ' + totals.total + ' registros' : '');
                target.title = json.message || '';
            })
            .catch((error) => {
                target.className = 'api-status offline';
                target.innerHTML = '<i class="bi bi-x-circle-fill"></i> API sin conexión';
                target.title = error.message;
            });
    });

    // Consulta de un aprendiz contra la API REST desde la vista de detalle.
    document.querySelectorAll('[data-api-consulta]').forEach((button) => {
        button.addEventListener('click', async () => {
            const responseBox = document.getElementById(button.dataset.target);
            const statusBox = document.getElementById(button.dataset.status);
            const original = button.innerHTML;

            if (!responseBox) {
                return;
            }

            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Consultando...';
            responseBox.classList.remove('empty');
            responseBox.textContent = 'Realizando petición GET a la API...';

            if (statusBox) {
                statusBox.className = 'api-status pending';
                statusBox.textContent = 'Consultando';
            }

            try {
                const response = await fetch(button.dataset.apiConsulta, {
                    headers: { Accept: 'application/json' }
                });
                const json = await response.json();

                if (statusBox) {
                    statusBox.className = response.ok ? 'api-status' : 'api-status offline';
                    statusBox.textContent = 'HTTP ' + response.status;
                }

                responseBox.textContent = JSON.stringify(json, null, 2);
            } catch (error) {
                if (statusBox) {
                    statusBox.className = 'api-status offline';
                    statusBox.textContent = 'Error';
                }

                responseBox.textContent = 'No fue posible conectar con la API.\n' + error.message;
            } finally {
                button.disabled = false;
                button.innerHTML = original;
            }
        });
    });

    // Copiar la URL de la API al portapapeles.
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copy);
                const original = button.innerHTML;
                button.innerHTML = '<i class="bi bi-check2"></i> Copiado';
                setTimeout(() => {
                    button.innerHTML = original;
                }, 1600);
            } catch (error) {
                button.title = 'No fue posible copiar automáticamente.';
            }
        });
    });

    // Estado de carga en formularios.
    document.querySelectorAll('form[data-loading]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[type="submit"]');
            if (!button || button.dataset.loading === 'true') {
                return;
            }

            button.dataset.loading = 'true';
            button.dataset.originalHtml = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Procesando...';
        });
    });

    // Cerrar alertas automáticamente sin ocultar la evidencia de inmediato.
    document.querySelectorAll('.app-alert[data-auto-dismiss]').forEach((alert) => {
        setTimeout(() => {
            const instance = bootstrap.Alert.getOrCreateInstance(alert);
            instance.close();
        }, 9000);
    });
});
