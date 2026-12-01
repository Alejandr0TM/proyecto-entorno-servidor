<?php
declare(strict_types=1);

namespace PlantillaAW\Controller;

use PlantillaAW\Model\PartidaModel;
use PlantillaAW\Model\TorneoModel;
use PlantillaAW\Model\UsuarioModel;
use PlantillaAW\Seguridad\Seguridad;
use PlantillaAW\View\View;

class PartidaController extends Controller
{
    private PartidaModel $partidaModel;
    private TorneoModel $torneoModel;
    private UsuarioModel $usuarioModel;

    public function __construct()
    {
        $this->partidaModel = new PartidaModel();
        $this->torneoModel = new TorneoModel();
        $this->usuarioModel = new UsuarioModel();
    }

    public function index()
    {
        $partidas = $this->partidaModel->obtenerTodasConDetalle();
        $usuarioActual = Seguridad::estaAutenticado()
            ? $this->usuarioModel->buscarPorLogin(Seguridad::getLogin())
            : null;

        $filasHtml = '';
        foreach ($partidas as $partida) {
            $id = (int) $partida['id'];
            $torneo = htmlspecialchars((string) $partida['torneo_nombre'], ENT_QUOTES, 'UTF-8');
            $blancas = htmlspecialchars((string) $partida['blancas_login'], ENT_QUOTES, 'UTF-8');
            $negras = htmlspecialchars((string) $partida['negras_login'], ENT_QUOTES, 'UTF-8');
            $resultado = htmlspecialchars((string) $partida['resultado'], ENT_QUOTES, 'UTF-8');

            $acciones = '';
            if ($this->partidaModel->puedeGestionarPartida($partida, $usuarioActual)) {
                $acciones .= "<a href='" . RUTA_APP . "/index.php?c=partida&a=edit&id={$id}'>Editar</a> ";
                $acciones .= "<a href='" . RUTA_APP . "/index.php?c=partida&a=destroy&id={$id}' onclick=\"return confirm('¿Eliminar esta partida?');\">Borrar</a>";
            } else {
                $acciones = "<span>Solo lectura</span>";
            }

            $filasHtml .= "<tr>
                <td>{$id}</td>
                <td>{$torneo}</td>
                <td>{$blancas}</td>
                <td>{$negras}</td>
                <td><strong>{$resultado}</strong></td>
                <td>{$acciones}</td>
            </tr>";
        }

        if ($filasHtml === '') {
            $filasHtml = "<tr><td colspan='6'>No hay partidas registradas todavía.</td></tr>";
        }

        $html = <<<HTML
<section>
    <h2>Partidas y Resultados</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Torneo</th>
                <th>Blancas</th>
                <th>Negras</th>
                <th>Resultado</th>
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
            'titulo' => 'Partidas - ChessHub',
            'cabecera' => 'ChessHub · Registro de Partidas'
        ]);
    }

    public function create()
    {
        Seguridad::segura(RUTA_APP . '/index.php?c=auth&a=login', 'registrado', 'admin');

        $torneos = $this->torneoModel->obtenerTodos();
        $usuarios = $this->usuarioModel->obtenerTodos();
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $torneoId = (int) ($_POST['torneo_id'] ?? 0);
            $blancasId = (int) ($_POST['jugador_blancas_id'] ?? 0);
            $negrasId = (int) ($_POST['jugador_negras_id'] ?? 0);
            $resultado = trim((string) ($_POST['resultado'] ?? 'pendiente'));
            $pgn = trim((string) ($_POST['pgn'] ?? ''));

            if ($torneoId <= 0 || $blancasId <= 0 || $negrasId <= 0) {
                $error = 'Debes seleccionar el torneo y ambos jugadores.';
            } elseif (!$this->torneoModel->getById($torneoId) || !$this->usuarioModel->getById($blancasId) || !$this->usuarioModel->getById($negrasId)) {
                $error = 'El torneo o alguno de los jugadores seleccionados no existe.';
            } elseif ($blancasId === $negrasId) {
                $error = 'El jugador de blancas y el de negras deben ser distintos.';
            } elseif (!in_array($resultado, ['pendiente', '1-0', '0-1', '1/2-1/2'], true)) {
                $error = 'Resultado no válido.';
            } else {
                $usuarioActual = $this->usuarioModel->buscarPorLogin(Seguridad::getLogin());
                $this->partidaModel->crearPartida([
                    'torneo_id' => $torneoId,
                    'jugador_blancas_id' => $blancasId,
                    'jugador_negras_id' => $negrasId,
                    'resultado' => $resultado,
                    'pgn' => $pgn,
                    'registrado_por' => $usuarioActual['id'] ?? null
                ]);
                $this->redirect(RUTA_APP . '/index.php?c=partida&a=index');
            }
        }

        $html = $this->renderFormularioPartida(
            RUTA_APP . '/index.php?c=partida&a=create',
            $torneos,
            $usuarios,
            ['torneo_id' => 0, 'jugador_blancas_id' => 0, 'jugador_negras_id' => 0, 'resultado' => 'pendiente', 'pgn' => ''],
            'Registrar partida',
            $error
        );

        View::render($html, [
            'titulo' => 'Registrar Partida - ChessHub',
            'cabecera' => 'ChessHub · Nueva Partida'
        ]);
    }

    public function edit($id = null)
    {
        Seguridad::segura(RUTA_APP . '/index.php?c=auth&a=login', 'registrado', 'admin');

        $partidaId = $id !== null ? (int) $id : (isset($_GET['id']) ? (int) $_GET['id'] : 0);
        $partida = $partidaId > 0 ? $this->partidaModel->getById($partidaId) : null;
        $usuarioActual = $this->usuarioModel->buscarPorLogin(Seguridad::getLogin());

        if (!$partida || !$this->partidaModel->puedeGestionarPartida($partida, $usuarioActual)) {
            $this->redirect(RUTA_APP . '/index.php?c=partida&a=index');
        }

        $torneos = $this->torneoModel->obtenerTodos();
        $usuarios = $this->usuarioModel->obtenerTodos();
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $blancasId = (int) ($_POST['jugador_blancas_id'] ?? 0);
            $negrasId = (int) ($_POST['jugador_negras_id'] ?? 0);
            $resultado = trim((string) ($_POST['resultado'] ?? 'pendiente'));
            $pgn = trim((string) ($_POST['pgn'] ?? ''));

            if ($blancasId <= 0 || $negrasId <= 0) {
                $error = 'Debes seleccionar ambos jugadores.';
            } elseif (!$this->usuarioModel->getById($blancasId) || !$this->usuarioModel->getById($negrasId)) {
                $error = 'Alguno de los jugadores seleccionados no existe.';
            } elseif ($blancasId === $negrasId) {
                $error = 'El jugador de blancas y el de negras deben ser distintos.';
            } elseif (!in_array($resultado, ['pendiente', '1-0', '0-1', '1/2-1/2'], true)) {
                $error = 'Resultado no válido.';
            } else {
                $this->partidaModel->actualizarPartida($partidaId, [
                    'jugador_blancas_id' => $blancasId,
                    'jugador_negras_id' => $negrasId,
                    'resultado' => $resultado,
                    'pgn' => $pgn
                ]);
                $this->redirect(RUTA_APP . '/index.php?c=partida&a=index');
            }
        }

        $html = $this->renderFormularioPartida(
            RUTA_APP . "/index.php?c=partida&a=edit&id={$partidaId}",
            $torneos,
            $usuarios,
            $partida,
            'Editar partida',
            $error,
            true
        );

        View::render($html, [
            'titulo' => 'Editar Partida - ChessHub',
            'cabecera' => 'ChessHub · Editar Partida'
        ]);
    }

    public function destroy($id = null)
    {
        Seguridad::segura(RUTA_APP . '/index.php?c=auth&a=login', 'registrado', 'admin');

        $partidaId = $id !== null ? (int) $id : (isset($_GET['id']) ? (int) $_GET['id'] : 0);
        $partida = $partidaId > 0 ? $this->partidaModel->getById($partidaId) : null;
        $usuarioActual = $this->usuarioModel->buscarPorLogin(Seguridad::getLogin());

        if ($partida && $this->partidaModel->puedeGestionarPartida($partida, $usuarioActual)) {
            $this->partidaModel->deleteById($partidaId);
        }

        $this->redirect(RUTA_APP . '/index.php?c=partida&a=index');
    }

    private function renderFormularioPartida(
        string $action,
        array $torneos,
        array $usuarios,
        array $datos,
        string $tituloForm,
        string $error,
        bool $bloquearTorneo = false
    ): string {
        $errorHtml = $error !== '' ? '<div class="error">' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</div>' : '';
        $actionEsc = htmlspecialchars($action, ENT_QUOTES, 'UTF-8');
        $torneoSel = (int) ($datos['torneo_id'] ?? 0);
        $blancasSel = (int) ($datos['jugador_blancas_id'] ?? 0);
        $negrasSel = (int) ($datos['jugador_negras_id'] ?? 0);
        $resultadoSel = (string) ($datos['resultado'] ?? 'pendiente');
        $pgnEsc = htmlspecialchars((string) ($datos['pgn'] ?? ''), ENT_QUOTES, 'UTF-8');

        $optionsTorneo = '';
        foreach ($torneos as $t) {
            $tid = (int) $t['id'];
            $tNombre = htmlspecialchars((string) $t['nombre'], ENT_QUOTES, 'UTF-8');
            $sel = ($tid === $torneoSel) ? 'selected' : '';
            $optionsTorneo .= "<option value=\"{$tid}\" {$sel}>{$tNombre}</option>";
        }

        $optionsBlancas = '';
        $optionsNegras = '';
        foreach ($usuarios as $u) {
            $uid = (int) $u['id'];
            $uLabel = htmlspecialchars((string) $u['login'] . ' (' . $u['name'] . ' ' . $u['surname1'] . ')', ENT_QUOTES, 'UTF-8');
            $selB = ($uid === $blancasSel) ? 'selected' : '';
            $selN = ($uid === $negrasSel) ? 'selected' : '';
            $optionsBlancas .= "<option value=\"{$uid}\" {$selB}>{$uLabel}</option>";
            $optionsNegras .= "<option value=\"{$uid}\" {$selN}>{$uLabel}</option>";
        }

        $resultados = [
            'pendiente' => 'Pendiente',
            '1-0' => '1 - 0 (Ganan Blancas)',
            '0-1' => '0 - 1 (Ganan Negras)',
            '1/2-1/2' => '1/2 - 1/2 (Tablas)'
        ];
        $optionsResultado = '';
        foreach ($resultados as $val => $label) {
            $sel = ($val === $resultadoSel) ? 'selected' : '';
            $optionsResultado .= "<option value=\"{$val}\" {$sel}>{$label}</option>";
        }

        $disabledAttr = $bloquearTorneo ? 'disabled' : '';

        return <<<HTML
<section>
    <h2>{$tituloForm}</h2>
    {$errorHtml}
    <form method="post" action="{$actionEsc}">
        <label for="torneo_id">Torneo</label>
        <select name="torneo_id" id="torneo_id" {$disabledAttr} required>
            <option value="">-- Selecciona un torneo --</option>
            {$optionsTorneo}
        </select>

        <label for="jugador_blancas_id">Jugador con Blancas</label>
        <select name="jugador_blancas_id" id="jugador_blancas_id" required>
            <option value="">-- Selecciona jugador --</option>
            {$optionsBlancas}
        </select>

        <label for="jugador_negras_id">Jugador con Negras</label>
        <select name="jugador_negras_id" id="jugador_negras_id" required>
            <option value="">-- Selecciona jugador --</option>
            {$optionsNegras}
        </select>

        <label for="resultado">Resultado</label>
        <select name="resultado" id="resultado">
            {$optionsResultado}
        </select>

        <label for="pgn">Notación PGN (opcional)</label>
        <textarea name="pgn" id="pgn" rows="5" placeholder="1. e4 e5 2. Nf3 Nc6...">{$pgnEsc}</textarea>

        <button type="submit">Guardar partida</button>
    </form>
</section>
HTML;
    }
}