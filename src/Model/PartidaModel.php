<?php
declare(strict_types=1);

namespace PlantillaAW\Model;

use PlantillaAW\Database\Database;

class PartidaModel extends Model
{
    public function __construct()
    {
        parent::__construct('partidas');
        $this->fillable = [
            'torneo_id',
            'jugador_blancas_id',
            'jugador_negras_id',
            'resultado',
            'pgn',
            'registrado_por'
        ];
    }

    public function obtenerTodasConDetalle(?int $torneoId = null): array
    {
        $where = '';
        if ($torneoId !== null) {
            $where = " WHERE p.torneo_id = $torneoId";
        }

        $sql = "SELECT
                    p.*,
                    t.nombre AS torneo_nombre,
                    b.login AS blancas_login,
                    n.login AS negras_login,
                    r.login AS registrado_por_login
                FROM partidas p
                INNER JOIN torneos t ON p.torneo_id = t.id
                INNER JOIN users b ON p.jugador_blancas_id = b.id
                INNER JOIN users n ON p.jugador_negras_id = n.id
                LEFT JOIN users r ON p.registrado_por = r.id
                $where
                ORDER BY p.fecha_partida DESC, p.id DESC";

        $result = Database::query($sql);
        $partidas = [];
        while ($row = $result->fetch_assoc()) {
            $partidas[] = $row;
        }
        return $partidas;
    }

    public function crearPartida(array $datos): int
    {
        $con = Database::getCon();
        $torneoId = (int) ($datos['torneo_id'] ?? 0);
        $blancasId = (int) ($datos['jugador_blancas_id'] ?? 0);
        $negrasId = (int) ($datos['jugador_negras_id'] ?? 0);
        $resultado = $con->real_escape_string((string) ($datos['resultado'] ?? 'pendiente'));
        $pgn = $con->real_escape_string(trim((string) ($datos['pgn'] ?? '')));
        $registradoPor = isset($datos['registrado_por']) ? (int) $datos['registrado_por'] : 0;

        $registradoPorSql = $registradoPor > 0 ? (string) $registradoPor : 'NULL';
        $pgnSql = ($pgn === '') ? 'NULL' : "'$pgn'";

        $sql = "INSERT INTO partidas
                    (torneo_id, jugador_blancas_id, jugador_negras_id, resultado, pgn, registrado_por)
                VALUES
                    ($torneoId, $blancasId, $negrasId, '$resultado', $pgnSql, $registradoPorSql)";
        Database::query($sql);
        return (int) $con->insert_id;
    }

    public function actualizarPartida(int $id, array $datos): bool
    {
        $con = Database::getCon();
        $blancasId = (int) ($datos['jugador_blancas_id'] ?? 0);
        $negrasId = (int) ($datos['jugador_negras_id'] ?? 0);
        $resultado = $con->real_escape_string((string) ($datos['resultado'] ?? 'pendiente'));
        $pgn = $con->real_escape_string(trim((string) ($datos['pgn'] ?? '')));
        $pgnSql = ($pgn === '') ? 'NULL' : "'$pgn'";

        $sql = "UPDATE partidas
                SET jugador_blancas_id = $blancasId,
                    jugador_negras_id = $negrasId,
                    resultado = '$resultado',
                    pgn = $pgnSql
                WHERE id = $id";
        return (bool) Database::query($sql);
    }

    public function puedeGestionarPartida(array $partida, ?array $usuarioActual): bool
    {
        if (!$usuarioActual) {
            return false;
        }
        if (($usuarioActual['rol'] ?? '') === 'admin') {
            return true;
        }
        $userId = (int) ($usuarioActual['id'] ?? 0);
        return $userId > 0 && (
            (int) ($partida['registrado_por'] ?? 0) === $userId ||
            (int) ($partida['jugador_blancas_id'] ?? 0) === $userId ||
            (int) ($partida['jugador_negras_id'] ?? 0) === $userId
        );
    }
}