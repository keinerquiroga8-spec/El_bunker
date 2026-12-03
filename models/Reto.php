<?php
/**
 * Modelo de retos 1v1.
 * Centraliza las consultas SQL de `retos` y `apuestas`.
 */
class Reto
{
    public static function listar(PDO $pdo): array
    {
        return $pdo->query("
            SELECT r.*,
                COALESCE(SUM(CASE WHEN a.eleccion = 'si' THEN a.monto ELSE 0 END), 0) AS total_si,
                COALESCE(SUM(CASE WHEN a.eleccion = 'no' THEN a.monto ELSE 0 END), 0) AS total_no
            FROM retos r
            LEFT JOIN apuestas a ON r.id = a.reto_id
            GROUP BY r.id
            ORDER BY r.estado ASC, r.id DESC
        ")->fetchAll();
    }

    public static function crear(PDO $pdo, string $creador, string $titulo): void
    {
        $stmt = $pdo->prepare("INSERT INTO retos (creador, titulo) VALUES (?, ?)");
        $stmt->execute([$creador, mb_substr($titulo, 0, 180)]);
    }

    public static function apostar(PDO $pdo, array $yo, int $retoId, string $eleccion, int $monto): void
    {
        $stmt = $pdo->prepare("SELECT puntos FROM usuarios WHERE id = ? FOR UPDATE");
        $stmt->execute([$yo['id']]);
        $user = $stmt->fetch();

        $stmtR = $pdo->prepare("SELECT estado FROM retos WHERE id = ? FOR UPDATE");
        $stmtR->execute([$retoId]);
        $reto = $stmtR->fetch();

        if (!$user || (int)$user['puntos'] < $monto) {
            throw new Exception('No tienes suficientes puntos para esa apuesta');
        }
        if (!$reto || $reto['estado'] !== 'abierto') {
            throw new Exception('Este reto ya está cerrado');
        }

        $pdo->prepare("UPDATE usuarios SET puntos = puntos - ? WHERE id = ?")->execute([$monto, $yo['id']]);
        $pdo->prepare("INSERT INTO apuestas (reto_id, usuario_id, eleccion, monto) VALUES (?, ?, ?, ?)")
            ->execute([$retoId, $yo['id'], $eleccion, $monto]);
    }

    public static function resolver(PDO $pdo, array $yo, int $retoId, string $ganador, bool $esAdmin): void
    {
        $stmt = $pdo->prepare("SELECT * FROM retos WHERE id = ? FOR UPDATE");
        $stmt->execute([$retoId]);
        $reto = $stmt->fetch();

        if (!$reto || $reto['estado'] === 'cerrado') {
            throw new Exception('Este reto ya fue cerrado');
        }
        if (strcasecmp($reto['creador'], $yo['apodo']) !== 0 && !$esAdmin) {
            throw new Exception('Solo el creador del reto o el Administrador puede definir quién ganó');
        }

        $stmtA = $pdo->prepare("SELECT usuario_id, monto FROM apuestas WHERE reto_id = ? AND eleccion = ?");
        $stmtA->execute([$retoId, $ganador]);
        $ganadores = $stmtA->fetchAll();

        foreach ($ganadores as $g) {
            $pagoTotal = (int)$g['monto'] * 2;
            $pdo->prepare("UPDATE usuarios SET puntos = puntos + ? WHERE id = ?")
                ->execute([$pagoTotal, $g['usuario_id']]);
        }

        $pdo->prepare("UPDATE retos SET estado = 'cerrado', ganador = ? WHERE id = ?")
            ->execute([$ganador, $retoId]);
    }

    public static function listarAdmin(PDO $pdo, int $limit = 20): array
    {
        $limit = max(1, $limit);
        return $pdo->query("
            SELECT id, creador, titulo, estado, ganador, creado_en
            FROM retos
            ORDER BY estado ASC, id DESC
            LIMIT $limit
        ")->fetchAll();
    }

    public static function eliminar(PDO $pdo, int $retoId): void
    {
        $stmt = $pdo->prepare("SELECT id, estado FROM retos WHERE id = ? FOR UPDATE");
        $stmt->execute([$retoId]);
        $reto = $stmt->fetch();
        if (!$reto) {
            throw new Exception('Reto no encontrado');
        }

        if ($reto['estado'] === 'abierto') {
            $stmtAp = $pdo->prepare("SELECT usuario_id, SUM(monto) AS total FROM apuestas WHERE reto_id = ? GROUP BY usuario_id");
            $stmtAp->execute([$retoId]);
            foreach ($stmtAp->fetchAll() as $r) {
                $pdo->prepare("UPDATE usuarios SET puntos = puntos + ? WHERE id = ?")
                    ->execute([(int)$r['total'], (int)$r['usuario_id']]);
            }
        }

        $pdo->prepare("DELETE FROM retos WHERE id = ?")->execute([$retoId]);
    }
}
