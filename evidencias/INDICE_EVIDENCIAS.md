# Evidencias · Plan de Mejoramiento ADSO

Todas las evidencias fueron generadas en el entorno local con el sistema real. No hay capturas simuladas ni resultados inventados.

## Resumen

| Carpeta | Contenido | Resultado |
| --- | --- | --- |
| `01_autenticacion` | Login, validación, error, dashboard, logout | 11 pruebas PASS |
| `02_crud` | Listado, filtros, formulario, edición, eliminación, 404 | 16 pruebas PASS |
| `03_api` | JSON, 404, Newman JSON/HTML, captura | 18 pruebas PASS; 19 requests / 40 assertions / 0 fallos |
| `04_integracion` | Dashboard API, registro API en web, verificación JSON | 7 pruebas PASS |
| `05_reportes` | Reporte general, filtrado, impresión, PDF y CSV | 9 pruebas PASS |
| `06_movil` | API, app Android, carga, error, compilación, árbol UI | 3 pruebas PASS + ejecución en emulador |

Resultado consolidado: **64/64 pruebas funcionales aprobadas**. Archivo raíz: `resultados_consolidados.json`.

## 01 · Autenticación

| Archivo | Qué demuestra |
| --- | --- |
| `01_pantalla_login.png` | Formulario de login con diseño Bootstrap |
| `02_validacion_servidor.png` | Errores de validación generados en PHP |
| `03_credenciales_incorrectas.png` | Rechazo de credenciales inválidas |
| `04_dashboard_sesion_iniciada.png` | Sesión activa con usuario autenticado |
| `05_cierre_sesion_confirmado.png` | Logout y mensaje de confirmación |
| `resultados_pruebas.txt` | 11 pruebas `AUTH-*` aprobadas |

## 02 · CRUD

| Archivo | Qué demuestra |
| --- | --- |
| `01_listado_registros.png` | Datos reales de MySQL en el listado |
| `02_filtro_estado_inactivo.png` | Filtro por estado |
| `03_formulario_creacion.png` | Formulario de creación |
| `04_validacion_campos_obligatorios.png` | Validación del servidor |
| `05_registro_creado.png` | Registro persistido y confirmado |
| `06_formulario_edicion.png` | Formulario de edición con datos actuales |
| `07_registro_actualizado.png` | Cambios guardados en MySQL |
| `08_confirmacion_eliminacion.png` | Modal de confirmación de borrado |
| `09_estado_vacio_filtro.png` | Estado vacío sin coincidencias |
| `10_error_404.png` | Página 404 para ID inexistente |
| `resultados_pruebas.txt` | 16 pruebas `CRUD-*` aprobadas |

## 03 · API REST

| Archivo | Qué demuestra |
| --- | --- |
| `01_listado_json.png` | `GET /api/aprendices` con estructura JSON |
| `02_detalle_json.png` | `GET /api/aprendices/{id}` |
| `03_error_404_json.png` | Error JSON consistente con HTTP 404 |
| `04_newman_resumen.png` | Resumen de la ejecución Newman |
| `newman-resultados.json` | Resultado completo de Newman |
| `newman-reporte.html` | Informe HTML de Newman |
| `resultados_pruebas.txt` | 18 pruebas `API-*` aprobadas |

## 04 · Integración

| Archivo | Qué demuestra |
| --- | --- |
| `01_dashboard_estado_api.png` | Dashboard consumiendo `/api/health` |
| `02_registro_creado_por_api_en_web.png` | Registro creado por API visible en la web |
| `03_verificacion_json_desde_web.png` | Detalle web contrastado con JSON de la API |
| `resultados_pruebas.txt` | 7 pruebas `INT-*` aprobadas |

## 05 · Reportes

| Archivo | Qué demuestra |
| --- | --- |
| `01_reporte_general.png` | Columnas, totales y datos generales |
| `02_reporte_filtrado.png` | Filtro aplicado con totales coherentes |
| `03_vista_impresion.png` | Vista imprimible sin menú |
| `04_reporte_aprendices.pdf` | PDF generado desde la vista imprimible |
| `05_reporte_exportado.csv` | CSV real con BOM UTF-8, separador `;` y totales |
| `resultados_pruebas.txt` | 9 pruebas `REP-*` aprobadas |

## 06 · Móvil Kotlin

| Archivo | Qué demuestra |
| --- | --- |
| `01_respuesta_api_consumida_android.png` | Respuesta JSON que consume la app |
| `03_pantalla_android.png` | App real en emulador con 10 aprendices |
| `04_estado_carga.png` | Estado de carga al pulsar **Actualizar** |
| `05_estado_error.png` | Estado de error al detener temporalmente el servidor |
| `compilacion_gradle.txt` | Salida de `assembleDebug` con `BUILD SUCCESSFUL` |
| `ui_arbol_android.xml` | Árbol UI con endpoint, contador y registros reales |
| `verificacion_emulador.txt` | Resumen de compilación, instalación y pruebas en emulador |
| `manifiesto_movil.json` | Tamaños y fechas de las evidencias móviles |
| `resultados_pruebas.txt` | 3 pruebas `MOV-*` aprobadas |

> El archivo `03_pantalla_android.png` no tiene un `02_` previo porque la numeración conserva el orden de captura original; no falta evidencia.

## Archivos raíz

| Archivo | Uso |
| --- | --- |
| `capturas.json` | Manifiesto generado por Playwright para las capturas web |
| `resultados_consolidados.json` | Resultado completo de las 64 pruebas |

## Cómo regenerar

```powershell
php tests/run_all.php
cd tools
npx newman run ../docs/postman/Plan_Mejora_ADSO.postman_collection.json -e ../docs/postman/Plan_Mejora_ADSO.postman_environment.json --reporters cli,htmlextra --reporter-htmlextra-export ../evidencias/03_api/newman-reporte.html
node capture_evidence.js
```

La compilación Android se documenta en `mobile/PlanMejoraAdso/README.md` y en `06_movil/verificacion_emulador.txt`.
