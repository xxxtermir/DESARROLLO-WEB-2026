<?php
// ── API Productos ─────────────────────────────────────────────────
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

    // ── Obtener productos ─────────────────────────────────────────
    case 'GET':
        requireAuth();
        if ($id) {
            $stmt = $pdo->prepare("
                SELECT p.*, c.nombre AS categoria
                FROM   productos p
                LEFT JOIN categorias c ON p.id_categoria = c.id
                WHERE  p.id = ? AND p.activo = 1
            ");
            $stmt->execute([$id]);
            echo json_encode($stmt->fetch() ?: null);
        } else {
            $q      = '%' . ($_GET['q']   ?? '') . '%';
            $catId  = isset($_GET['categoria']) ? (int)$_GET['categoria'] : 0;
            $where  = "WHERE p.activo = 1";
            $params = [];
            if (trim($_GET['q'] ?? '') !== '') {
                $where    .= " AND p.nombre LIKE ?";
                $params[]  = $q;
            }
            if ($catId) {
                $where    .= " AND p.id_categoria = ?";
                $params[]  = $catId;
            }
            $stmt = $pdo->prepare("
                SELECT p.*, c.nombre AS categoria
                FROM   productos p
                LEFT JOIN categorias c ON p.id_categoria = c.id
                $where
                ORDER BY p.id DESC
            ");
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll());
        }
        break;

    // ── Crear producto ────────────────────────────────────────────
    case 'POST':
        requireRole(rolesInventario());
        $d = json_decode(file_get_contents('php://input'), true);
        if (!$d || empty($d['nombre'])) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Nombre requerido']);
            exit;
        }
        $stmt = $pdo->prepare("
            INSERT INTO productos (nombre, id_categoria, stock, stock_minimo, precio_costo, precio_venta)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $d['nombre'],
            $d['id_categoria']  ?? null,
            $d['stock']         ?? 0,
            $d['stock_minimo']  ?? 5,
            $d['precio_costo']  ?? 0,
            $d['precio_venta']  ?? 0,
        ]);
        echo json_encode(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
        break;

    // ── Actualizar producto ───────────────────────────────────────
    case 'PUT':
        requireRole(rolesInventario());
        if (!$id) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID requerido']); exit; }
        $d = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare("
            UPDATE productos
            SET nombre=?, id_categoria=?, stock=?, stock_minimo=?, precio_costo=?, precio_venta=?
            WHERE id=?
        ");
        $stmt->execute([
            $d['nombre'],
            $d['id_categoria']  ?? null,
            $d['stock']         ?? 0,
            $d['stock_minimo']  ?? 5,
            $d['precio_costo']  ?? 0,
            $d['precio_venta']  ?? 0,
            $id,
        ]);
        echo json_encode(['ok' => true]);
        break;

    // ── Eliminar producto (borrado lógico) ────────────────────────
    case 'DELETE':
        requireRole(rolesInventario());
        if (!$id) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID requerido']); exit; }
        $pdo->prepare("UPDATE productos SET activo = 0 WHERE id = ?")->execute([$id]);
        echo json_encode(['ok' => true]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
}
