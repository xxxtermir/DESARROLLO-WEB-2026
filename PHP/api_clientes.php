<?php
// ── API Clientes ──────────────────────────────────────────────────
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/permisos.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {

    case 'GET':
        requireAuth();
        if ($id) {
            $stmt = $pdo->prepare("SELECT * FROM clientes WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode($stmt->fetch() ?: null);
        } else {
            $q      = '%' . ($_GET['q'] ?? '') . '%';
            $tipo   = $_GET['tipo']   ?? '';
            $estado = $_GET['estado'] ?? '';
            $where  = "WHERE 1=1";
            $params = [];
            if (trim($_GET['q'] ?? '') !== '') {
                $where    .= " AND (nombre LIKE ? OR email LIKE ? OR telefono LIKE ?)";
                $params[]  = $q; $params[] = $q; $params[] = $q;
            }
            if ($tipo)   { $where .= " AND tipo = ?";   $params[] = $tipo; }
            if ($estado) { $where .= " AND estado = ?"; $params[] = $estado; }
            $stmt = $pdo->prepare("SELECT * FROM clientes $where ORDER BY id DESC");
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll());
        }
        break;

    case 'POST':
        requireRole(rolesVentas());
        $d = json_decode(file_get_contents('php://input'), true);
        if (!$d || empty($d['nombre'])) {
            http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'Nombre requerido']); exit;
        }
        $stmt = $pdo->prepare("
            INSERT INTO clientes (nombre, telefono, email, direccion, tipo, estado)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $d['nombre'],
            $d['telefono']  ?? '',
            $d['email']     ?? '',
            $d['direccion'] ?? '',
            $d['tipo']      ?? 'Regular',
            $d['estado']    ?? 'Activo',
        ]);
        echo json_encode(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
        break;

    case 'PUT':
        requireRole(rolesVentas());
        if (!$id) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID requerido']); exit; }
        $d = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare("
            UPDATE clientes
            SET nombre=?, telefono=?, email=?, direccion=?, tipo=?, estado=?
            WHERE id=?
        ");
        $stmt->execute([
            $d['nombre'],
            $d['telefono']  ?? '',
            $d['email']     ?? '',
            $d['direccion'] ?? '',
            $d['tipo']      ?? 'Regular',
            $d['estado']    ?? 'Activo',
            $id,
        ]);
        echo json_encode(['ok' => true]);
        break;

    case 'DELETE':
        if (!$id) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID requerido']); exit; }
        $pdo->prepare("DELETE FROM clientes WHERE id = ?")->execute([$id]);
        echo json_encode(['ok' => true]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
}
