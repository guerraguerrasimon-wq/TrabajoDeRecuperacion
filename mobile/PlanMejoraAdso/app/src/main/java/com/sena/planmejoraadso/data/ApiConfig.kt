package com.sena.planmejoraadso.data

/**
 * Configuración central de la API.
 *
 * 10.0.2.2 es el alias especial que usa el emulador de Android Studio
 * para acceder al equipo anfitrión (localhost). El servidor PHP debe
 * escuchar en el puerto 8000.
 */
object ApiConfig {
    const val EMULATOR_HOST = "10.0.2.2"
    const val PORT = 8000
    const val BASE_URL = "http://$EMULATOR_HOST:$PORT/"

    const val APRENDICES_ENDPOINT = "api/aprendices?per_page=100"
    const val APRENDICES_URL = BASE_URL + APRENDICES_ENDPOINT

    const val CONNECT_TIMEOUT_MS = 10_000
    const val READ_TIMEOUT_MS = 15_000
}
