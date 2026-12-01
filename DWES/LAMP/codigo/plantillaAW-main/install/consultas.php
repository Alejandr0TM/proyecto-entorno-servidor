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

// Datos iniciales de ejemplo (usuarios de prueba, torneos, inscripciones y partidas)
$passDemo = password_hash('123456', PASSWORD_DEFAULT);

$consultas[] = "INSERT IGNORE INTO `users` (`id`, `login`, `name`, `surname1`, `surname2`, `email`, `password`, `rol`, `enabled`) VALUES
        (1, 'magnus', 'Magnus', 'Carlsen', NULL, 'magnus@chesshub.local', '$passDemo', 'registrado', 1),
        (2, 'judit', 'Judit', 'Polgar', NULL, 'judit@chesshub.local', '$passDemo', 'registrado', 1);";

$consultas[] = "INSERT IGNORE INTO `torneos` (`id`, `nombre`, `descripcion`, `fecha_inicio`, `estado`, `creado_por`) VALUES
        (1, 'Open de Primavera ChessHub', 'Torneo clásico a ritmo estándar abierto a todos los socios del club.', '2026-05-15', 'en_curso', NULL),
        (2, 'Torneo Blitz Nocturno', 'Partidas rápidas de 3+2 minutos por jugador.', '2026-06-10', 'abierto', NULL);";

$consultas[] = "INSERT IGNORE INTO `inscripciones` (`id`, `torneo_id`, `user_id`, `puntos`) VALUES
        (1, 1, 1, 1.5),
        (2, 1, 2, 0.5),
        (3, 2, 1, 0.0);";

$consultas[] = "INSERT IGNORE INTO `partidas` (`id`, `torneo_id`, `jugador_blancas_id`, `jugador_negras_id`, `resultado`, `pgn`, `registrado_por`) VALUES
        (1, 1, 1, 2, '1-0', '1. e4 e5 2. Nf3 Nc6 3. Bb5 a6 4. Ba4 Nf6 5. O-O Be7', 1),
        (2, 1, 2, 1, '1/2-1/2', '1. d4 Nf6 2. c4 g6 3. Nc3 Bg7 4. e4 d6', 2);";
