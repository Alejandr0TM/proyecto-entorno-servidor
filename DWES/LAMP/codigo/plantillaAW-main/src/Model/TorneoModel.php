<?php
declare(strict_types=1);

namespace PlantillaAW\Model;

use PlantillaAW\Database\Database;

class TorneoModel extends Model
{
    public function __construct()
    {
        parent::__construct('torneos');
        $this->fillable = ['nombre', 'descripcion', 'fecha_inicio', 'estado', 'creado_por'];
    }

    public function obtenerTodos(): array
    {
        $sql = "SELECT t.*, u.login AS creador_login
                FROM torneos t
                LEFT JOIN users u ON t.creado_por = u.id
                ORDER BY t.fecha_inicio DESC, t.id DESC";
        $result = Database::query($sql);$filas = [];
        while ($row =$result->fetch_assoc()) {
            $filas[] =$row;
        }
        return $filas;
    }

    public function crearTorneo(array $datos): int
    {
        $con = Database::getCon();$nombre = $con->real_escape_string(trim((string) ($datos['nombre'] ?? '')));
        $descripcion =$con->real_escape_string(trim((string) ($datos['descripcion'] ?? '')));$fechaInicio = $con->real_escape_string((string) ($datos['fecha_inicio'] ?? ''));
        $estado =$con->real_escape_string((string) ($datos['estado'] ?? 'abierto'));$creadoPor = isset($datos['creado_por']) ? (int)$datos['creado_por'] : 'NULL';

        $creadoPorSql = ($creadoPor === 'NULL') ? 'NULL' : (string)$creadoPor;

        $sql = "INSERT INTO torneos (nombre, descripcion, fecha_inicio, estado, creado_por)
                VALUES ('$nombre', '$descripcion', '$fechaInicio', '$estado',$creadoPorSql)";
        Database::query($sql);
        return (int) $con->insert_id;
    }

    public function actualizarTorneo(int $id, array$datos): bool
    {
        $con = Database::getCon();
        $nombre =$con->real_escape_string(trim((string) ($datos['nombre'] ?? '')));$descripcion = $con->real_escape_string(trim((string) ($datos['descripcion'] ?? '')));
        $fechaInicio =$con->real_escape_string((string) ($datos['fecha_inicio'] ?? ''));$estado = $con->real_escape_string((string) ($datos['estado'] ?? 'abierto'));

        $sql = "UPDATE torneos
                SET nombre = '$nombre',
                    descripcion = '$descripcion',
                    fecha_inicio = '$fechaInicio',
                    estado = '$estado'
                WHERE id = $id";
        return (bool) Database::query($sql);
    }
}