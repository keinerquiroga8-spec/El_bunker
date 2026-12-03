-- Esquema completo de base de datos para El Bunker (Ruleta 10 Jugadores + Cuentas + Retos)
CREATE DATABASE IF NOT EXISTS `el_bunker` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `el_bunker`;

CREATE TABLE IF NOT EXISTS `usuarios` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `apodo` VARCHAR(40) NOT NULL,
    `nombre_completo` VARCHAR(80) NULL DEFAULT NULL,
    `email` VARCHAR(120) NULL DEFAULT NULL,
    `password_hash` VARCHAR(255) NULL DEFAULT NULL,
    `avatar_color` VARCHAR(20) NOT NULL DEFAULT '#e11d48',
    `rol` ENUM('jugador','admin') NOT NULL DEFAULT 'jugador',
    `bloqueado` TINYINT(1) NOT NULL DEFAULT 0,
    `puntos` INT(11) NOT NULL DEFAULT 10000,
    `partidas_jugadas` INT(11) NOT NULL DEFAULT 0,
    `partidas_ganadas` INT(11) NOT NULL DEFAULT 0,
    `ultimo_bono` TIMESTAMP NULL DEFAULT NULL,
    `ultima_actividad` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `apodo` (`apodo`),
    UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ruleta_partidas` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `codigo` VARCHAR(20) NOT NULL,
    `max_jugadores` TINYINT(3) UNSIGNED NOT NULL DEFAULT 10,
    `estado` ENUM('abierta','finalizada') NOT NULL DEFAULT 'abierta',
    `creador_id` INT(11) NULL DEFAULT NULL,
    `numero_ganador` TINYINT(3) UNSIGNED NULL DEFAULT NULL,
    `indice_casilla` TINYINT(3) UNSIGNED NULL DEFAULT NULL,
    `color_ganador` ENUM('rojo','negro','verde') NULL DEFAULT NULL,
    `pozo_total` INT(11) NOT NULL DEFAULT 0,
    `total_pagado` INT(11) NOT NULL DEFAULT 0,
    `creada_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `finalizada_en` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_estado` (`estado`),
    CONSTRAINT `fk_ruleta_creador` FOREIGN KEY (`creador_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ruleta_apuestas` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `partida_id` INT(11) NOT NULL,
    `usuario_id` INT(11) NOT NULL,
    `color` ENUM('rojo','negro','verde') NOT NULL,
    `monto` INT(11) NOT NULL,
    `premio` INT(11) NOT NULL DEFAULT 0,
    `gano` TINYINT(1) NOT NULL DEFAULT 0,
    `creada_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_partida_usuario` (`partida_id`, `usuario_id`),
    CONSTRAINT `fk_ruleta_apuestas_partida` FOREIGN KEY (`partida_id`) REFERENCES `ruleta_partidas` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ruleta_apuestas_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `retos` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `creador` VARCHAR(40) NOT NULL,
    `titulo` VARCHAR(180) NOT NULL,
    `estado` ENUM('abierto','cerrado') DEFAULT 'abierto',
    `ganador` ENUM('pendiente','si','no') DEFAULT 'pendiente',
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `apuestas` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `reto_id` INT(11) NOT NULL,
    `usuario_id` INT(11) NOT NULL,
    `eleccion` ENUM('si','no') NOT NULL,
    `monto` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `reto_id` (`reto_id`),
    KEY `usuario_id` (`usuario_id`),
    CONSTRAINT `apuestas_ibfk_1` FOREIGN KEY (`reto_id`) REFERENCES `retos` (`id`) ON DELETE CASCADE,
    CONSTRAINT `apuestas_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
