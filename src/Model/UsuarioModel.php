<?php
declare(strict_types=1);

namespace PlantillaAW\Model;

use PlantillaAW\Database\Database;
use PlantillaAW\Seguridad\Seguridad;

class UsuarioModel extends Model
{
    public function __construct()
    {
        parent::__construct('users');
        $this->fillable = ['login', 'name', 'surname1', 'surname2', 'email', 'password', 'rol', 'enabled'];
    }

    public function buscarPorLogin(string $login): ?array
    {
        $con = Database::getCon();$loginEsc = $con->real_escape_string(trim($login));
        $filas = Database::select('users', '*', ['login'], [$loginEsc]);
        return $filas[0] ?? null;
    }

    public function existeLoginOEmail(string $login, string$email): bool
    {
        $con = Database::getCon();
        $loginEsc =$con->real_escape_string(trim($login));$emailEsc = $con->real_escape_string(trim($email));

        $sql = "SELECT id FROM users WHERE login = '$loginEsc' OR email = '$emailEsc' LIMIT 1";
        $result = Database::query($sql);
        return $result->num_rows > 0;
    }

    public function registrarJugador(array $datos): int
    {
        $con = Database::getCon();$login = $con->real_escape_string(trim((string) ($datos['login'] ?? '')));
        $name =$con->real_escape_string(trim((string) ($datos['name'] ?? '')));$surname1 = $con->real_escape_string(trim((string) ($datos['surname1'] ?? '')));
        $surname2Raw = trim((string) ($datos['surname2'] ?? ''));
        $surname2Sql =$surname2Raw === '' ? 'NULL' : "'" . $con->real_escape_string($surname2Raw) . "'";
        $email =$con->real_escape_string(trim((string) ($datos['email'] ?? '')));$passwordHash = $con->real_escape_string(Seguridad::codificaPassword((string) ($datos['password'] ?? '')));

        $sql = "INSERT INTO users (`login`, `name`, `surname1`, `surname2`, `email`, `password`, `rol`, `enabled`)
                VALUES ('$login', '$name', '$surname1',$surname2Sql, '$email', '$passwordHash', 'registrado', 1)";
        Database::query($sql);
        return (int) $con->insert_id;
    }

    public function obtenerTodos(): array
    {
        $sql = "SELECT id, login, name, surname1, surname2, email, rol, enabled, created_at
                FROM users
                ORDER BY id ASC";
        $result = Database::query($sql);$usuarios = [];
        while ($row =$result->fetch_assoc()) {
            $usuarios[] =$row;
        }
        return $usuarios;
    }
}