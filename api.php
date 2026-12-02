<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require 'config.php';

const MAX_JUGADORES_RULETA = 10;
const BONO_RESCATE_MONTO = 2500;
const BONO_RESCATE_MIN_SALDO = 500;
const BONO_COOLDOWN_MINUTOS = 10;

// Orden oficial de las 15 casillas en la ruleta (sentido horario desde índice 0)
const RULETA_CASILLAS = [
    ['numero' => 0,  'color' => 'verde'],
    ['numero' => 11, 'color' => 'rojo'],
    ['numero' => 5,  'color' => 'negro'],
    ['numero' => 10, 'color' => 'rojo'],
    ['numero' => 6,  'color' => 'negro'],
    ['numero' => 9,  'color' => 'rojo'],
    ['numero' => 7,  'color' => 'negro'],
    ['numero' => 8,  'color' => 'rojo'],
    ['numero' => 1,  'color' => 'negro'],
    ['numero' => 14, 'color' => 'rojo'],
    ['numero' => 2,  'color' => 'negro'],
    ['numero' => 13, 'color' => 'rojo'],
    ['numero' => 3,  'color' => 'negro'],
    ['numero' => 12, 'color' => 'rojo'],
    ['numero' => 4,  'color' => 'negro'],
];

const RULETA_MULTIPLICADORES = [
    'rojo'  => 2,
    'negro' => 2,
    'verde' => 14,
];

