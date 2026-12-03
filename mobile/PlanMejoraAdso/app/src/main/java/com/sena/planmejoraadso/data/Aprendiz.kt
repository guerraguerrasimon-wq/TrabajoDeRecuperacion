package com.sena.planmejoraadso.data

/**
 * Aprendiz tal como lo entrega la API REST.
 */
data class Aprendiz(
    val id: Int,
    val documento: String,
    val nombre: String,
    val correo: String,
    val programa: String,
    val estado: String
)
