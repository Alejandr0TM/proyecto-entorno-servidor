<?php
declare(strict_types=1);

namespace PlantillaAW\Model;

use PlantillaAW\Database\Database;

class InscripcionModel extends Model
{
    public function __construct()
    {
        parent::__construct('inscripciones');
        $this->fillable = ['torneo_id', 'user_id', 'puntos'];
    }

    public function yaInscrito(int $torneoId, int $userId): bool
    {
        $filas = Database::select(
            'inscripciones',
            'id',
            ['torneo_id', 'user_id'],
            [$torneoId, $userId]
        );
        return !empty($filas);
    }

    public function inscribirUsuario(int $torneoId, int $userId): int
    {
        $con = Database::getCon();
        $sql = "INSERT INTO inscripciones (torneo_id, user_id, puntos)
                VALUES ($torneoId, $userId, 0.0)";
        Database::query($sql);
        return (int) $con->insert_id;
    }

    public function obtenerClasificacion(int $torneoId): array
    {
        $sql = "SELECT
                    i.id,
                    i.torneo_id,
                    i.user_id,
                    u.login,
                    u.name,
                    u.surname1,
                    (
                        COALESCE((
                            SELECT SUM(
                                CASE
                                    WHEN p.resultado = '1-0' AND p.jugador_blancas_id = i.user_id THEN 1.0
                                    WHEN p.resultado = '0-1' AND p.jugador_negras_id = i.user_id THEN 1.0
                                    WHEN p.resultado = '1/2-1/2' AND (p.jugador_blancas_id = i.user_id OR p.jugador_negras_id = i.user_id) THEN 0.5
                                    ELSE 0.0
                                END
                            )
                            FROM partidas p
                            WHERE p.torneo_id = i.torneo_id
                        ), 0.0)
                    ) AS puntos_calculados,
                    (
                        SELECT COUNT(*)
                        FROM partidas p
                        WHERE p.torneo_id = i.torneo_id
                          AND p.resultado != 'pendiente'
                          AND (p.jugador_blancas_id = i.user_id OR p.jugador_negras_id = i.user_id)
                    ) AS partidas_jugadas
                FROM inscripciones i
                INNER JOIN users u ON i.user_id = u.id
                WHERE i.torneo_id = $torneoId
                ORDER BY puntos_calculados DESC, partidas_jugadas ASC, u.login ASC";

        $result = Database::query($sql);
        $clasificacion = [];
        while ($row = $result->fetch_assoc()) {
            $clasificacion[] = $row;
        }
        return $clasificacion;
    }

    public function obtenerInscritosPorTorneo(int $torneoId): array
    {
        $sql = "SELECT i.id, i.torneo_id, i.user_id, u.login, u.name, u.surname1
                FROM inscripciones i
                INNER JOIN users u ON i.user_id = u.id
                WHERE i.torneo_id = $torneoId
                ORDER BY u.login ASC";
        $result = Database::query($sql);
        $jugadores = [];
        while ($row = $result->fetch_assoc()) {
            $jugadores[] = $row;
        }
        return $jugadores;
    }
}