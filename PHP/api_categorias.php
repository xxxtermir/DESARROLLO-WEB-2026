<?php
// ── API Categorías ────────────────────────────────────────────────
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/permisos.php';
requireAuth();

$stmt = $pdo->query("SELECT * FROM categorias ORDER BY nombre");
echo json_encode($stmt->fetchAll());
