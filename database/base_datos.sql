-- =====================================================================
-- PLAN DE MEJORAMIENTO ADSO
-- Sistema de Gestión de Aprendices
-- Script completo: base de datos, tablas, índices y datos iniciales.
--
-- Motor: MySQL / MariaDB (XAMPP)
-- Importar desde phpMyAdmin o con:
--   mysql -u root -p < database/base_datos.sql
--
-- Usuarios de prueba:
--   admin@sena.edu.co       / Admin123*
--   instructor@sena.edu.co  / Instructor123*
-- Las contraseñas están almacenadas con password_hash() de PHP.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `plan_mejora_adso`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `plan_mejora_adso`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `aprendices`;
DROP TABLE IF EXISTS `usuarios`;

-- ---------------------------------------------------------------------
-- Tabla de usuarios del sistema
-- ---------------------------------------------------------------------
CREATE TABLE `usuarios` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(120) NOT NULL,
    `correo` VARCHAR(150) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `rol` VARCHAR(50) NOT NULL DEFAULT 'Administrador',
    `ultimo_acceso` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_usuarios_correo` (`correo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabla de aprendices
-- ---------------------------------------------------------------------
CREATE TABLE `aprendices` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `documento` VARCHAR(20) NOT NULL,
    `nombre` VARCHAR(150) NOT NULL,
    `correo` VARCHAR(150) NOT NULL,
    `programa` VARCHAR(150) NOT NULL,
    `estado` ENUM('Activo', 'Inactivo') NOT NULL DEFAULT 'Activo',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_aprendices_documento` (`documento`),
    KEY `idx_aprendices_estado` (`estado`),
    KEY `idx_aprendices_programa` (`programa`),
    KEY `idx_aprendices_nombre` (`nombre`),
    KEY `idx_aprendices_correo` (`correo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Datos iniciales de usuarios
-- Contraseñas: Admin123* e Instructor123*
-- ---------------------------------------------------------------------
INSERT INTO `usuarios`
    (`nombre`, `correo`, `password_hash`, `rol`, `created_at`, `updated_at`)
VALUES
    (
        'Administrador SENA',
        'admin@sena.edu.co',
        '$2y$10$vGeg.yTu01voABlZeLZtn.PGJskWMRpvZ5hPQNWKXXB7O33Ncae5S',
        'Administrador',
        NOW(),
        NOW()
    ),
    (
        'Instructora ADSO',
        'instructor@sena.edu.co',
        '$2y$10$fJqiGwezpY9wOildGsymuen9QD1mV8/99USitOvOB.4e4Tlh.7TPa',
        'Instructor',
        NOW(),
        NOW()
    );

-- ---------------------------------------------------------------------
-- Datos iniciales de aprendices (10 registros para probar reportes)
-- ---------------------------------------------------------------------
INSERT INTO `aprendices`
    (`documento`, `nombre`, `correo`, `programa`, `estado`, `created_at`, `updated_at`)
VALUES
    ('1001234567', 'Laura Méndez',       'laura.mendez@correo.com',       'ADSO',                        'Activo',   '2026-11-18 08:15:00', '2026-11-18 08:15:00'),
    ('1002345678', 'Carlos Pérez',       'carlos.perez@correo.com',       'ADSO',                        'Activo',   '2026-11-19 09:20:00', '2026-11-19 09:20:00'),
    ('1003456789', 'Diana Ruiz',         'diana.ruiz@correo.com',         'ADSO',                        'Inactivo', '2026-11-20 10:05:00', '2026-11-20 10:05:00'),
    ('1004567890', 'Juan Gómez',         'juan.gomez@correo.com',         'Programación de Software',    'Activo',   '2026-11-21 11:30:00', '2026-11-21 11:30:00'),
    ('1005678901', 'María Torres',       'maria.torres@correo.com',       'Análisis y Desarrollo de Software', 'Activo', '2026-11-22 12:10:00', '2026-11-22 12:10:00'),
    ('1006789012', 'Andrés Ramírez',     'andres.ramirez@correo.com',     'Desarrollo de Videojuegos',   'Inactivo', '2026-11-23 13:45:00', '2026-11-23 13:45:00'),
    ('1007890123', 'Sofía Herrera',      'sofia.herrera@correo.com',      'Diseño de Software',          'Activo',   '2026-11-24 14:00:00', '2026-11-24 14:00:00'),
    ('1008901234', 'Felipe Castro',      'felipe.castro@correo.com',      'ADSO',                        'Activo',   '2026-11-25 15:20:00', '2026-11-25 15:20:00'),
    ('1009012345', 'Valentina López',    'valentina.lopez@correo.com',    'Programación de Software',    'Inactivo', '2026-11-26 16:10:00', '2026-11-26 16:10:00'),
    ('1010123456', 'Santiago Mora',      'santiago.mora@correo.com',      'ADSO',                        'Activo',   '2026-11-27 17:25:00', '2026-11-27 17:25:00');

SET FOREIGN_KEY_CHECKS = 1;
