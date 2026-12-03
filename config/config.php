<?php
/**
 * Configuración global de El Bunker.
 * Incluye la conexión PDO y las constantes de la aplicación.
 */

$host = 'localhost';
$db   = 'el_bunker';
$user = 'root';
$pass = ''; // En XAMPP va vacío por defecto

// Clave maestra exclusiva del administrador (cámbiala aquí cuando quieras)
define('ADMIN_MASTER_KEY', 'admin123');

// Reglas de la ruleta y bonos
define('MAX_JUGADORES_RULETA', 10);
define('BONO_RESCATE_MONTO', 2500);
define('BONO_RESCATE_MIN_SALDO', 500);
define('BONO_COOLDOWN_MINUTOS', 10);

// Orden oficial de las 15 casillas en la ruleta (sentido horario desde índice 0)
define('RULETA_CASILLAS', [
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
]);

define('RULETA_MULTIPLICADORES', [
    'rojo'  => 2,
    'negro' => 2,
    'verde' => 14,
]);

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error de conexión a la base de datos']);
    exit;
}
