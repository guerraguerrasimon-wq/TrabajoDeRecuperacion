# Pruebas ejecutadas

Todos los resultados listados aquí fueron **ejecutados** en el entorno local. No se incluyen capturas ni resultados inventados.

## Resumen

| Prueba | Resultado |
| --- | --- |
| Lint PHP (todos los `.php`) | Sin errores de sintaxis |
| Suite funcional HTTP `tests/run_all.php` | **64/64 aprobadas, 0 fallidas** |
| Colección Postman con Newman | **19 peticiones, 40 assertions, 0 fallos** |
| Capturas web con Playwright | 28 archivos registrados en `capturas.json` |
| Compilación Android `assembleDebug` | `BUILD SUCCESSFUL`, APK generado e instalado |
| Ejecución en emulador Android | Lista real de 10 aprendices y estados de carga/error verificados |

## 1. Lint PHP

```powershell
Get-ChildItem -Recurse -File -Filter *.php | ForEach-Object { php -l $_.FullName }
```

Se ejecutó sobre los 46 archivos PHP del proyecto. Resultado: `No syntax errors detected`.

## 2. Suite funcional HTTP

```powershell
php tests/run_all.php
```

La suite usa un cliente HTTP con cookies, analiza HTML y JSON, y verifica datos contra MySQL.

| Actividad | Pruebas | Resultado |
| --- | ---: | --- |
| `01_autenticacion` | 11 | 11 PASS |
| `02_crud` | 16 | 16 PASS |
| `03_api` | 18 | 18 PASS |
| `04_integracion` | 7 | 7 PASS |
| `05_reportes` | 9 | 9 PASS |
| `06_movil` | 3 | 3 PASS |
| **Total** | **64** | **64 PASS** |

Resultados individuales:

- `storage/test-results.json`
- `evidencias/resultados_consolidados.json`
- `evidencias/<actividad>/resultados_pruebas.txt`

La suite comprueba, entre otros puntos: login con hash, validación del servidor, CSRF, inyección SQL, unicidad de documento, escapado HTML, 404, PUT y DELETE reales, CORS, códigos HTTP, coherencia web/API, totales del reporte y contrato JSON para Kotlin.

Los registros temporales creados por las pruebas se eliminan al finalizar. Estado final verificado en MySQL: **10 aprendices, 7 activos, 3 inactivos, 5 programas**.

## 3. Postman / Newman

Colección y entorno:

- `docs/postman/Plan_Mejora_ADSO.postman_collection.json`
- `docs/postman/Plan_Mejora_ADSO.postman_environment.json`

Ejecución:

```powershell
cd tools
npx newman run ../docs/postman/Plan_Mejora_ADSO.postman_collection.json -e ../docs/postman/Plan_Mejora_ADSO.postman_environment.json --reporters cli,htmlextra --reporter-htmlextra-export ../evidencias/03_api/newman-reporte.html
```

Resultado real:

```text
requests 19
assertions 40
failed    0
```

La colección incluye respuestas 200, 201, 400, 401, 404, 405, 422, creación/verificación/actualización/eliminación de un registro temporal y limpieza posterior.

Evidencias: `evidencias/03_api/newman-resultados.json`, `evidencias/03_api/newman-reporte.html` y `evidencias/03_api/04_newman_resumen.png`.

## 4. Evidencias visuales web

```powershell
cd tools
node capture_evidence.js
```

El script usa Playwright con Chrome instalado y genera `evidencias/capturas.json`. Las capturas cubren:

- pantalla de login, validación, credenciales incorrectas, dashboard y logout;
- listado, filtros, creación, validación, edición, eliminación, estado vacío y 404;
- respuestas JSON de API y resumen de Newman;
- integración web ↔ API;
- reporte general, filtrado, impresión, PDF y CSV.

## 5. Android

Compilación:

```powershell
$env:ANDROID_HOME = "<ruta del SDK>"
.\gradlew.bat assembleDebug
```

Evidencia: `evidencias/06_movil/compilacion_gradle.txt`.

Ejecución realizada:

1. Emulador `PlanMejoraAdso` (API 30, x86_64) iniciado con WHPX.
2. `adb install -r app-debug.apk` → `Success`.
3. `am start -n com.sena.planmejoraadso/.MainActivity`.
4. Árbol UI obtenido con `uiautomator dump`; muestra **10 aprendices**, el endpoint `http://10.0.2.2:8000/api/aprendices?per_page=100` y registros reales.
5. Captura de carga al pulsar **Actualizar**.
6. Captura de error al detener temporalmente el servidor PHP y pulsar **Actualizar**.
7. Reinicio del servidor y recaptura de la pantalla final con datos.

Evidencias: `03_pantalla_android.png`, `04_estado_carga.png`, `05_estado_error.png`, `ui_arbol_android.xml` y `verificacion_emulador.txt`.

### No ejecutado

- Prueba en **dispositivo físico**: no disponible en este entorno. En ese caso se debe reemplazar `10.0.2.2` por la IP local del computador, según `mobile/PlanMejoraAdso/README.md`.

## Reproducción limpia

1. Importar `database/base_datos.sql`.
2. Iniciar MySQL y el servidor PHP en `0.0.0.0:8000`.
3. Ejecutar lint, suite PHP y Newman.
4. Ejecutar Playwright si se desean regenerar capturas.
5. Verificar que MySQL vuelve a 10 aprendices.
6. Compilar y ejecutar la app Android si hay SDK/emulador disponible.
