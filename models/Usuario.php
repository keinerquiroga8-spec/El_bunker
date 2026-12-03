<?php
/**
 * Modelo de usuarios.
 * Centraliza todas las consultas SQL y el acceso a datos de la tabla `usuarios`.
 */
class Usuario
{
    public static function obtenerSeguro(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare("
            SELECT id, apodo, nombre_completo, email, avatar_color, rol, bloqueado, puntos,
                   partidas_jugadas, partidas_ganadas, ultimo_bono, ultima_actividad, creado_en
            FROM usuarios
            WHERE id = ?
        ");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function marcarActividad(PDO $pdo, int $userId): void
    {
        $pdo->prepare("UPDATE usuarios SET ultima_actividad = NOW() WHERE id = ?")->execute([$userId]);
    }

    public static function buscarPorIdentificador(PDO $pdo, string $identificador): ?array
    {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE apodo = ? OR email = ? LIMIT 1");
        $stmt->execute([$identificador, strtolower($identificador)]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function buscarPorApodo(PDO $pdo, string $apodo): ?array
    {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE apodo = ? LIMIT 1");
        $stmt->execute([$apodo]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function buscarDuplicado(PDO $pdo, string $apodo, string $email): ?array
    {
        $stmt = $pdo->prepare("SELECT id, apodo, email FROM usuarios WHERE apodo = ? OR email = ? LIMIT 1");
        $stmt->execute([$apodo, $email]);
        $dup = $stmt->fetch();
        return $dup ?: null;
    }

    public static function crear(PDO $pdo, string $apodo, ?string $nombre, string $email, string $hash, string $avatarColor): int
    {
        $ins = $pdo->prepare("
            INSERT INTO usuarios (apodo, nombre_completo, email, password_hash, avatar_color, rol, puntos)
            VALUES (?, ?, ?, ?, ?, 'jugador', 10000)
        ");
        $ins->execute([$apodo, $nombre, $email, $hash, $avatarColor]);
        return (int)$pdo->lastInsertId();
    }

    public static function emailEnUso(PDO $pdo, string $email, int $excludeId): bool
    {
        $chk = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id <> ?");
        $chk->execute([$email, $excludeId]);
        return (bool)$chk->fetch();
    }

    public static function activarCuentaHeredada(PDO $pdo, int $id, string $hash, string $email, string $nombre): void
    {
        $upd = $pdo->prepare("
            UPDATE usuarios
            SET password_hash = ?, email = COALESCE(NULLIF(?, ''), email), nombre_completo = COALESCE(NULLIF(?, ''), nombre_completo)
            WHERE id = ? AND password_hash IS NULL
        ");
        $upd->execute([$hash, $email, $nombre, $id]);
    }

    public static function ranking(PDO $pdo, int $limit = 10): array
    {
        $limit = max(1, $limit);
        return $pdo->query("
            SELECT apodo, avatar_color, puntos, partidas_jugadas, partidas_ganadas
            FROM usuarios
            ORDER BY puntos DESC, partidas_ganadas DESC
            LIMIT $limit
        ")->fetchAll();
    }

    public static function listarAdmin(PDO $pdo): array
    {
        return $pdo->query("
            SELECT id, apodo, nombre_completo, email, avatar_color, rol, bloqueado, puntos,
                   partidas_jugadas, partidas_ganadas, ultima_actividad, creado_en,
                   TIMESTAMPDIFF(SECOND, COALESCE(ultima_actividad, creado_en), NOW()) AS segundos_inactivo
            FROM usuarios
            ORDER BY rol = 'admin' DESC, segundos_inactivo ASC, puntos DESC, id ASC
        ")->fetchAll();
    }

    public static function buscarBasico(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare("SELECT id, apodo, rol, bloqueado, puntos FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function ajustarPuntos(PDO $pdo, int $targetId, int $delta, ?int $fijar): array
    {
        $stmt = $pdo->prepare("SELECT id, apodo, puntos FROM usuarios WHERE id = ? FOR UPDATE");
        $stmt->execute([$targetId]);
        $target = $stmt->fetch();
        if (!$target) {
            throw new Exception('Jugador no encontrado');
        }

        $nuevoSaldo = $fijar !== null ? max(0, $fijar) : max(0, (int)$target['puntos'] + $delta);
        $pdo->prepare("UPDATE usuarios SET puntos = ? WHERE id = ?")->execute([$nuevoSaldo, $targetId]);

        return ['apodo' => $target['apodo'], 'nuevo_saldo' => $nuevoSaldo];
    }

    public static function eliminar(PDO $pdo, int $id): void
    {
        $pdo->prepare("DELETE FROM usuarios WHERE id = ?")->execute([$id]);
    }

    public static function toggleBloqueo(PDO $pdo, int $id): int
    {
        $stmt = $pdo->prepare("SELECT bloqueado FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        $target = $stmt->fetch();
        if (!$target) {
            throw new Exception('Jugador no encontrado');
        }

        $nuevoEstado = ((int)$target['bloqueado'] === 1) ? 0 : 1;
        $pdo->prepare("UPDATE usuarios SET bloqueado = ? WHERE id = ?")->execute([$nuevoEstado, $id]);
        return $nuevoEstado;
    }

    public static function limpiarInactivos(PDO $pdo, int $adminId, int $minutos, bool $soloSinSaldo): int
    {
        $sqlWhere = "rol = 'jugador' AND id <> ? AND TIMESTAMPDIFF(MINUTE, COALESCE(ultima_actividad, creado_en), NOW()) >= ?";
        if ($soloSinSaldo) {
            $sqlWhere .= " AND puntos <= 0";
        }

        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE $sqlWhere");
        $stmt->execute([$adminId, $minutos]);
        return $stmt->rowCount();
    }

    public static function obtenerSaldoYBono(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare("
            SELECT puntos, ultimo_bono,
                   TIMESTAMPDIFF(MINUTE, ultimo_bono, NOW()) AS mins_transcurridos
            FROM usuarios
            WHERE id = ?
            FOR UPDATE
        ");
        $stmt->execute([$id]);
        $u = $stmt->fetch();
        return $u ?: null;
    }

    public static function sumarPuntos(PDO $pdo, int $id, int $monto): void
    {
        $pdo->prepare("UPDATE usuarios SET puntos = puntos + ? WHERE id = ?")->execute([$monto, $id]);
    }

    public static function otorgarBono(PDO $pdo, int $id, int $monto): void
    {
        $pdo->prepare("UPDATE usuarios SET puntos = puntos + ?, ultimo_bono = NOW() WHERE id = ?")
            ->execute([$monto, $id]);
    }
}
