# PlanMejoraAdso · Aplicación Android (Kotlin)

Aplicación nativa Android que consume el endpoint público
`GET /api/aprendices` del Plan de Mejoramiento ADSO y muestra los aprendices
en una lista con estados de carga, vacío y error.

## Requisitos

- Android Studio (Ladybug o superior recomendado).
- JDK 17 o superior.
- Emulador Android con API 24 o superior.
- Servidor PHP del proyecto escuchando en el equipo anfitrión:
  `php -S 0.0.0.0:8000 -t public public/index.php`
- MySQL con la base `plan_mejora_adso` importada.

## Configuración de red

El archivo `app/src/main/java/com/sena/planmejoraadso/data/ApiConfig.kt`
define la URL base:

```kotlin
const val EMULATOR_HOST = "10.0.2.2"
const val PORT = 8000
const val BASE_URL = "http://$EMULATOR_HOST:$PORT/"
```

`10.0.2.2` es el alias del equipo anfitrión dentro del emulador de Android
Studio. No cambies esta IP si usas el emulador.

Si pruebas en un teléfono físico, reemplaza `10.0.2.2` por la IP local del
computador (por ejemplo `192.168.1.20`) y asegúrate de que ambos estén en la
misma red. El servidor debe iniciarse con `0.0.0.0`, no con `127.0.0.1`.

El manifiesto incluye `INTERNET`, `ACCESS_NETWORK_STATE` y una configuración
de seguridad que permite tráfico HTTP local hacia `10.0.2.2`, `localhost` y
`127.0.0.1` (necesario porque el servidor de desarrollo no usa HTTPS).

## Compilar e instalar

Desde Android Studio:

1. Abre la carpeta `mobile/PlanMejoraAdso`.
2. Espera la sincronización de Gradle.
3. Inicia el emulador.
4. Ejecuta la configuración `app`.

Desde la terminal (con el SDK configurado):

```powershell
cd mobile/PlanMejoraAdso
.\gradlew.bat assembleDebug
.\gradlew.bat installDebug
```

En Linux/macOS usa `./gradlew`. El APK se genera en `app/build/outputs/apk/debug/app-debug.apk`.

La compilación ejecutada en este proyecto terminó con `BUILD SUCCESSFUL` y el APK se instaló en un emulador Android 11 (API 30). La evidencia está en `evidencias/06_movil/`.

## Funcionalidad

- Consumo real de la API REST con `HttpURLConnection`.
- Parseo del contrato JSON (`success`, `data`, `message`).
- Lista con `RecyclerView` y `ListAdapter` + `DiffUtil`.
- Avatar con iniciales, documento, programa y estado.
- Botón **Actualizar** y gesto de deslizar para recargar.
- Estado de carga con indicador de progreso.
- Estado vacío cuando la API responde sin registros.
- Estado de error con mensaje y botón **Reintentar**.
- Visualización del endpoint real usado por la app.

## Estructura

```
app/src/main/
├── AndroidManifest.xml
├── java/com/sena/planmejoraadso/
│   ├── MainActivity.kt
│   ├── data/
│   │   ├── ApiConfig.kt
│   │   ├── ApiException.kt
│   │   ├── Aprendiz.kt
│   │   └── AprendizRepository.kt
│   └── ui/AprendizAdapter.kt
└── res/
    ├── layout/activity_main.xml
    ├── layout/item_aprendiz.xml
    ├── drawable/...
    ├── values/...
    └── xml/network_security_config.xml
```

## Solución de problemas

| Síntoma | Causa probable | Solución |
| --- | --- | --- |
| "No fue posible conectar con la API REST" | El servidor PHP no está activo | Ejecuta el servidor en `0.0.0.0:8000` |
| "La conexión tardó demasiado" | Firewall o IP incorrecta | Verifica `10.0.2.2` y las reglas del firewall |
| HTTP 404 | Ruta incorrecta | Comprueba `GET /api/aprendices` en el navegador |
| Lista vacía | No hay registros en MySQL | Importa `database/base_datos.sql` |
| Pantalla en blanco | API devolvió un JSON inesperado | Revisa la respuesta en `http://127.0.0.1:8000/api/aprendices` |
