package com.sena.planmejoraadso.data

import android.os.Build
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import org.json.JSONArray
import org.json.JSONObject
import java.io.IOException
import java.net.HttpURLConnection
import java.net.SocketTimeoutException
import java.net.URL
import java.net.UnknownHostException

/**
 * Consumo del endpoint GET /api/aprendices.
 *
 * Se usa HttpURLConnection para mantener el proyecto sin dependencias
 * externas de red y demostrar el manejo explícito de códigos HTTP,
 * tiempos de espera y errores de conexión.
 */
class AprendizRepository {

    suspend fun getAprendices(): List<Aprendiz> = withContext(Dispatchers.IO) {
        var connection: HttpURLConnection? = null

        try {
            connection = (URL(ApiConfig.APRENDICES_URL).openConnection() as HttpURLConnection).apply {
                requestMethod = "GET"
                connectTimeout = ApiConfig.CONNECT_TIMEOUT_MS
                readTimeout = ApiConfig.READ_TIMEOUT_MS
                setRequestProperty("Accept", "application/json")
                setRequestProperty("User-Agent", "PlanMejoraAdso-Android/${Build.VERSION.RELEASE}")
            }

            val statusCode = connection.responseCode
            val stream = if (statusCode in 200..299) connection.inputStream else connection.errorStream
            val body = stream?.bufferedReader(Charsets.UTF_8)?.use { it.readText() }.orEmpty()

            if (statusCode !in 200..299) {
                throw ApiException(extractErrorMessage(body, statusCode))
            }

            parseResponse(body)
        } catch (exception: ApiException) {
            throw exception
        } catch (exception: SocketTimeoutException) {
            throw ApiException("La conexión tardó demasiado. Verifica que el servidor PHP esté activo en 10.0.2.2:8000.")
        } catch (exception: UnknownHostException) {
            throw ApiException("No se encontró el servidor 10.0.2.2. Inicia el emulador y el servidor PHP.")
        } catch (exception: IOException) {
            throw ApiException("No fue posible conectar con la API REST. Revisa la red y vuelve a intentarlo.")
        } finally {
            connection?.disconnect()
        }
    }

    private fun parseResponse(body: String): List<Aprendiz> {
        val json = runCatching { JSONObject(body) }.getOrElse {
            throw ApiException("La API respondió un JSON inválido.")
        }

        if (!json.optBoolean("success", false)) {
            throw ApiException(json.optString("message", "La API no confirmó la consulta."))
        }

        val data: JSONArray = json.optJSONArray("data") ?: JSONArray()
        val aprendices = ArrayList<Aprendiz>(data.length())

        for (index in 0 until data.length()) {
            val item = data.optJSONObject(index) ?: continue
            aprendices.add(
                Aprendiz(
                    id = item.optInt("id"),
                    documento = item.optString("documento"),
                    nombre = item.optString("nombre"),
                    correo = item.optString("correo"),
                    programa = item.optString("programa"),
                    estado = item.optString("estado", "Inactivo")
                )
            )
        }

        return aprendices
    }

    private fun extractErrorMessage(body: String, statusCode: Int): String {
        val message = runCatching { JSONObject(body).optString("message") }.getOrNull()
        return if (!message.isNullOrBlank()) {
            "$message (HTTP $statusCode)"
        } else {
            "La API respondió con el código HTTP $statusCode."
        }
    }
}
