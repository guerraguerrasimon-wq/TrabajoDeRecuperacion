# API REST · Plan de Mejoramiento ADSO

Base URL local: `http://127.0.0.1:8000`

La API responde **solo JSON** con `Content-Type: application/json; charset=utf-8` y codificación UTF-8 sin escapes Unicode.

## Formato de respuesta

Éxito:

```json
{
  "success": true,
  "message": "Aprendices consultados correctamente.",
  "data": [],
  "meta": { "total": 10, "page": 1, "per_page": 50, "total_pages": 1 }
}
```

Error:

```json
{
  "success": false,
  "message": "Aprendiz no encontrado.",
  "errors": {},
  "meta": { "id": 999999 }
}
```

`errors` aparece cuando el problema corresponde a campos concretos; `meta` aparece cuando hay información adicional.

## Autenticación

| Operación | Autenticación |
| --- | --- |
| `GET /api`, `GET /api/health`, `GET /api/aprendices...` | Pública |
| `POST`, `PUT`, `DELETE` | `X-API-Key: plan-mejora-adso-api-key-2026` o `Authorization: Bearer <key>` o sesión web válida |

La comparación de la clave usa `hash_equals()`. Si falta o es incorrecta, la respuesta es `401` con `WWW-Authenticate: Bearer`.

## Endpoints

| Método | Ruta | Descripción | Códigos |
| --- | --- | --- | --- |
| GET | `/api` | Información, endpoints y filtros disponibles | 200 |
| GET | `/api/health` | Conexión MySQL y totales reales | 200 / 503 |
| GET | `/api/aprendices` | Lista paginada y filtrable | 200 / 422 |
| GET | `/api/aprendices/{id}` | Detalle de un aprendiz | 200 / 404 |
| POST | `/api/aprendices` | Crea un aprendiz | 201 / 400 / 401 / 415 / 422 |
| PUT | `/api/aprendices/{id}` | Actualiza un aprendiz | 200 / 401 / 404 / 415 / 422 |
| DELETE | `/api/aprendices/{id}` | Elimina un aprendiz | 200 / 401 / 404 |

### Filtros y paginación de `GET /api/aprendices`

| Parámetro | Descripción |
| --- | --- |
| `estado` | `Activo` o `Inactivo` |
| `programa` | Coincidencia exacta |
| `search` | Busca en documento, nombre y correo |
| `page` | Página, mínimo 1 |
| `per_page` | Registros por página, de 1 a 100 (por defecto 50) |

Ejemplo:

```text
GET /api/aprendices?estado=Activo&programa=ADSO&search=Carlos&page=1&per_page=10
```

## Campos de un aprendiz

| Campo | Tipo | Validación |
| --- | --- | --- |
| `documento` | string | Obligatorio, 6 a 15 dígitos, único en MySQL |
| `nombre` | string | Obligatorio, 3 a 150 caracteres |
| `correo` | string | Obligatorio, formato email, máximo 150 |
| `programa` | string | Obligatorio, 3 a 150 caracteres |
| `estado` | string | Obligatorio: `Activo` o `Inactivo` |

El `id` es autoincremental y lo asigna MySQL.

## Ejemplos con curl

### Consultar estado

```powershell
curl http://127.0.0.1:8000/api/health
```

### Listar con filtro

```powershell
curl "http://127.0.0.1:8000/api/aprendices?estado=Activo&per_page=10"
```

### Detalle

```powershell
curl http://127.0.0.1:8000/api/aprendices/1
```

### Crear

```powershell
curl -X POST http://127.0.0.1:8000/api/aprendices `
  -H "Content-Type: application/json" `
  -H "X-API-Key: plan-mejora-adso-api-key-2026" `
  -d '{"documento":"9988776655","nombre":"Aprendiz API","correo":"aprendiz.api@correo.com","programa":"ADSO","estado":"Activo"}'
```

Respuesta `201` con cabecera `Location: /api/aprendices/{id}`.

### Actualizar con PUT real

```powershell
curl -X PUT http://127.0.0.1:8000/api/aprendices/1 `
  -H "Content-Type: application/json" `
  -H "X-API-Key: plan-mejora-adso-api-key-2026" `
  -d '{"documento":"1002345678","nombre":"Carlos Pérez","correo":"carlos.perez@correo.com","programa":"ADSO","estado":"Inactivo"}'
```

### Eliminar con DELETE real

```powershell
curl -X DELETE http://127.0.0.1:8000/api/aprendices/1 `
  -H "X-API-Key: plan-mejora-adso-api-key-2026"
```

## Códigos de estado

| Código | Significado en esta API |
| --- | --- |
| 200 | Consulta o actualización correcta |
| 201 | Recurso creado; incluye `Location` |
| 204 | Preflight `OPTIONS` correcto |
| 400 | Cuerpo JSON vacío o inválido |
| 401 | Falta API key válida |
| 404 | Recurso inexistente |
| 405 | Método no permitido; incluye cabecera `Allow` |
| 415 | `Content-Type` distinto de `application/json` en escritura |
| 422 | Validación de campos o documento duplicado |
| 503 | API activa pero MySQL no disponible |

## Postman y Newman

Archivos:

- `docs/postman/Plan_Mejora_ADSO.postman_collection.json`
- `docs/postman/Plan_Mejora_ADSO.postman_environment.json`

Importa ambos en Postman, selecciona el entorno **Plan de Mejoramiento ADSO · Local** y ejecuta la colección.

Desde `tools/`:

```powershell
npx newman run ../docs/postman/Plan_Mejora_ADSO.postman_collection.json -e ../docs/postman/Plan_Mejora_ADSO.postman_environment.json --reporters cli,htmlextra --reporter-htmlextra-export ../evidencias/03_api/newman-reporte.html
```

Resultado obtenido: **19 peticiones, 40 assertions, 0 fallos**. Informe JSON: `evidencias/03_api/newman-resultados.json`; informe HTML: `evidencias/03_api/newman-reporte.html`.

## Consumo desde Android

La app Kotlin usa:

```text
GET http://10.0.2.2:8000/api/aprendices?per_page=100
```

`10.0.2.2` es el alias del equipo anfitrión dentro del emulador. La app interpreta `success`, `data`, `message` y los campos `id`, `documento`, `nombre`, `correo`, `programa` y `estado`.