function responder(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function responderError(string $mensaje, int $code = 400): void {
    responder(['error' => $mensaje], $code);
}

function obtenerUsuarioSeguro(PDO $pdo, int $id): ?array {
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

function marcarActividad(PDO $pdo, int $userId): void {
    $pdo->prepare("UPDATE usuarios SET ultima_actividad = NOW() WHERE id = ?")->execute([$userId]);
}

function esAdminVerificado(?array $user): bool {
    return $user !== null
        && ($user['rol'] ?? 'jugador') === 'admin'
        && !empty($_SESSION['is_admin_verified']);
}

function exigirSesion(PDO $pdo): array {
    $userId = (int)($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        responderError('Debes iniciar sesión para continuar', 401);
    }
    $user = obtenerUsuarioSeguro($pdo, $userId);
    if (!$user || ($user['rol'] === 'admin' && empty($_SESSION['is_admin_verified']))) {
        unset($_SESSION['user_id'], $_SESSION['is_admin_verified']);
        responderError('Sesión inválida, vuelve a iniciar sesión', 401);
    }
    if ((int)($user['bloqueado'] ?? 0) === 1) {
        unset($_SESSION['user_id'], $_SESSION['is_admin_verified']);
        responderError('Tu cuenta fue suspendida por el Administrador.', 403);
    }
    marcarActividad($pdo, $userId);
    return $user;
}

function exigirAdmin(PDO $pdo): array {
    $user = exigirSesion($pdo);
    if (!esAdminVerificado($user)) {
        responderError('Acceso denegado: solo el administrador autorizado puede realizar esta acción.', 403);
    }
    return $user;
}

function obtenerOCrearPartidaAbierta(PDO $pdo, ?int $creadorId = null): array {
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

function construirResumenPartida(PDO $pdo, array $partida, ?int $miUsuarioId): array {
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

$accion = $_GET['accion'] ?? '';
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = [];
}

// 1. REGISTRO DE NUEVA CUENTA
if ($accion === 'registro') {
    $apodo = trim($input['apodo'] ?? '');
    $nombre = trim($input['nombre_completo'] ?? '');
    $email = strtolower(trim($input['email'] ?? ''));
    $password = (string)($input['password'] ?? '');
    $avatarColor = trim($input['avatar_color'] ?? '#e11d48');

    if (!preg_match('/^[a-zA-Z0-9_.-]{3,25}$/', $apodo)) {
        responderError('El apodo debe tener entre 3 y 25 caracteres (letras, números, _ . -)');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        responderError('Ingresa un correo electrónico válido');
    }
    if (strlen($password) < 4) {
        responderError('La contraseña debe tener al menos 4 caracteres');
    }
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $avatarColor)) {
        $avatarColor = '#e11d48';
    }

    $stmtDup = $pdo->prepare("SELECT id, apodo, email FROM usuarios WHERE apodo = ? OR email = ? LIMIT 1");
    $stmtDup->execute([$apodo, $email]);
    if ($dup = $stmtDup->fetch()) {
        if (strcasecmp($dup['apodo'], $apodo) === 0) {
            responderError('Ese apodo ya está en uso. Elige otro o inicia sesión.');
        }
        responderError('Ese correo electrónico ya está registrado.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $ins = $pdo->prepare("
        INSERT INTO usuarios (apodo, nombre_completo, email, password_hash, avatar_color, rol, puntos)
        VALUES (?, ?, ?, ?, ?, 'jugador', 10000)
    ");
    $ins->execute([$apodo, $nombre !== '' ? mb_substr($nombre, 0, 80) : null, $email, $hash, $avatarColor]);

    $nuevoId = (int)$pdo->lastInsertId();
    $_SESSION['user_id'] = $nuevoId;
    unset($_SESSION['is_admin_verified']);

    responder(['ok' => true, 'usuario' => obtenerUsuarioSeguro($pdo, $nuevoId)]);
}

// 2. INICIAR SESIÓN
if ($accion === 'login') {
    $identificador = trim($input['identificador'] ?? '');
    $password = (string)($input['password'] ?? '');
    $adminKey = (string)($input['admin_key'] ?? '');

    if ($identificador === '') {
        responderError('Escribe tu apodo o correo electrónico');
    }

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE apodo = ? OR email = ? LIMIT 1");
    $stmt->execute([$identificador, strtolower($identificador)]);
    $user = $stmt->fetch();

    if (!$user) {
        responderError('No existe ninguna cuenta con ese apodo o correo');
    }

    // Soporte para cuentas heredadas sin contraseña previa
    if ($user['password_hash'] === null) {
        responder([
            'needs_password_setup' => true,
            'is_admin' => ($user['rol'] === 'admin'),
            'apodo' => $user['apodo'],
            'mensaje' => $user['rol'] === 'admin'
                ? 'Cuenta de Administrador sin contraseña aún. Configura tu contraseña e ingresa la Clave Maestra de Admin (en config.php).'
                : 'Tu cuenta fue creada antes del sistema de contraseñas. Configura tu contraseña y correo para proteger tus puntos.'
        ]);
    }

    if ($password === '' || !password_verify($password, $user['password_hash'])) {
        responderError('Contraseña incorrecta', 401);
    }
    if ((int)($user['bloqueado'] ?? 0) === 1) {
        responderError('Tu cuenta fue suspendida por el Administrador.', 403);
    }

    if ($user['rol'] === 'admin') {
        if ($adminKey === '') {
            responder([
                'needs_admin_key' => true,
                'apodo' => $user['apodo'],
                'mensaje' => 'Esta cuenta tiene privilegios de Administrador. Ingresa la Clave Maestra de Admin.'
            ]);
        }
        if (!hash_equals(ADMIN_MASTER_KEY, $adminKey)) {
            responderError('Clave Maestra de Administrador incorrecta', 403);
        }
        $_SESSION['is_admin_verified'] = true;
    } else {
        unset($_SESSION['is_admin_verified']);
    }

    $_SESSION['user_id'] = (int)$user['id'];
    marcarActividad($pdo, (int)$user['id']);
    responder(['ok' => true, 'usuario' => obtenerUsuarioSeguro($pdo, (int)$user['id'])]);
}

// 3. ACTIVAR CUENTA HEREDADA (asignar contraseña y email a usuarios antiguos sin hash)
if ($accion === 'activar_cuenta') {
    $apodo = trim($input['apodo'] ?? '');
    $email = strtolower(trim($input['email'] ?? ''));
    $nombre = trim($input['nombre_completo'] ?? '');
    $password = (string)($input['password'] ?? '');
    $adminKey = (string)($input['admin_key'] ?? '');

    if ($apodo === '' || strlen($password) < 4) {
        responderError('Apodo requerido y contraseña de al menos 4 caracteres');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        responderError('El correo electrónico no es válido');
    }

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE apodo = ? LIMIT 1");
    $stmt->execute([$apodo]);
    $user = $stmt->fetch();

    if (!$user || $user['password_hash'] !== null) {
        responderError('Esta cuenta no requiere activación o no existe');
    }

    if ($user['rol'] === 'admin') {
        if ($adminKey === '' || !hash_equals(ADMIN_MASTER_KEY, $adminKey)) {
            responderError('Se requiere la Clave Maestra de Administrador válida para activar esta cuenta.', 403);
        }
    }

    if ($email !== '') {
        $chk = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id <> ?");
        $chk->execute([$email, $user['id']]);
        if ($chk->fetch()) {
            responderError('Ese correo ya pertenece a otra cuenta');
        }
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $upd = $pdo->prepare("
        UPDATE usuarios
        SET password_hash = ?, email = COALESCE(NULLIF(?, ''), email), nombre_completo = COALESCE(NULLIF(?, ''), nombre_completo)
        WHERE id = ? AND password_hash IS NULL
    ");
    $upd->execute([$hash, $email, $nombre, $user['id']]);

    $_SESSION['user_id'] = (int)$user['id'];
    if ($user['rol'] === 'admin') {
        $_SESSION['is_admin_verified'] = true;
    } else {
        unset($_SESSION['is_admin_verified']);
    }
    responder(['ok' => true, 'usuario' => obtenerUsuarioSeguro($pdo, (int)$user['id'])]);
}

// 4. CERRAR SESIÓN
if ($accion === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    responder(['ok' => true]);
}

// 5. ESTADO COMPLETO (Sesión + Ruleta + Historial + Ranking + Retos)
if ($accion === 'estado') {
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $yo = $userId > 0 ? obtenerUsuarioSeguro($pdo, $userId) : null;
    if ($yo && ((int)($yo['bloqueado'] ?? 0) === 1 || ($yo['rol'] === 'admin' && empty($_SESSION['is_admin_verified'])))) {
        $yo = null;
        unset($_SESSION['user_id'], $_SESSION['is_admin_verified']);
    }
    if ($yo) {
        marcarActividad($pdo, (int)$yo['id']);
    }
    if ($userId > 0 && !$yo) {
        unset($_SESSION['user_id'], $_SESSION['is_admin_verified']);
    }

    $partidaAbierta = obtenerOCrearPartidaAbierta($pdo, $yo['id'] ?? null);
    $ruletaActual = construirResumenPartida($pdo, $partidaAbierta, $yo['id'] ?? null);

    // Última partida finalizada (para sincronizar animación de giro entre los 10 jugadores)
    $stmtUlt = $pdo->query("
        SELECT id, codigo, numero_ganador, indice_casilla, color_ganador, pozo_total, total_pagado, finalizada_en,
               TIMESTAMPDIFF(SECOND, finalizada_en, NOW()) AS segundos_desde_fin
        FROM ruleta_partidas
        WHERE estado = 'finalizada'
        ORDER BY id DESC
        LIMIT 1
    ");
    $ultimaFinalizada = $stmtUlt->fetch() ?: null;
    if ($ultimaFinalizada) {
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
    }

    // Historial de las últimas 18 tiradas
    $historialRuleta = $pdo->query("
        SELECT p.id, p.codigo, p.numero_ganador, p.color_ganador, p.pozo_total, p.total_pagado, p.finalizada_en,
               (SELECT COUNT(DISTINCT ra.usuario_id) FROM ruleta_apuestas ra WHERE ra.partida_id = p.id) AS jugadores_count
        FROM ruleta_partidas p
        WHERE p.estado = 'finalizada'
        ORDER BY p.id DESC
        LIMIT 18
    ")->fetchAll();

    // Estadísticas globales de colores (últimas 100 rondas)
    $statsColores = ['rojo' => 0, 'negro' => 0, 'verde' => 0];
    $rowsStats = $pdo->query("
        SELECT color_ganador, COUNT(*) AS cnt
        FROM (SELECT color_ganador FROM ruleta_partidas WHERE estado = 'finalizada' ORDER BY id DESC LIMIT 100) t
        GROUP BY color_ganador
    ")->fetchAll();
    foreach ($rowsStats as $rs) {
        if (isset($statsColores[$rs['color_ganador']])) {
            $statsColores[$rs['color_ganador']] = (int)$rs['cnt'];
        }
    }

    // Mis últimas apuestas en ruleta
    $misUltimas = [];
    if ($yo) {
        $stmtMis = $pdo->prepare("
            SELECT p.codigo, p.color_ganador, p.numero_ganador, a.color AS color_apostado,
                   SUM(a.monto) AS apostado, SUM(a.premio) AS ganado, p.finalizada_en
            FROM ruleta_apuestas a
            INNER JOIN ruleta_partidas p ON p.id = a.partida_id
            WHERE a.usuario_id = ? AND p.estado = 'finalizada'
            GROUP BY p.id, a.color
            ORDER BY p.id DESC
            LIMIT 8
        ");
        $stmtMis->execute([$yo['id']]);
        $misUltimas = $stmtMis->fetchAll();
    }

    // Ranking Top 10
    $ranking = $pdo->query("
        SELECT apodo, avatar_color, puntos, partidas_jugadas, partidas_ganadas
        FROM usuarios
        ORDER BY puntos DESC, partidas_ganadas DESC
        LIMIT 10
    ")->fetchAll();

    // Retos 1v1 existentes
    $retos = $pdo->query("
        SELECT r.*,
            COALESCE(SUM(CASE WHEN a.eleccion = 'si' THEN a.monto ELSE 0 END), 0) AS total_si,
            COALESCE(SUM(CASE WHEN a.eleccion = 'no' THEN a.monto ELSE 0 END), 0) AS total_no
        FROM retos r
        LEFT JOIN apuestas a ON r.id = a.reto_id
        GROUP BY r.id
        ORDER BY r.estado ASC, r.id DESC
    ")->fetchAll();

    responder([
        'yo'                => $yo,
        'ruleta'            => $ruletaActual,
        'ultima_finalizada' => $ultimaFinalizada,
        'historial_ruleta'  => $historialRuleta,
        'stats_colores'     => $statsColores,
        'mis_ultimas'       => $misUltimas,
        'ranking'           => $ranking,
        'retos'             => $retos,
        'casillas'          => RULETA_CASILLAS,
    ]);
}

// 6. APOSTAR EN LA RULETA (Máximo 10 jugadores distintos por partida)
if ($accion === 'apostar_ruleta') {
    $yo = exigirSesion($pdo);
    $color = $input['color'] ?? '';
    $monto = (int)($input['monto'] ?? 0);

    if (!isset(RULETA_MULTIPLICADORES[$color])) {
        responderError('Color inválido. Elige rojo, negro o verde.');
    }
    if ($monto < 50) {
        responderError('La apuesta mínima es de 50 puntos');
    }

    try {
        $pdo->beginTransaction();

        // Asegurar que exista una partida abierta y bloquearla para consistencia
        $partida = obtenerOCrearPartidaAbierta($pdo, (int)$yo['id']);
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

        $pdo->commit();
        responder(['ok' => true, 'mensaje' => 'Apuesta registrada en la mesa']);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        responderError($e->getMessage());
    }
}

// 7. GIRAR RULETA (Resuelve la partida abierta, paga premios y abre la siguiente)
if ($accion === 'girar_ruleta') {
    $yo = exigirSesion($pdo);
    $partidaId = (int)($input['partida_id'] ?? 0);

    try {
        $pdo->beginTransaction();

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
        if (!isset($participantes[(int)$yo['id']]) && !esAdminVerificado($yo)) {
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

        $pdo->commit();

        responder([
            'ok'             => true,
            'partida_id'     => (int)$partida['id'],
            'codigo'         => $partida['codigo'],
            'indice_casilla' => $indiceGanador,
            'numero_ganador' => $numeroGanador,
            'color_ganador'  => $colorGanador,
            'total_pagado'   => $totalPagado,
        ]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        responderError($e->getMessage());
    }
}

// 8. BONO DE RESCATE (+2,500 pts si tienes menos de 500 pts)
if ($accion === 'reclamar_bono') {
    $yo = exigirSesion($pdo);

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            SELECT puntos, ultimo_bono,
                   TIMESTAMPDIFF(MINUTE, ultimo_bono, NOW()) AS mins_transcurridos
            FROM usuarios
            WHERE id = ?
            FOR UPDATE
        ");
        $stmt->execute([$yo['id']]);
        $u = $stmt->fetch();

        if ((int)$u['puntos'] >= BONO_RESCATE_MIN_SALDO) {
            throw new Exception('Solo puedes pedir el bono de rescate cuando tengas menos de ' . BONO_RESCATE_MIN_SALDO . ' pts.');
        }
        if ($u['ultimo_bono'] !== null && (int)$u['mins_transcurridos'] < BONO_COOLDOWN_MINUTOS) {
            $faltan = BONO_COOLDOWN_MINUTOS - (int)$u['mins_transcurridos'];
            throw new Exception("Debes esperar {$faltan} minuto(s) para pedir otro bono.");
        }

        $pdo->prepare("UPDATE usuarios SET puntos = puntos + ?, ultimo_bono = NOW() WHERE id = ?")
            ->execute([BONO_RESCATE_MONTO, $yo['id']]);

        $pdo->commit();
        responder(['ok' => true, 'mensaje' => '¡Recibiste +' . number_format(BONO_RESCATE_MONTO) . ' pts de rescate!']);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        responderError($e->getMessage());
    }
}

// 9. CREAR UN NUEVO RETO 1v1
if ($accion === 'crear_reto') {
    $yo = exigirSesion($pdo);
    $titulo = trim($input['titulo'] ?? '');

    if ($titulo === '') {
        responderError('Falta el título del reto');
    }

    $stmt = $pdo->prepare("INSERT INTO retos (creador, titulo) VALUES (?, ?)");
    $stmt->execute([$yo['apodo'], mb_substr($titulo, 0, 180)]);
    responder(['ok' => true]);
}

// 10. APOSTAR PUNTOS EN RETO 1v1
if ($accion === 'apostar') {
    $yo = exigirSesion($pdo);
    $reto_id = (int)($input['reto_id'] ?? 0);
    $eleccion = $input['eleccion'] ?? '';
    $monto = (int)($input['monto'] ?? 0);

    if ($monto <= 0 || !in_array($eleccion, ['si', 'no'], true)) {
        responderError('Monto o elección inválida');
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT puntos FROM usuarios WHERE id = ? FOR UPDATE");
        $stmt->execute([$yo['id']]);
        $user = $stmt->fetch();

        $stmtR = $pdo->prepare("SELECT estado FROM retos WHERE id = ? FOR UPDATE");
        $stmtR->execute([$reto_id]);
        $reto = $stmtR->fetch();

        if (!$user || (int)$user['puntos'] < $monto) {
            throw new Exception('No tienes suficientes puntos para esa apuesta');
        }
        if (!$reto || $reto['estado'] !== 'abierto') {
            throw new Exception('Este reto ya está cerrado');
        }

        $pdo->prepare("UPDATE usuarios SET puntos = puntos - ? WHERE id = ?")->execute([$monto, $yo['id']]);
        $pdo->prepare("INSERT INTO apuestas (reto_id, usuario_id, eleccion, monto) VALUES (?, ?, ?, ?)")
            ->execute([$reto_id, $yo['id'], $eleccion, $monto]);

        $pdo->commit();
        responder(['ok' => true]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        responderError($e->getMessage());
    }
}

// 11. RESOLVER RETO 1v1 (Solo el creador)
if ($accion === 'resolver') {
    $yo = exigirSesion($pdo);
    $reto_id = (int)($input['reto_id'] ?? 0);
    $ganador = $input['ganador'] ?? '';

    if (!in_array($ganador, ['si', 'no'], true)) {
        responderError('Opción ganadora inválida');
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT * FROM retos WHERE id = ? FOR UPDATE");
        $stmt->execute([$reto_id]);
        $reto = $stmt->fetch();

        if (!$reto || $reto['estado'] === 'cerrado') {
            throw new Exception('Este reto ya fue cerrado');
        }
        if (strcasecmp($reto['creador'], $yo['apodo']) !== 0 && !esAdminVerificado($yo)) {
            throw new Exception('Solo el creador del reto o el Administrador puede definir quién ganó');
        }

        $stmtA = $pdo->prepare("SELECT usuario_id, monto FROM apuestas WHERE reto_id = ? AND eleccion = ?");
        $stmtA->execute([$reto_id, $ganador]);
        $ganadores = $stmtA->fetchAll();

        foreach ($ganadores as $g) {
            $pagoTotal = (int)$g['monto'] * 2;
            $pdo->prepare("UPDATE usuarios SET puntos = puntos + ? WHERE id = ?")
                ->execute([$pagoTotal, $g['usuario_id']]);
        }

        $pdo->prepare("UPDATE retos SET estado = 'cerrado', ganador = ? WHERE id = ?")
            ->execute([$ganador, $reto_id]);

        $pdo->commit();
        responder(['ok' => true]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        responderError($e->getMessage());
    }
}

// 12. PANEL ADMIN: LISTAR JUGADORES, INACTIVIDAD Y ESTADÍSTICAS
if ($accion === 'admin_datos') {
    exigirAdmin($pdo);
    $usuarios = $pdo->query("
        SELECT id, apodo, nombre_completo, email, avatar_color, rol, bloqueado, puntos,
               partidas_jugadas, partidas_ganadas, ultima_actividad, creado_en,
               TIMESTAMPDIFF(SECOND, COALESCE(ultima_actividad, creado_en), NOW()) AS segundos_inactivo
        FROM usuarios
        ORDER BY rol = 'admin' DESC, segundos_inactivo ASC, puntos DESC, id ASC
    ")->fetchAll();

    $enLinea = 0;
    $inactivos24h = 0;
    $puntosTotales = 0;
    foreach ($usuarios as &$u) {
        $u['id'] = (int)$u['id'];
        $u['bloqueado'] = (int)$u['bloqueado'];
        $u['puntos'] = (int)$u['puntos'];
        $u['segundos_inactivo'] = max(0, (int)$u['segundos_inactivo']);
        $u['en_linea'] = $u['segundos_inactivo'] <= 15;
        if ($u['en_linea']) $enLinea++;
        if ($u['rol'] === 'jugador' && $u['segundos_inactivo'] >= 86400) $inactivos24h++;
        $puntosTotales += $u['puntos'];
    }
    unset($u);

    $totalRondas = (int)$pdo->query("SELECT COUNT(*) FROM ruleta_partidas WHERE estado = 'finalizada'")->fetchColumn();
    $retos = $pdo->query("SELECT id, creador, titulo, estado, ganador, creado_en FROM retos ORDER BY estado ASC, id DESC LIMIT 20")->fetchAll();

    responder([
        'ok' => true,
        'resumen' => [
            'total_jugadores' => count($usuarios),
            'en_linea'        => $enLinea,
            'inactivos_24h'   => $inactivos24h,
            'puntos_totales'  => $puntosTotales,
            'total_rondas'    => $totalRondas,
        ],
        'usuarios' => $usuarios,
        'retos'    => $retos,
    ]);
}

// 13. PANEL ADMIN: AJUSTAR PUNTOS DE UN JUGADOR
if ($accion === 'admin_ajustar_puntos') {
    exigirAdmin($pdo);
    $targetId = (int)($input['usuario_id'] ?? 0);
    $delta = (int)($input['delta'] ?? 0);
    $fijar = isset($input['fijar']) ? (int)$input['fijar'] : null;

    if ($targetId <= 0 || ($delta === 0 && $fijar === null)) {
        responderError('Usuario o monto inválido');
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT id, apodo, puntos FROM usuarios WHERE id = ? FOR UPDATE");
        $stmt->execute([$targetId]);
        $target = $stmt->fetch();
        if (!$target) {
            throw new Exception('Jugador no encontrado');
        }

        $nuevoSaldo = $fijar !== null ? max(0, $fijar) : max(0, (int)$target['puntos'] + $delta);
        $pdo->prepare("UPDATE usuarios SET puntos = ? WHERE id = ?")->execute([$nuevoSaldo, $targetId]);
        $pdo->commit();

        responder(['ok' => true, 'mensaje' => "Saldo de @{$target['apodo']} actualizado a " . number_format($nuevoSaldo) . " pts"]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        responderError($e->getMessage());
    }
}

// 14. PANEL ADMIN: CANCELAR RONDA ACTUAL Y REEMBOLSAR APUESTAS
if ($accion === 'admin_cancelar_ronda') {
    exigirAdmin($pdo);

    try {
        $pdo->beginTransaction();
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
        $pdo->commit();

        responder(['ok' => true, 'mensaje' => 'Ronda reiniciada y todas las apuestas fueron reembolsadas.']);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        responderError($e->getMessage());
    }
}

// 15. PANEL ADMIN: ELIMINAR CUENTA DE JUGADOR
if ($accion === 'admin_eliminar_usuario') {
    $admin = exigirAdmin($pdo);
    $targetId = (int)($input['usuario_id'] ?? 0);

    if ($targetId <= 0 || $targetId === (int)$admin['id']) {
        responderError('No puedes eliminar tu propia cuenta de administrador.');
    }

    $stmt = $pdo->prepare("SELECT id, apodo, rol FROM usuarios WHERE id = ?");
    $stmt->execute([$targetId]);
    $target = $stmt->fetch();
    if (!$target) {
        responderError('Jugador no encontrado');
    }
    if ($target['rol'] === 'admin') {
        responderError('No se puede eliminar una cuenta de administrador.');
    }

    $pdo->prepare("DELETE FROM usuarios WHERE id = ?")->execute([$targetId]);
    responder(['ok' => true, 'mensaje' => "Cuenta @{$target['apodo']} eliminada."]);
}

// 16. PANEL ADMIN: BORRAR JUGADORES INACTIVOS EN LOTE
if ($accion === 'admin_limpiar_inactivos') {
    $admin = exigirAdmin($pdo);
    $minutos = max(1, (int)($input['minutos'] ?? 1440));
    $soloSinSaldo = !empty($input['solo_sin_saldo']);

    $sqlWhere = "rol = 'jugador' AND id <> ? AND TIMESTAMPDIFF(MINUTE, COALESCE(ultima_actividad, creado_en), NOW()) >= ?";
    if ($soloSinSaldo) {
        $sqlWhere .= " AND puntos <= 0";
    }

    $stmt = $pdo->prepare("DELETE FROM usuarios WHERE $sqlWhere");
    $stmt->execute([(int)$admin['id'], $minutos]);
    $eliminados = $stmt->rowCount();

    responder([
        'ok'         => true,
        'eliminados' => $eliminados,
        'mensaje'    => $eliminados > 0
            ? "Se eliminaron {$eliminados} jugador(es) inactivo(s)."
            : 'No había jugadores inactivos que cumplieran ese criterio.'
    ]);
}

// 17. PANEL ADMIN: SUSPENDER O REACTIVAR JUGADOR
if ($accion === 'admin_toggle_bloqueo') {
    $admin = exigirAdmin($pdo);
    $targetId = (int)($input['usuario_id'] ?? 0);

    if ($targetId <= 0 || $targetId === (int)$admin['id']) {
        responderError('No puedes suspender tu propia cuenta.');
    }

    $stmt = $pdo->prepare("SELECT id, apodo, rol, bloqueado FROM usuarios WHERE id = ?");
    $stmt->execute([$targetId]);
    $target = $stmt->fetch();
    if (!$target || $target['rol'] === 'admin') {
        responderError('Jugador no encontrado o es administrador.');
    }

    $nuevoEstado = ((int)$target['bloqueado'] === 1) ? 0 : 1;
    $pdo->prepare("UPDATE usuarios SET bloqueado = ? WHERE id = ?")->execute([$nuevoEstado, $targetId]);

    responder([
        'ok' => true,
        'mensaje' => $nuevoEstado === 1
            ? "Cuenta @{$target['apodo']} suspendida."
            : "Cuenta @{$target['apodo']} reactivada."
    ]);
}

// 18. PANEL ADMIN: ELIMINAR UN RETO (Reembolsa si estaba abierto)
if ($accion === 'admin_eliminar_reto') {
    exigirAdmin($pdo);
    $retoId = (int)($input['reto_id'] ?? 0);

    try {
        $pdo->beginTransaction();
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
        $pdo->commit();
        responder(['ok' => true, 'mensaje' => 'Reto eliminado correctamente.']);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        responderError($e->getMessage());
    }
}

responderError('Acción no reconocida', 404);
