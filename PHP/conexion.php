<?php
error_reporting(0);
ini_set('display_errors', 0);
// ── Configuración de conexión a MySQL ──────────────────────────────
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');           // MySQL80 (Workbench) corre en 3306
define('DB_USER', 'root');
define('DB_PASS', '12345');          // Contraseña del root de MySQL80
define('DB_NAME', 'InvorixTech');    // Nombre exacto como aparece en Workbench

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['ok' => false, 'msg' => 'Error de conexión: ' . $e->getMessage()]);
    exit;
}
