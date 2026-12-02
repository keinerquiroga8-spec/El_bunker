<?php
$host = 'localhost';
$db   = 'el_bunker';
$user = 'root';
$pass = ''; // En XAMPP va vacío por defecto

// Clave maestra exclusiva del administrador (cámbiala aquí cuando quieras)
define('ADMIN_MASTER_KEY', 'BunkerAdmin#9472');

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