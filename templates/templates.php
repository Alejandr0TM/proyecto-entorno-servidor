<?php

use PlantillaAW\Seguridad\Seguridad;

$rutaBase = defined('RUTA_APP') ? RUTA_APP : '';
$titulo = "ChessHub - Torneos y Partidas de Ajedrez";
$rutaScript = $rutaBase . "/js/script.js";
$cabecera = "ChessHub · Gestión de Torneos de Ajedrez";

$menu = "<li><a href='" . $rutaBase . "/index.php?c=torneo&a=index'>Torneos</a></li>";
$menu .= "<li><a href='" . $rutaBase . "/index.php?c=partida&a=index'>Partidas</a></li>";

if (Seguridad::estaAutenticado()) {
    $rol = Seguridad::getRol();
    $loginUsuario = htmlspecialchars(Seguridad::getLogin(), ENT_QUOTES, 'UTF-8');

    if ($rol === 'admin') {
        $menu .= "<li><a href='" . $rutaBase . "/index.php?c=torneo&a=create'>Nuevo Torneo</a></li>";
    }

    $menu .= "<li><a href='" . $rutaBase . "/index.php?c=partida&a=create'>Registrar Partida</a></li>";
    $menu .= "<li class='user'><span>{$loginUsuario} (" . htmlspecialchars($rol, ENT_QUOTES, 'UTF-8') . ")</span></li>";
    $menu .= "<li><a href='" . $rutaBase . "/index.php?c=auth&a=logout'>Cerrar sesión</a></li>";
} else {
    $menu .= "<li><a href='" . $rutaBase . "/index.php?c=auth&a=login'>Iniciar sesión</a></li>";
    $menu .= "<li><a href='" . $rutaBase . "/index.php?c=auth&a=registro'>Registrarse</a></li>";
}

$pie = date('Y') . " ChessHub · Aplicación MVC de Ajedrez";