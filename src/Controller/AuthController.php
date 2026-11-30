<?php
declare(strict_types=1);

namespace PlantillaAW\Controller;

use PlantillaAW\Model\UsuarioModel;
use PlantillaAW\Seguridad\Seguridad;
use PlantillaAW\View\View;

class AuthController extends Controller
{
    private UsuarioModel $usuarioModel;

    public function __construct()
    {
        $this->usuarioModel = new UsuarioModel();
    }

    public function login(): void
    {
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $login = trim((string) ($_POST['login'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');

            if ($login === '' || $password === '') {
                $error = 'Debes introducir usuario y contraseña.';
            } else {
                $usuario = $this->usuarioModel->buscarPorLogin($login);
                if (!$usuario || (int) ($usuario['enabled'] ?? 0) !== 1) {
                    $error = 'Credenciales incorrectas o cuenta deshabilitada.';
                } elseif (!Seguridad::autentica($login, $password)) {
                    $error = 'Usuario o contraseña no válidos.';
                } else {
                    $this->redirect(RUTA_APP . '/index.php?c=torneo&a=index');
                }
            }
        }

        $html = $this->renderLoginHtml($error);
        View::render($html, [
            'titulo' => 'Iniciar sesión - ChessHub',
            'cabecera' => 'Club de Ajedrez · Acceso'
        ]);
    }

    public function registro(): void
    {
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $login = trim((string) ($_POST['login'] ?? ''));
            $name = trim((string) ($_POST['name'] ?? ''));
            $surname1 = trim((string) ($_POST['surname1'] ?? ''));
            $surname2 = trim((string) ($_POST['surname2'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');

            if ($login === '' || $name === '' || $surname1 === '' || $email === '' || $password === '') {
                $error = 'Completa todos los campos obligatorios.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'El correo electrónico no tiene un formato válido.';
            } elseif (strlen($password) < 6) {
                $error = 'La contraseña debe tener al menos 6 caracteres.';
            } elseif ($this->usuarioModel->existeLoginOEmail($login, $email)) {
                $error = 'Ya existe un usuario con ese login o correo electrónico.';
            } else {
                $this->usuarioModel->registrarJugador([
                    'login' => $login,
                    'name' => $name,
                    'surname1' => $surname1,
                    'surname2' => $surname2,
                    'email' => $email,
                    'password' => $password
                ]);

                Seguridad::autentica($login, $password);
                $this->redirect(RUTA_APP . '/index.php?c=torneo&a=index');
            }
        }

        $html = $this->renderRegistroHtml($error);
        View::render($html, [
            'titulo' => 'Registro de jugador - ChessHub',
            'cabecera' => 'Club de Ajedrez · Nuevo Jugador'
        ]);
    }

    public function logout(): void
    {
        Seguridad::cierraSesion(RUTA_APP . '/index.php?c=auth&a=login');
    }

    private function renderLoginHtml(string $error): string
    {
        $errorHtml = $error !== '' ? '<div class="error">' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</div>' : '';
        $actionUrl = htmlspecialchars(RUTA_APP . '/index.php?c=auth&a=login', ENT_QUOTES, 'UTF-8');
        $registroUrl = htmlspecialchars(RUTA_APP . '/index.php?c=auth&a=registro', ENT_QUOTES, 'UTF-8');

        return <<<HTML
<section>
    <h2>Iniciar sesión</h2>
    {$errorHtml}
    <form method="post" action="{$actionUrl}">
        <label for="login">Usuario (login)</label>
        <input type="text" name="login" id="login" required>

        <label for="password">Contraseña</label>
        <input type="password" name="password" id="password" required>

        <button type="submit">Entrar</button>
    </form>
    <p>¿No tienes cuenta? <a href="{$registroUrl}">Regístrate aquí</a></p>
</section>
HTML;
    }

    private function renderRegistroHtml(string $error): string
    {
        $errorHtml = $error !== '' ? '<div class="error">' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</div>' : '';
        $actionUrl = htmlspecialchars(RUTA_APP . '/index.php?c=auth&a=registro', ENT_QUOTES, 'UTF-8');
        $loginUrl = htmlspecialchars(RUTA_APP . '/index.php?c=auth&a=login', ENT_QUOTES, 'UTF-8');

        return <<<HTML
<section>
    <h2>Registro de jugador</h2>
    {$errorHtml}
    <form method="post" action="{$actionUrl}">
        <label for="login">Usuario (login)</label>
        <input type="text" name="login" id="login" required>

        <label for="name">Nombre</label>
        <input type="text" name="name" id="name" required>

        <label for="surname1">Primer apellido</label>
        <input type="text" name="surname1" id="surname1" required>

        <label for="surname2">Segundo apellido (opcional)</label>
        <input type="text" name="surname2" id="surname2">

        <label for="email">Correo electrónico</label>
        <input type="email" name="email" id="email" required>

        <label for="password">Contraseña (mín. 6 caracteres)</label>
        <input type="password" name="password" id="password" minlength="6" required>

        <button type="submit">Crear cuenta</button>
    </form>
    <p>¿Ya tienes cuenta? <a href="{$loginUrl}">Inicia sesión</a></p>
</section>
HTML;
    }
}

