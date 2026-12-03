# Plan de Mejoramiento ADSO

Sistema independiente para gestionar aprendices ADSO y cubrir las seis actividades del plan de mejoramiento: **autenticación, CRUD, API REST, integración, reportes y aplicación móvil Kotlin**.

> Este proyecto **no reutiliza ni modifica archivos de PANIA**. Todo el código, la base de datos, las pruebas y las evidencias están dentro de esta carpeta.

## Tecnologías usadas

| Capa | Tecnología |
| --- | --- |
| Frontend web | HTML5, CSS3, Bootstrap 5.3.3, Bootstrap Icons, JavaScript |
| Backend | PHP 8.2 nativo (router y MVC propios, sin Composer) |
| Base de datos | MySQL/MariaDB (XAMPP) con PDO y sentencias preparadas |
| API | REST JSON con GET, POST, PUT y DELETE |
| Pruebas API | Postman + Newman |
| Evidencias visuales | Playwright con Chrome instalado |
| Móvil | Android Studio / Gradle / Kotlin / `HttpURLConnection` |
| Servidor local | XAMPP + `php -S` |

## Inicio rápido

### 1. Base de datos

1. Inicia **MySQL** en XAMPP.
2. Importa `database/base_datos.sql` desde phpMyAdmin o ejecuta:

```powershell
& "C:\xampp\mysql\bin\mysql.exe" -u root --default-character-set=utf8mb4 -e "source C:/proyectos-sena/PlanDeMejoramiento/PLAN_MEJORA_ADSO/database/base_datos.sql"
```

El script crea `plan_mejora_adso`, las tablas `usuarios` y `aprendices`, dos usuarios y diez aprendices.

### 2. Servidor web

Desde la raíz del proyecto:

```powershell
php -S 0.0.0.0:8000 -t public public/index.php
```

Abre <http://127.0.0.1:8000>.

> Se usa `0.0.0.0` para que el emulador Android pueda llegar al servidor mediante `10.0.2.2`.

### 3. Credenciales

| Correo | Contraseña | Rol |
| --- | --- | --- |
| `admin@sena.edu.co` | `Admin123*` | Administrador |
| `instructor@sena.edu.co` | `Instructor123*` | Instructor |

Las contraseñas se guardan con `password_hash()` y se validan con `password_verify()`.

Clave de la API: `plan-mejora-adso-api-key-2026` (configurable en `.env`).

## Cobertura de actividades

| # | Actividad | Donde se implementa | Evidencia |
| --- | --- | --- | --- |
| 01 | Autenticación | `app/Core/Auth.php`, `AuthController`, middleware `AuthMiddleware`, vista `auth/login.php` | `evidencias/01_autenticacion/` |
| 02 | CRUD de aprendices | `AprendizController`, `models/Aprendiz.php`, `AprendizValidator`, vistas `aprendices/` | `evidencias/02_crud/` |
| 03 | API REST | `app/Controllers/Api/`, `routes/api.php`, Postman en `docs/postman/` | `evidencias/03_api/` |
| 04 | Integración | Dashboard con `/api/health`, detalle web con verificación JSON, mismo MySQL para web y API | `evidencias/04_integracion/` |
| 05 | Reportes | `ReporteController`, vistas `reportes/`, filtros, impresión y CSV | `evidencias/05_reportes/` |
| 06 | Móvil Kotlin | `mobile/PlanMejoraAdso/` | `evidencias/06_movil/` |

## Rutas principales

### Web

- `GET /login`, `POST /login`, `POST /logout`
- `GET /dashboard`
- `GET /aprendices`, `GET /aprendices/create`, `POST /aprendices`
- `GET /aprendices/{id}`, `GET /aprendices/{id}/edit`, `POST /aprendices/{id}`, `POST /aprendices/{id}/delete`
- `GET /reportes`, `GET /reportes/imprimir`, `GET /reportes/exportar`

### API

- `GET /api` — información del servicio
- `GET /api/health` — estado de MySQL y totales
- `GET /api/aprendices` — listado paginado y filtrable
- `GET /api/aprendices/{id}` — detalle
- `POST /api/aprendices` — crear (201)
- `PUT /api/aprendices/{id}` — actualizar (200)
- `DELETE /api/aprendices/{id}` — eliminar (200)

Las lecturas son públicas. POST, PUT y DELETE requieren `X-API-Key` o una sesión web autenticada. Contrato y ejemplos: [`docs/API.md`](docs/API.md).

## Pruebas

```powershell
# Lint de todos los archivos PHP
Get-ChildItem -Recurse -File -Filter *.php | ForEach-Object { php -l $_.FullName }

# Suite funcional HTTP (64 pruebas)
php tests/run_all.php

# Colección Postman con Newman (19 peticiones / 40 assertions)
cd tools
npx newman run ../docs/postman/Plan_Mejora_ADSO.postman_collection.json -e ../docs/postman/Plan_Mejora_ADSO.postman_environment.json --reporters cli,htmlextra --reporter-htmlextra-export ../evidencias/03_api/newman-reporte.html

# Capturas web con Playwright
cd tools
node capture_evidence.js
```

Resultado registrado: **64/64 pruebas PHP aprobadas** y **19 peticiones / 40 assertions / 0 fallos en Newman**. Detalles: [`docs/PRUEBAS.md`](docs/PRUEBAS.md).

## Aplicación Android

```powershell
cd mobile/PlanMejoraAdso
.\gradlew.bat assembleDebug
```

También puedes abrir `mobile/PlanMejoraAdso` en Android Studio y ejecutar `app` en un emulador. La app usa `http://10.0.2.2:8000/api/aprendices?per_page=100`, muestra la lista en `RecyclerView`, tiene botón **Actualizar**, deslizar para recargar y estados de carga, vacío y error. Guía completa: [`mobile/PlanMejoraAdso/README.md`](mobile/PlanMejoraAdso/README.md).

## Documentación

- [API REST](docs/API.md)
- [Pruebas ejecutadas](docs/PRUEBAS.md)
- [Informe de actividades](docs/INFORME_ACTIVIDADES.md)
- [Guía de presentación de 10 minutos](docs/GUIA_PRESENTACION.md)
- [Índice de evidencias](evidencias/INDICE_EVIDENCIAS.md)
- [Base de datos](database/README.md)

## Estado del repositorio

No se han realizado `commit` ni `push`; la entrega de Git queda a cargo del usuario.
