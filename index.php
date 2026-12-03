<?php
/**
 * El Bunker — Punto de entrada principal.
 *
 * Arquitectura MVC:
 *  - config/       Configuración, conexión PDO y esquema de base de datos.
 *  - models/       Consultas SQL y lógica de datos.
 *  - controllers/  Lógica de negocio, validaciones y endpoints de la API.
 *  - views/        Plantillas, layouts y componentes HTML.
 *  - assets/       Hojas de estilo, JavaScript e imágenes.
 *
 * Este archivo solo compone la interfaz. Las peticiones AJAX se atienden en api.php.
 */

require __DIR__ . '/views/layouts/header.php';
require __DIR__ . '/views/auth.php';
require __DIR__ . '/views/app.php';
require __DIR__ . '/views/layouts/footer.php';
