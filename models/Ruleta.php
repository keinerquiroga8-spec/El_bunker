<?php
/**
 * Modelo de la ruleta.
 * Concentra las consultas y operaciones de partidas y apuestas de ruleta.
 */
class Ruleta
{
    public static function obtenerOCrearPartidaAbierta(PDO $pdo, ?int $creadorId = null): array
    {
        $stmt = $pdo->query("SELECT * FROM ruleta_partidas WHERE estado = 'abierta' ORDER BY id DESC LIMIT 1");
        $partida = $stmt->fetch();
        if ($partida) {
            return $partida;
        }

        $codigo = 'RND-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $ins = $pdo->prepare("INSERT INTO ruleta_partidas (codigo, max_jugadores, estado, creador_id) VALUES (?, ?, 'abierta', ?)");
        $ins->execute([$codigo, MAX_JUGADORES_RULETA, $creadorId]);
        $nuevoId = (int)$pdo->lastInsertId();

        $stmtNew = $pdo->prepare("SELECT * FROM ruleta_partidas WHERE id = ?");
        $stmtNew->execute([$nuevoId]);
        return $stmtNew->fetch();
    }

    public static function construirResumenPartida(PDO $pdo, array $partida, ?int $miUsuarioId): array
    {
        $partidaId = (int)$partida['id'];

        $stmtApuestas = $pdo->prepare("
            SELECT a.usuario_id, u.apodo, u.avatar_color, a.color, SUM(a.monto) AS total_color
            FROM ruleta_apuestas a
            INNER JOIN usuarios u ON u.id = a.usuario_id
            WHERE a.partida_id = ?
            GROUP BY a.usuario_id, u.apodo, u.avatar_color, a.color
            ORDER BY MIN(a.id) ASC
        ");
        $stmtApuestas->execute([$partidaId]);
        $filas = $stmtApuestas->fetchAll();

        $jugadoresMap = [];
        $totalesColor = ['rojo' => 0, 'negro' => 0, 'verde' => 0];
        $misApuestas = ['rojo' => 0, 'negro' => 0, 'verde' => 0];

        foreach ($filas as $f) {
            $uid = (int)$f['usuario_id'];
            $color = $f['color'];
            $monto = (int)$f['total_color'];

            $totalesColor[$color] += $monto;
            if ($miUsuarioId && $uid === $miUsuarioId) {
                $misApuestas[$color] += $monto;
            }

            if (!isset($jugadoresMap[$uid])) {
                $jugadoresMap[$uid] = [
                    'usuario_id'     => $uid,
                    'apodo'          => $f['apodo'],
                    'avatar_color'   => $f['avatar_color'],
                    'total_apostado' => 0,
                    'colores'        => ['rojo' => 0, 'negro' => 0, 'verde' => 0],
                ];
            }
            $jugadoresMap[$uid]['colores'][$color] += $monto;
            $jugadoresMap[$uid]['total_apostado'] += $monto;
        }

        $jugadores = array_values($jugadoresMap);
        $jugadoresCount = count($jugadores);
        $maxJugadores = (int)$partida['max_jugadores'];
        $estoyEnMesa = $miUsuarioId !== null && isset($jugadoresMap[$miUsuarioId]);

        return [
            'id'              => $partidaId,
            'codigo'          => $partida['codigo'],
            'estado'          => $partida['estado'],
            'max_jugadores'   => $maxJugadores,
            'jugadores_count' => $jugadoresCount,
            'cupos_restantes' => max(0, $maxJugadores - $jugadoresCount),
            'mesa_llena'      => $jugadoresCount >= $maxJugadores,
            'estoy_en_mesa'   => $estoyEnMesa,
            'pozo_total'      => (int)$partida['pozo_total'],
            'totales_color'   => $totalesColor,
            'mis_apuestas'    => $misApuestas,
            'jugadores'       => $jugadores,
            'creada_en'       => $partida['creada_en'],
        ];
    }

    public static function ultimaFinalizada(PDO $pdo): ?array
    {
        $stmtUlt = $pdo->query("
            SELECT id, codigo, numero_ganador, indice_casilla, color_ganador, pozo_total, total_pagado, finalizada_en,
                   TIMESTAMPDIFF(SECOND, finalizada_en, NOW()) AS segundos_desde_fin
            FROM ruleta_partidas
            WHERE estado = 'finalizada'
            ORDER BY id DESC
            LIMIT 1
        ");
        $ultimaFinalizada = $stmtUlt->fetch() ?: null;
        if (!$ultimaFinalizada) {
            return null;
        }

        $ultimaFinalizada['id'] = (int)$ultimaFinalizada['id'];
        $ultimaFinalizada['numero_ganador'] = (int)$ultimaFinalizada['numero_ganador'];
        $ultimaFinalizada['indice_casilla'] = (int)$ultimaFinalizada['indice_casilla'];
        $ultimaFinalizada['pozo_total'] = (int)$ultimaFinalizada['pozo_total'];
        $ultimaFinalizada['total_pagado'] = (int)$ultimaFinalizada['total_pagado'];
        $ultimaFinalizada['segundos_desde_fin'] = (int)$ultimaFinalizada['segundos_desde_fin'];

        $stmtGan = $pdo->prepare("
            SELECT u.apodo, u.avatar_color, SUM(a.premio) AS premio_total
            FROM ruleta_apuestas a
            INNER JOIN usuarios u ON u.id = a.usuario_id
            WHERE a.partida_id = ? AND a.gano = 1
            GROUP BY a.usuario_id, u.apodo, u.avatar_color
            ORDER BY premio_total DESC
        ");
        $stmtGan->execute([$ultimaFinalizada['id']]);
        $ultimaFinalizada['ganadores'] = $stmtGan->fetchAll();

        return $ultimaFinalizada;
    }

    public static function historial(PDO $pdo, int $limit = 18): array
    {
        $limit = max(1, $limit);
        return $pdo->query("
            SELECT p.id, p.codigo, p.numero_ganador, p.color_ganador, p.pozo_total, p.total_pagado, p.finalizada_en,
                   (SELECT COUNT(DISTINCT ra.usuario_id) FROM ruleta_apuestas ra WHERE ra.partida_id = p.id) AS jugadores_count
            FROM ruleta_partidas p
            WHERE p.estado = 'finalizada'
            ORDER BY p.id DESC
            LIMIT $limit
        ")->fetchAll();
    }

    public static function estadisticasColores(PDO $pdo, int $limit = 100): array
    {
        $limit = max(1, $limit);
        $statsColores = ['rojo' => 0, 'negro' => 0, 'verde' => 0];
        $rowsStats = $pdo->query("
            SELECT color_ganador, COUNT(*) AS cnt
            FROM (SELECT color_ganador FROM ruleta_partidas WHERE estado = 'finalizada' ORDER BY id DESC LIMIT $limit) t
            GROUP BY color_ganador
        ")->fetchAll();

        foreach ($rowsStats as $rs) {
            if (isset($statsColores[$rs['color_ganador']])) {
                $statsColores[$rs['color_ganador']] = (int)$rs['cnt'];
            }
        }

        return $statsColores;
    }

    public static function misUltimasApuestas(PDO $pdo, int $usuarioId, int $limit = 8): array
    {
        $limit = max(1, $limit);
        $stmtMis = $pdo->prepare("
            SELECT p.codigo, p.color_ganador, p.numero_ganador, a.color AS color_apostado,
                   SUM(a.monto) AS apostado, SUM(a.premio) AS ganado, p.finalizada_en
            FROM ruleta_apuestas a
            INNER JOIN ruleta_partidas p ON p.id = a.partida_id
            WHERE a.usuario_id = ? AND p.estado = 'finalizada'
            GROUP BY p.id, a.color
            ORDER BY p.id DESC
            LIMIT $limit
        ");
        $stmtMis->execute([$usuarioId]);
        return $stmtMis->fetchAll();
    }

    public static function apostar(PDO $pdo, array $yo, string $color, int $monto): void
    {
        // Asegurar que exista una partida abierta y bloquearla para consistencia
        $partida = self::obtenerOCrearPartidaAbierta($pdo, (int)$yo['id']);
        $stmtLock = $pdo->prepare("SELECT * FROM ruleta_partidas WHERE id = ? FOR UPDATE");
        $stmtLock->execute([$partida['id']]);
        $partida = $stmtLock->fetch();

        if (!$partida || $partida['estado'] !== 'abierta') {
            throw new Exception('La partida acaba de cerrar, intenta de nuevo en la nueva ronda.');
        }

        // Verificar saldo real con bloqueo de fila
        $stmtU = $pdo->prepare("SELECT puntos FROM usuarios WHERE id = ? FOR UPDATE");
        $stmtU->execute([$yo['id']]);
        $userRow = $stmtU->fetch();
        if (!$userRow || (int)$userRow['puntos'] < $monto) {
            throw new Exception('No tienes suficientes puntos para esa apuesta.');
        }

        // Contar jugadores distintos en la partida actual
        $stmtJug = $pdo->prepare("SELECT DISTINCT usuario_id FROM ruleta_apuestas WHERE partida_id = ?");
        $stmtJug->execute([$partida['id']]);
        $jugadoresActuales = array_map('intval', $stmtJug->fetchAll(PDO::FETCH_COLUMN));

        $yaEstaEnMesa = in_array((int)$yo['id'], $jugadoresActuales, true);
        if (!$yaEstaEnMesa && count($jugadoresActuales) >= (int)$partida['max_jugadores']) {
            throw new Exception('¡Mesa llena! Ya hay 10 jugadores en esta partida. Espera a que gire la ruleta.');
        }

        // Descontar saldo e insertar apuesta
        $pdo->prepare("UPDATE usuarios SET puntos = puntos - ? WHERE id = ?")
            ->execute([$monto, $yo['id']]);

        $pdo->prepare("INSERT INTO ruleta_apuestas (partida_id, usuario_id, color, monto) VALUES (?, ?, ?, ?)")
            ->execute([$partida['id'], $yo['id'], $color, $monto]);

        $pdo->prepare("UPDATE ruleta_partidas SET pozo_total = pozo_total + ? WHERE id = ?")
            ->execute([$monto, $partida['id']]);
    }

    public static function girar(PDO $pdo, array $yo, int $partidaId, bool $esAdmin): array
    {
        if ($partidaId > 0) {
            $stmtP = $pdo->prepare("SELECT * FROM ruleta_partidas WHERE id = ? FOR UPDATE");
            $stmtP->execute([$partidaId]);
        } else {
            $stmtP = $pdo->query("SELECT * FROM ruleta_partidas WHERE estado = 'abierta' ORDER BY id DESC LIMIT 1 FOR UPDATE");
        }
        $partida = $stmtP->fetch();

        if (!$partida || $partida['estado'] !== 'abierta') {
            throw new Exception('Esta partida ya fue girada. Actualiza la mesa.');
        }

        // Verificar que haya apuestas y que quien gira sea participante en la mesa
        $stmtAp = $pdo->prepare("SELECT * FROM ruleta_apuestas WHERE partida_id = ?");
        $stmtAp->execute([$partida['id']]);
        $apuestas = $stmtAp->fetchAll();

        if (count($apuestas) === 0) {
            throw new Exception('Debe haber al menos una apuesta antes de girar la ruleta.');
        }

        $participantes = [];
        foreach ($apuestas as $ap) {
            $participantes[(int)$ap['usuario_id']] = true;
        }
        if (!isset($participantes[(int)$yo['id']]) && !$esAdmin) {
            throw new Exception('Solo un jugador que haya apostado en esta partida (o el Administrador) puede girar la ruleta.');
        }

        // Selección criptográficamente aleatoria de casilla (0..14)
        $indiceGanador = random_int(0, count(RULETA_CASILLAS) - 1);
        $casilla = RULETA_CASILLAS[$indiceGanador];
        $numeroGanador = $casilla['numero'];
        $colorGanador = $casilla['color'];
        $multiplicador = RULETA_MULTIPLICADORES[$colorGanador];

        $totalPagado = 0;
        $ganadoresIds = [];

        foreach ($apuestas as $ap) {
            if ($ap['color'] === $colorGanador) {
                $premio = (int)$ap['monto'] * $multiplicador;
                $totalPagado += $premio;
                $uid = (int)$ap['usuario_id'];
                $ganadoresIds[$uid] = true;

                $pdo->prepare("UPDATE ruleta_apuestas SET premio = ?, gano = 1 WHERE id = ?")
                    ->execute([$premio, $ap['id']]);
                $pdo->prepare("UPDATE usuarios SET puntos = puntos + ? WHERE id = ?")
                    ->execute([$premio, $uid]);
            }
        }

        // Actualizar estadísticas de partidas jugadas y ganadas
        foreach (array_keys($participantes) as $uid) {
            $ganoRonda = isset($ganadoresIds[$uid]) ? 1 : 0;
            $pdo->prepare("UPDATE usuarios SET partidas_jugadas = partidas_jugadas + 1, partidas_ganadas = partidas_ganadas + ? WHERE id = ?")
                ->execute([$ganoRonda, $uid]);
        }

        $pdo->prepare("
            UPDATE ruleta_partidas
            SET estado = 'finalizada',
                numero_ganador = ?,
                indice_casilla = ?,
                color_ganador = ?,
                total_pagado = ?,
                finalizada_en = NOW()
            WHERE id = ?
        ")->execute([$numeroGanador, $indiceGanador, $colorGanador, $totalPagado, $partida['id']]);

        // Crear de inmediato la siguiente mesa vacía de 10 cupos
        $nuevoCodigo = 'RND-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $pdo->prepare("INSERT INTO ruleta_partidas (codigo, max_jugadores, estado, creador_id) VALUES (?, ?, 'abierta', ?)")
            ->execute([$nuevoCodigo, MAX_JUGADORES_RULETA, $yo['id']]);

        return [
            'partida_id'     => (int)$partida['id'],
            'codigo'         => $partida['codigo'],
            'indice_casilla' => $indiceGanador,
            'numero_ganador' => $numeroGanador,
            'color_ganador'  => $colorGanador,
            'total_pagado'   => $totalPagado,
        ];
    }

    public static function contarFinalizadas(PDO $pdo): int
    {
        return (int)$pdo->query("SELECT COUNT(*) FROM ruleta_partidas WHERE estado = 'finalizada'")->fetchColumn();
    }

    public static function cancelarRonda(PDO $pdo): void
    {
        $stmtP = $pdo->query("SELECT * FROM ruleta_partidas WHERE estado = 'abierta' ORDER BY id DESC LIMIT 1 FOR UPDATE");
        $partida = $stmtP->fetch();
        if (!$partida) {
            throw new Exception('No hay una partida abierta para cancelar.');
        }

        $stmtAp = $pdo->prepare("SELECT usuario_id, SUM(monto) AS total FROM ruleta_apuestas WHERE partida_id = ? GROUP BY usuario_id");
        $stmtAp->execute([$partida['id']]);
        $reembolsos = $stmtAp->fetchAll();

        foreach ($reembolsos as $r) {
            $pdo->prepare("UPDATE usuarios SET puntos = puntos + ? WHERE id = ?")
                ->execute([(int)$r['total'], (int)$r['usuario_id']]);
        }

        $pdo->prepare("DELETE FROM ruleta_apuestas WHERE partida_id = ?")->execute([$partida['id']]);
        $pdo->prepare("UPDATE ruleta_partidas SET pozo_total = 0 WHERE id = ?")->execute([$partida['id']]);
    }
}
