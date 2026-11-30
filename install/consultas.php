<?php
// Al menos tenemos que tener la tabla users con los siguientes campos mínimos
// podemos cambiar los roles modificando el enum
$consultas[] = "CREATE TABLE if not exists `users` (
        `id` SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `login` VARCHAR(50) NOT NULL ,
        `name` VARCHAR(100) NOT NULL ,
        `surname1` VARCHAR(100) NOT NULL ,
        `surname2` VARCHAR(100) NULL ,
        `email` VARCHAR(100) NOT NULL ,
        `password` VARCHAR(512) NOT NULL ,
        `rol` ENUM('admin','registrado') NOT NULL default('registrado') ,
        `enabled` BOOLEAN NOT NULL default('1') ,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
         PRIMARY KEY (`id`),
         UNIQUE (`login`),
         UNIQUE (`email`))
         ENGINE = InnoDB; ";

$consultas[] = "CREATE TABLE IF NOT EXISTS `torneos` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `nombre` VARCHAR(120) NOT NULL,
        `descripcion` TEXT NULL,
        `fecha_inicio` DATE NOT NULL,
        `estado` ENUM('abierto', 'en_curso', 'finalizado') NOT NULL DEFAULT 'abierto',
        `creado_por` SMALLINT UNSIGNED NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        CONSTRAINT `fk_torneos_creador` FOREIGN KEY (`creado_por`) REFERENCES `users`(`id`) ON DELETE SET NULL
    ) ENGINE = InnoDB;";

$consultas[] = "CREATE TABLE IF NOT EXISTS `inscripciones` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `torneo_id` INT UNSIGNED NOT NULL,
        `user_id` SMALLINT UNSIGNED NOT NULL,
        `puntos` DECIMAL(4,1) NOT NULL DEFAULT 0.0,
        `fecha_inscripcion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_torneo_usuario` (`torneo_id`, `user_id`),
        CONSTRAINT `fk_inscripciones_torneo` FOREIGN KEY (`torneo_id`) REFERENCES `torneos`(`id`) ON DELETE CASCADE,
        CONSTRAINT `fk_inscripciones_usuario` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE = InnoDB;";

$consultas[] = "CREATE TABLE IF NOT EXISTS `partidas` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `torneo_id` INT UNSIGNED NOT NULL,
        `jugador_blancas_id` SMALLINT UNSIGNED NOT NULL,
        `jugador_negras_id` SMALLINT UNSIGNED NOT NULL,
        `resultado` ENUM('pendiente', '1-0', '0-1', '1/2-1/2') NOT NULL DEFAULT 'pendiente',
        `pgn` TEXT NULL,
        `registrado_por` SMALLINT UNSIGNED NULL,
        `fecha_partida` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        CONSTRAINT `fk_partidas_torneo` FOREIGN KEY (`torneo_id`) REFERENCES `torneos`(`id`) ON DELETE CASCADE,
        CONSTRAINT `fk_partidas_blancas` FOREIGN KEY (`jugador_blancas_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
        CONSTRAINT `fk_partidas_negras` FOREIGN KEY (`jugador_negras_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
        CONSTRAINT `fk_partidas_registrador` FOREIGN KEY (`registrado_por`) REFERENCES `users`(`id`) ON DELETE SET NULL
    ) ENGINE = InnoDB;";