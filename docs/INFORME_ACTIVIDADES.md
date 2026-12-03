# Informe corto de actividades

Proyecto: **Plan de Mejoramiento ADSO**. Implementación independiente, sin archivos de PANIA.

## Resultado global

Las seis actividades quedaron implementadas y verificadas con datos reales de MySQL. La suite funcional registró **64/64 pruebas aprobadas**; Newman registró **19 peticiones, 40 assertions y 0 fallos**. La app Kotlin compiló y se ejecutó en emulador contra `10.0.2.2:8000`.

## 1. Autenticación

Se implementó login con correo y contraseña, validación en servidor, token CSRF, sesiones con `session_regenerate_id()`, expiración por inactividad, rutas protegidas por `AuthMiddleware`, cierre de sesión con destrucción de la sesión y mensaje de confirmación visible. Las contraseñas se almacenan con `password_hash()` y se verifican con `password_verify()`; además se aplica `password_needs_rehash()`.

Evidencia: 11 pruebas `AUTH-*`, capturas de login, error de validación, credenciales incorrectas, dashboard y logout.

## 2. CRUD de aprendices

El módulo gestiona `id` autoincremental, `documento`, `nombre`, `correo`, `programa` y `estado` (`Activo`/`Inactivo`). Todas las consultas usan PDO con sentencias preparadas. El documento es único en MySQL y se valida como número de 6 a 15 dígitos; el correo usa `filter_var` y el estado solo admite los dos valores permitidos. Hay confirmación para eliminar, mensajes vacíos cuando no hay coincidencias, detalle individual, edición y páginas 404.

Evidencia: 16 pruebas `CRUD-*`, incluidas inyección SQL, duplicados, escapado HTML, CSRF y actualización/eliminación real.

## 3. API REST

La API JSON expone `GET /api`, `GET /api/health`, `GET/POST /api/aprendices` y `GET/PUT/DELETE /api/aprendices/{id}`. Las lecturas son públicas; las escrituras exigen API key o sesión autenticada. Se usan correctamente `200`, `201`, `400`, `401`, `404`, `405`, `415`, `422`, `503` y `204` para preflight. Los errores conservan la misma estructura JSON y las respuestas incluyen CORS y `Location` cuando corresponde.

Evidencia: 18 pruebas `API-*`, colección Postman de 19 peticiones, informe HTML/JSON de Newman y capturas de respuestas JSON.

## 4. Integración

Web y API comparten el mismo modelo PDO y la misma base de datos. El dashboard consulta `/api/health` para mostrar totales y estado de conexión. La vista de detalle incluye una verificación JSON del registro consultado por API. Las pruebas cruzan los flujos: crear en web y consultar por API, crear por API y ver en web, editar en un lado y comprobar en el otro, y eliminar por API para verificar desaparición en la web.

Evidencia: 7 pruebas `INT-*` y tres capturas de integración.

## 5. Reportes

El reporte lee directamente MySQL y muestra documento, nombre, correo, programa y estado, además de totales generales, activos, inactivos y programas. Acepta filtros por estado, programa y búsqueda, tanto en pantalla como en CSV. Incluye vista imprimible con metadatos y exportación CSV con BOM UTF-8 y separador `;`, adecuado para Excel en español.

Evidencia: 9 pruebas `REP-*`, capturas del reporte general/filtrado/impresión, PDF generado desde Chrome y CSV real filtrado.

## 6. Aplicación Kotlin

El proyecto `mobile/PlanMejoraAdso` contiene una actividad Kotlin que consume `GET /api/aprendices?per_page=100` con `HttpURLConnection`, interpreta el JSON y muestra una lista con `RecyclerView`, `ListAdapter` y `DiffUtil`. Incluye botón **Actualizar**, gesto de recarga, avatar con iniciales, documento, programa, estado, y vistas explícitas de carga, vacío y error. La URL usa `10.0.2.2` para el emulador y el manifiesto permite tráfico HTTP local.

Evidencia: 3 pruebas `MOV-*`, compilación Gradle correcta, APK instalado, captura real del emulador con 10 aprendices, captura de carga, captura de error y árbol UI.

## Observaciones finales

- Los datos semilla se dejaron limpios: 10 aprendices, 7 activos, 3 inactivos y 5 programas.
- No se hicieron `commit` ni `push`.
- El único escenario no ejecutado es una prueba en dispositivo físico Android, documentada en `docs/PRUEBAS.md`.
