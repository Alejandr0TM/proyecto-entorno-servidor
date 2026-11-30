<?php
declare(strict_types=1);

$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
}

$configFile = __DIR__ . '/config/config.php';
if (!file_exists($configFile)) {
    header('Location: install/install.php');
    exit;
}

require_once $configFile;

use PlantillaAW\View\View;

$controladorRaw = $_GET['c'] ?? 'torneo';
$accionRaw = $_GET['a'] ?? 'index';

$controladorSlug = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($controladorRaw));
$accion = preg_replace('/[^a-zA-Z0-9_]/', '', $accionRaw);

if ($controladorSlug === '') {
    $controladorSlug = 'torneo';
}
if ($accion === '') {
    $accion = 'index';
}

$claseControlador = 'PlantillaAW\\Controller\\' . ucfirst($controladorSlug) . 'Controller';

if (!class_exists($claseControlador)) {
    http_response_code(404);
    View::render('<section><h2>404 - Página no encontrada</h2><p>El controlador solicitado no existe.</p></section>', [
        'titulo' => 'No encontrado',
        'cabecera' => 'Club de Ajedrez'
    ]);
    exit;
}

$controlador = new $claseControlador();

if (!method_exists($controlador, $accion)) {
    http_response_code(404);
    View::render('<section><h2>404 - Acción no encontrada</h2><p>La acción solicitada no existe.</p></section>', [
        'titulo' => 'No encontrado',
        'cabecera' => 'Club de Ajedrez'
    ]);
    exit;
}

$controlador->$accion();