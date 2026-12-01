<?php
declare(strict_types=1);

namespace PlantillaAW\Controller;

use Dompdf\Dompdf;
use PlantillaAW\Model\InscripcionModel;
use PlantillaAW\Model\PartidaModel;
use PlantillaAW\Model\TorneoModel;
use PlantillaAW\Model\UsuarioModel;
use PlantillaAW\Seguridad\Seguridad;
use PlantillaAW\View\View;

class TorneoController extends Controller
{
    private TorneoModel $torneoModel;
    private InscripcionModel $inscripcionModel;
    private PartidaModel $partidaModel;
    private UsuarioModel $usuarioModel;

    public function __construct()
    {
        $this->torneoModel = new TorneoModel();
        $this->inscripcionModel = new InscripcionModel();
        $this->partidaModel = new PartidaModel();
        $this->usuarioModel = new UsuarioModel();
    }

    public function index()
    {
        $torneos = $this->torneoModel->obtenerTodos();
        $estaAutenticado = Seguridad::estaAutenticado();
        $esAdmin = $estaAutenticado && Seguridad::getRol() === 'admin';
        $usuarioActual = $estaAutenticado ? $this->usuarioModel->buscarPorLogin(Seguridad::getLogin()) : null;
        $userId = (int) ($usuarioActual['id'] ?? 0);

        $filasHtml = '';
        foreach ($torneos as $torneo) {
            $id = (int) $torneo['id'];
            $nombre = htmlspecialchars((string) $torneo['nombre'], ENT_QUOTES, 'UTF-8');
            $fecha = htmlspecialchars((string) $torneo['fecha_inicio'], ENT_QUOTES, 'UTF-8');
            $estado = htmlspecialchars((string) $torneo['estado'], ENT_QUOTES, 'UTF-8');

            $acciones = "<a href='" . RUTA_APP . "/index.php?c=torneo&a=show&id={$id}'>Ver / Clasificación</a> ";
            $acciones .= "<a href='" . RUTA_APP . "/index.php?c=torneo&a=exportarPdf&id={$id}'>PDF</a> ";

            if ($estaAutenticado && $torneo['estado'] === 'abierto' && !$this->inscripcionModel->yaInscrito($id, $userId)) {
                $acciones .= "<a href='" . RUTA_APP . "/index.php?c=torneo&a=inscribirse&id={$id}'>Inscribirse</a> ";
            } elseif ($estaAutenticado && $this->inscripcionModel->yaInscrito($id, $userId)) {
                $acciones .= "<span>Inscrito</span> ";
            }

            if ($esAdmin) {
                $acciones .= "<a href='" . RUTA_APP . "/index.php?c=torneo&a=edit&id={$id}'>Editar</a> ";
                $acciones .= "<a href='" . RUTA_APP . "/index.php?c=torneo&a=destroy&id={$id}' onclick=\"return confirm('¿Eliminar este torneo?');\">Borrar</a>";
            }

            $filasHtml .= "<tr>
                <td>{$id}</td>
                <td>{$nombre}</td>
                <td>{$fecha}</td>
                <td>{$estado}</td>
                <td>{$acciones}</td>
            </tr>";
        }

        if ($filasHtml === '') {
            $filasHtml = "<tr><td colspan='5'>No hay torneos registrados todavía.</td></tr>";
        }

        $html = <<<HTML
<section>
    <h2>Torneos de Ajedrez</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Fecha inicio</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            {$filasHtml}
        </tbody>
    </table>
</section>
HTML;

        View::render($html, [
            'titulo' => 'Torneos - ChessHub',
            'cabecera' => 'ChessHub · Torneos de Ajedrez'
        ]);
    }

