# Guía de presentación · 10 minutos

Objetivo: mostrar el sistema funcionando de punta a punta, con datos reales y evidencias verificables.

## Antes de empezar

- MySQL activo con `plan_mejora_adso` importada.
- Servidor PHP en `http://127.0.0.1:8000`.
- Navegador con la pestaña de login abierta.
- Postman con la colección importada o el informe `evidencias/03_api/newman-reporte.html` listo.
- Emulador Android con la app instalada, o la captura `evidencias/06_movil/03_pantalla_android.png` como respaldo.

---

### 0:00 – 0:45 · Presentación del problema

Mensaje: *“PANIA no cubría la gestión integral del plan de mejoramiento ADSO. Construimos un sistema independiente con web, API, reportes y app móvil sobre una sola base MySQL.”*

Muestra: árbol de carpetas y `README.md`.

---

### 0:45 – 2:00 · Autenticación

1. Abre `http://127.0.0.1:8000/login`.
2. Muestra el formulario y el token CSRF en el HTML.
3. Envía campos vacíos: señala los errores del servidor.
4. Ingresa `admin@sena.edu.co` / `Admin123*`.
5. Muestra el dashboard con el nombre del usuario.

Puntos clave: `password_hash`/`password_verify`, sesión regenerada, rutas protegidas, logout con destrucción.

Respaldo: `evidencias/01_autenticacion/`.

---

### 2:00 – 4:00 · CRUD

1. Entra a **Aprendices**.
2. Filtra por estado `Inactivo`.
3. Crea un aprendiz temporal con documento `9988776655`.
4. Muestra error de documento duplicado al repetirlo.
5. Edita el registro, cambia el estado y guárdalo.
6. Abre el modal de eliminación y elimínalo.

Puntos clave: prepared statements, documento único, validación de correo, estados permitidos, confirmaciones y estado vacío.

Respaldo: `evidencias/02_crud/` y 16 pruebas `CRUD-*`.

---

### 4:00 – 5:30 · API REST y Postman

1. Abre `http://127.0.0.1:8000/api/health` y muestra los totales.
2. Abre `GET /api/aprendices?estado=Activo`.
3. En Postman, muestra la colección y ejecuta una petición con `X-API-Key`.
4. Muestra el resumen de Newman: 19 requests, 40 assertions, 0 fallos.

Puntos clave: JSON único, códigos HTTP correctos, PUT/DELETE reales, errores consistentes.

Respaldo: `docs/API.md`, `evidencias/03_api/`.

---

### 5:30 – 6:45 · Integración

1. Vuelve al dashboard y señala la tarjeta de estado API/MySQL.
2. Muestra un detalle de aprendiz y la verificación JSON del mismo registro.
3. Crea un registro por API y recarga la web para verlo aparecer.

Puntos clave: una sola fuente de verdad, mismos modelos PDO, coherencia en ambos sentidos.

Respaldo: 7 pruebas `INT-*`, `evidencias/04_integracion/`.

---

### 6:45 – 8:15 · Reportes

1. Abre **Reportes** y muestra columnas y totales.
2. Filtra por programa y estado; compara los totales actualizados.
3. Pulsa **Imprimir** y muestra la vista limpia.
4. Descarga el CSV y abre una fila para demostrar acentos y separador `;`.

Puntos clave: datos reales, filtros en MySQL, impresión y exportación.

Respaldo: `evidencias/05_reportes/`, incluido el PDF.

---

### 8:15 – 9:30 · Aplicación Android

1. Muestra la app en el emulador o la captura real.
2. Señala el endpoint `http://10.0.2.2:8000/api/aprendices?per_page=100`.
3. Pulsa **Actualizar** y muestra el estado de carga.
4. Muestra el estado de error de la evidencia y explica que se generó deteniendo el servidor.
5. Menciona el resultado de `assembleDebug`: `BUILD SUCCESSFUL`.

Puntos clave: Kotlin nativo, consume la misma API, lista JSON, estados carga/vacío/error.

Respaldo: `mobile/PlanMejoraAdso/README.md`, `evidencias/06_movil/`.

---

### 9:30 – 10:00 · Cierre y preguntas

Mensaje: *“Quedaron cubiertas las seis actividades con 64 pruebas funcionales y 40 assertions de API, todas en verde. Los datos semilla se dejaron limpios y no se realizó commit; Git queda a cargo del usuario.”*

Muestra: `evidencias/resultados_consolidados.json` y `evidencias/INDICE_EVIDENCIAS.md`.

## Si falla la demo en vivo

- Usa las capturas del índice de evidencias; todas fueron generadas con el sistema real.
- Para API, abre el informe HTML de Newman en vez de repetir la colección.
- Para Android, usa `03_pantalla_android.png`, `04_estado_carga.png` y `05_estado_error.png`.
- No improvises resultados: menciona que la evidencia fue ejecutada y muestra el archivo correspondiente.
