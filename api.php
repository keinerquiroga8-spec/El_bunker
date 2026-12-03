<?php
/**
 * Endpoint API de El Bunker.
 *
 * Front controller: recibe `?accion=...`, carga la configuración y
 * delega la petición en los controladores de `controllers/`.
 */

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/controllers/ApiController.php';

(new ApiController($pdo))->manejar();