    public function show($id = null)
    {
        $torneoId = $id !== null ? (int) $id : (isset($_GET['id']) ? (int) $_GET['id'] : 0);
        if ($torneoId <= 0) {
            $this->redirect(RUTA_APP . '/index.php?c=torneo&a=index');
        }

        $torneo = $this->torneoModel->getById($torneoId);
        if (!$torneo) {
            $this->redirect(RUTA_APP . '/index.php?c=torneo&a=index');
        }

        $clasificacion = $this->inscripcionModel->obtenerClasificacion($torneoId);
        $partidas = $this->partidaModel->obtenerTodasConDetalle($torneoId);

        $filasClasificacion = '';
        $pos = 1;
        foreach ($clasificacion as $fila) {
            $jugador = htmlspecialchars((string) $fila['login'] . ' (' . $fila['name'] . ' ' . $fila['surname1'] . ')', ENT_QUOTES, 'UTF-8');
            $jugadas = (int) $fila['partidas_jugadas'];
            $puntos = htmlspecialchars((string) $fila['puntos_calculados'], ENT_QUOTES, 'UTF-8');
            $filasClasificacion .= "<tr>
                <td>{$pos}</td>
                <td>{$jugador}</td>
                <td>{$jugadas}</td>
                <td><strong>{$puntos}</strong></td>
            </tr>";
            $pos++;
        }

        if ($filasClasificacion === '') {
            $filasClasificacion = "<tr><td colspan='4'>Aún no hay jugadores inscritos en este torneo.</td></tr>";
        }

        $filasPartidas = '';
        foreach ($partidas as $partida) {
            $blancas = htmlspecialchars((string) $partida['blancas_login'], ENT_QUOTES, 'UTF-8');
            $negras = htmlspecialchars((string) $partida['negras_login'], ENT_QUOTES, 'UTF-8');
            $resultado = htmlspecialchars((string) $partida['resultado'], ENT_QUOTES, 'UTF-8');
            $filasPartidas .= "<tr>
                <td>{$blancas}</td>
                <td>{$negras}</td>
                <td>{$resultado}</td>
            </tr>";
        }

        if ($filasPartidas === '') {
            $filasPartidas = "<tr><td colspan='3'>No hay partidas registradas en este torneo.</td></tr>";
        }

        $nombreTorneo = htmlspecialchars((string) $torneo['nombre'], ENT_QUOTES, 'UTF-8');
        $descripcion = nl2br(htmlspecialchars((string) ($torneo['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $fecha = htmlspecialchars((string) $torneo['fecha_inicio'], ENT_QUOTES, 'UTF-8');
        $estado = htmlspecialchars((string) $torneo['estado'], ENT_QUOTES, 'UTF-8');
        $pdfUrl = htmlspecialchars(RUTA_APP . "/index.php?c=torneo&a=exportarPdf&id={$torneoId}", ENT_QUOTES, 'UTF-8');

        $html = <<<HTML
<section>
    <h2>{$nombreTorneo}</h2>
    <p><strong>Fecha de inicio:</strong> {$fecha} | <strong>Estado:</strong> {$estado}</p>
    <p>{$descripcion}</p>
    <p><a href="{$pdfUrl}">Descargar clasificación en PDF</a></p>

    <h3>Clasificación</h3>
    <table>
        <thead>
            <tr>
                <th>Pos.</th>
                <th>Jugador</th>
                <th>Partidas</th>
                <th>Puntos</th>
            </tr>
        </thead>
        <tbody>
            {$filasClasificacion}
        </tbody>
    </table>

    <h3>Partidas del torneo</h3>
    <table>
        <thead>
            <tr>
                <th>Blancas</th>
                <th>Negras</th>
                <th>Resultado</th>
            </tr>
        </thead>
        <tbody>
            {$filasPartidas}
        </tbody>
    </table>
</section>
HTML;

        View::render($html, [
            'titulo' => $nombreTorneo . ' - ChessHub',
            'cabecera' => 'ChessHub · Detalle de Torneo'
        ]);
    }

    public function create()
    {
        Seguridad::segura(RUTA_APP . '/index.php?c=auth&a=login', 'admin');

        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombre = trim((string) ($_POST['nombre'] ?? ''));
            $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
            $fechaInicio = trim((string) ($_POST['fecha_inicio'] ?? ''));
            $estado = trim((string) ($_POST['estado'] ?? 'abierto'));

            if ($nombre === '' || $fechaInicio === '') {
                $error = 'El nombre y la fecha de inicio son obligatorios.';
            } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio)) {
                $error = 'La fecha de inicio debe tener formato AAAA-MM-DD.';
            } elseif (!in_array($estado, ['abierto', 'en_curso', 'finalizado'], true)) {
                $error = 'Estado no válido.';
            } else {
                $usuario = $this->usuarioModel->buscarPorLogin(Seguridad::getLogin());
                $this->torneoModel->crearTorneo([
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'fecha_inicio' => $fechaInicio,
                    'estado' => $estado,
                    'creado_por' => $usuario['id'] ?? null
                ]);
                $this->redirect(RUTA_APP . '/index.php?c=torneo&a=index');
            }
        }

        $html = $this->renderFormularioTorneo(
            RUTA_APP . '/index.php?c=torneo&a=create',
            ['nombre' => '', 'descripcion' => '', 'fecha_inicio' => date('Y-m-d'), 'estado' => 'abierto'],
            'Crear nuevo torneo',
            $error
        );

        View::render($html, [
            'titulo' => 'Crear Torneo - ChessHub',
            'cabecera' => 'ChessHub · Administración de Torneos'
        ]);
    }

    public function edit($id = null)
    {
        Seguridad::segura(RUTA_APP . '/index.php?c=auth&a=login', 'admin');

        $torneoId = $id !== null ? (int) $id : (isset($_GET['id']) ? (int) $_GET['id'] : 0);
        $torneo = $torneoId > 0 ? $this->torneoModel->getById($torneoId) : null;
        if (!$torneo) {
            $this->redirect(RUTA_APP . '/index.php?c=torneo&a=index');
        }

        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombre = trim((string) ($_POST['nombre'] ?? ''));
            $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
            $fechaInicio = trim((string) ($_POST['fecha_inicio'] ?? ''));
            $estado = trim((string) ($_POST['estado'] ?? 'abierto'));

            if ($nombre === '' || $fechaInicio === '') {
                $error = 'El nombre y la fecha de inicio son obligatorios.';
            } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio)) {
                $error = 'La fecha de inicio debe tener formato AAAA-MM-DD.';
            } elseif (!in_array($estado, ['abierto', 'en_curso', 'finalizado'], true)) {
                $error = 'Estado no válido.';
            } else {
                $this->torneoModel->actualizarTorneo($torneoId, [
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'fecha_inicio' => $fechaInicio,
                    'estado' => $estado
                ]);
                $this->redirect(RUTA_APP . '/index.php?c=torneo&a=index');
            }
        }

        $html = $this->renderFormularioTorneo(
            RUTA_APP . "/index.php?c=torneo&a=edit&id={$torneoId}",
            $torneo,
            'Editar torneo',
            $error
        );

        View::render($html, [
            'titulo' => 'Editar Torneo - ChessHub',
            'cabecera' => 'ChessHub · Administración de Torneos'
        ]);
    }

    public function destroy($id = null)
    {
        Seguridad::segura(RUTA_APP . '/index.php?c=auth&a=login', 'admin');

        $torneoId = $id !== null ? (int) $id : (isset($_GET['id']) ? (int) $_GET['id'] : 0);
        if ($torneoId > 0) {
            $this->torneoModel->deleteById($torneoId);
        }
        $this->redirect(RUTA_APP . '/index.php?c=torneo&a=index');
    }

    public function inscribirse()
    {
        Seguridad::segura(RUTA_APP . '/index.php?c=auth&a=login', 'registrado', 'admin');

        $torneoId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $torneo = $torneoId > 0 ? $this->torneoModel->getById($torneoId) : null;
        $usuario = $this->usuarioModel->buscarPorLogin(Seguridad::getLogin());
        $userId = (int) ($usuario['id'] ?? 0);

        if ($torneo && $userId > 0 && $torneo['estado'] === 'abierto' && !$this->inscripcionModel->yaInscrito($torneoId, $userId)) {
            $this->inscripcionModel->inscribirUsuario($torneoId, $userId);
        }

        $this->redirect(RUTA_APP . "/index.php?c=torneo&a=show&id={$torneoId}");
    }

    public function exportarPdf()
    {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $torneo = $id > 0 ? $this->torneoModel->getById($id) : null;
        if (!$torneo || !class_exists(Dompdf::class)) {
            $this->redirect(RUTA_APP . '/index.php?c=torneo&a=index');
        }

        $clasificacion = $this->inscripcionModel->obtenerClasificacion($id);
        $filas = '';
        $pos = 1;
        foreach ($clasificacion as $fila) {
            $jugador = htmlspecialchars((string) $fila['login'] . ' (' . $fila['name'] . ' ' . $fila['surname1'] . ')', ENT_QUOTES, 'UTF-8');
            $jugadas = (int) $fila['partidas_jugadas'];
            $puntos = htmlspecialchars((string) $fila['puntos_calculados'], ENT_QUOTES, 'UTF-8');
            $filas .= "<tr><td>{$pos}</td><td>{$jugador}</td><td>{$jugadas}</td><td>{$puntos}</td></tr>";
            $pos++;
        }

        $nombreTorneo = htmlspecialchars((string) $torneo['nombre'], ENT_QUOTES, 'UTF-8');
        $fecha = htmlspecialchars((string) $torneo['fecha_inicio'], ENT_QUOTES, 'UTF-8');

        $htmlPdf = "<h1>Acta y Clasificación: {$nombreTorneo}</h1>
        <p>Fecha de inicio: {$fecha}</p>
        <table border='1' cellpadding='6' cellspacing='0' width='100%'>
            <thead><tr><th>Pos.</th><th>Jugador</th><th>Partidas</th><th>Puntos</th></tr></thead>
            <tbody>{$filas}</tbody>
        </table>";

        $dompdf = new Dompdf();
        $dompdf->loadHtml($htmlPdf);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream("clasificacion_torneo_{$id}.pdf", ['Attachment' => true]);
        exit;
    }

    private function renderFormularioTorneo(string $action, array $datos, string $tituloForm, string $error): string
    {
        $errorHtml = $error !== '' ? '<div class="error">' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</div>' : '';
        $actionEsc = htmlspecialchars($action, ENT_QUOTES, 'UTF-8');
        $nombreEsc = htmlspecialchars((string) ($datos['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
        $descEsc = htmlspecialchars((string) ($datos['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8');
        $fechaEsc = htmlspecialchars((string) ($datos['fecha_inicio'] ?? ''), ENT_QUOTES, 'UTF-8');
        $estadoActual = (string) ($datos['estado'] ?? 'abierto');

        $estados = ['abierto' => 'Abierto', 'en_curso' => 'En curso', 'finalizado' => 'Finalizado'];
        $optionsEstado = '';
        foreach ($estados as $clave => $etiqueta) {
            $selected = ($estadoActual === $clave) ? 'selected' : '';
            $optionsEstado .= "<option value=\"{$clave}\" {$selected}>{$etiqueta}</option>";
        }

        return <<<HTML
<section>
    <h2>{$tituloForm}</h2>
    {$errorHtml}
    <form method="post" action="{$actionEsc}">
        <label for="nombre">Nombre del torneo</label>
        <input type="text" name="nombre" id="nombre" value="{$nombreEsc}" required>

        <label for="descripcion">Descripción</label>
        <textarea name="descripcion" id="descripcion" rows="4">{$descEsc}</textarea>

        <label for="fecha_inicio">Fecha de inicio</label>
        <input type="date" name="fecha_inicio" id="fecha_inicio" value="{$fechaEsc}" required>

        <label for="estado">Estado</label>
        <select name="estado" id="estado">
            {$optionsEstado}
        </select>

        <button type="submit">Guardar</button>
    </form>
</section>
HTML;
    }
}