# ChessHub · Gestión de Torneos y Partidas de Ajedrez (MVC en PHP)

Aplicación web desarrollada en PHP bajo el patrón de arquitectura **Modelo-Vista-Controlador (MVC)** partiendo de la estructura base `plantillaAW`. Permite gestionar torneos de ajedrez, inscripciones de jugadores, registro de partidas con notación PGN, cálculo automático de clasificaciones y exportación de actas en PDF.

## Integrantes y reparto de responsabilidades

- **Alejandro Torres (Coordinador de Git / Integrador):** Gestión de ramas (`main`, `dev`, `feature/...`), revisión de Pull Requests, gestión de `composer.json` y `composer.lock`, e integración de `dompdf/dompdf`.
- **Alejandro Lopez (Responsable de Instalador y Modelos):** Diseño de base de datos, actualización de `install/consultas.php` y desarrollo de `TorneoModel`, `PartidaModel`, `InscripcionModel` y `UsuarioModel` heredando de `PlantillaAW\Model\Model`.
- **Ambos (Responsable de Interfaz, Vistas y Controladores):** Adaptación de `templates/base1.php`, `templates/templates.php`, `css/styles.css`, desarrollo de `AuthController`, `TorneoController` y `PartidaController`, y control de acceso mediante `PlantillaAW\Seguridad\Seguridad`.

## Librería de Composer utilizada

- **`dompdf/dompdf` (`^0.6.2`):** Se utiliza en `src/Controller/TorneoController.php` (método `exportarPdf()`, accesible desde `?c=torneo&a=exportarPdf&id={id}`) para generar y descargar dinámicamente el acta oficial y la tabla de clasificación actualizada de cada torneo en formato PDF.

## Roles y casos de uso

- **Visitante anónimo:** Puede consultar el listado de torneos, ver el detalle y la clasificación de cada torneo, descargar el acta en PDF, consultar el listado de partidas, iniciar sesión o registrarse como jugador.
- **Usuario registrado (`registrado`):** Además de lo anterior, puede inscribirse en torneos abiertos, registrar nuevas partidas y editar o eliminar únicamente las partidas en las que participa (blancas o negras) o que él mismo registró.
- **Administrador (`admin`):** Control total sobre la plataforma: crear, editar y eliminar cualquier torneo, inscribirse, y crear, editar o eliminar cualquier partida.

## Diseño de la Base de Datos

Además de la tabla `users` incluida en `plantillaAW`, se han creado las siguientes tablas en `install/consultas.php`:

- **`torneos`**: `id` (PK `INT UNSIGNED AUTO_INCREMENT`), `nombre`, `descripcion`, `fecha_inicio`, `estado` (`abierto`, `en_curso`, `finalizado`), `creado_por` (FK a `users.id`), `created_at`.
- **`inscripciones`**: `id` (PK `INT UNSIGNED AUTO_INCREMENT`), `torneo_id` (FK a `torneos.id`), `user_id` (FK a `users.id`), `puntos`, `fecha_inscripcion`, con restricción única `(torneo_id, user_id)`.
- **`partidas`**: `id` (PK `INT UNSIGNED AUTO_INCREMENT`), `torneo_id` (FK a `torneos.id`), `jugador_blancas_id` (FK a `users.id`), `jugador_negras_id` (FK a `users.id`), `resultado` (`pendiente`, `1-0`, `0-1`, `1/2-1/2`), `pgn`, `registrado_por` (FK a `users.id`), `fecha_partida`.

## Instalación y despliegue

1. Clonar el repositorio:
   ```bash
   git clone <url-del-repositorio>
   cd plantillaAW-main
   ```
2. Instalar dependencias de Composer:
   ```bash
   composer install
   ```
3. Asegurarse de que la base de datos MySQL/MariaDB existe y abrir en el navegador:
   ```
   http://localhost/<ruta-del-proyecto>/install/install.php
   ```
   Rellenar los datos de conexión y los datos del primer usuario administrador. El instalador generará `config/config.php`, creará todas las tablas e insertará datos iniciales de ejemplo.

## Manual de uso y credenciales de prueba

- **Administrador:** El usuario y contraseña configurados durante el paso de instalación en `install/install.php`.
- **Usuarios registrados de ejemplo (precargados por `install/consultas.php`):**
  - Jugador 1: `magnus` / `123456`
  - Jugador 2: `judit` / `123456`
- **Flujo básico:**
  1. Acceder a **Torneos** (`?c=torneo&a=index`) para ver torneos, inscribirse (`Inscribirse`), ver su clasificación (`Ver / Clasificación`) o descargar el PDF (`PDF`).
  2. Como administrador, usar **Nuevo Torneo** (`?c=torneo&a=create`) para abrir nuevos torneos.
  3. Usar **Registrar Partida** (`?c=partida&a=create`) para anotar enfrentamientos, resultados (`1-0`, `0-1`, `1/2-1/2`) y notación PGN; la clasificación del torneo se recalcula automáticamente.
