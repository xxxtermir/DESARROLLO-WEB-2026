<?php
// ── API Ventas ────────────────────────────────────────────────────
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

    // ── Listar / detalle ──────────────────────────────────────────
    case 'GET':
        requireAuth();
        if ($id) {
            // Cabecera de venta
            $stmt = $pdo->prepare("
                SELECT v.*, c.nombre AS cliente
                FROM   ventas v
                LEFT JOIN clientes c ON v.id_cliente = c.id
                WHERE  v.id = ?
            ");
            $stmt->execute([$id]);
            $venta = $stmt->fetch();
            // Líneas de detalle
            $stmt2 = $pdo->prepare("
                SELECT d.*, p.nombre AS producto
                FROM   detalle_ventas d
                JOIN   productos p ON d.id_producto = p.id
                WHERE  d.id_venta = ?
            ");
            $stmt2->execute([$id]);
            $venta['detalle'] = $stmt2->fetchAll();
            echo json_encode($venta);
        } else {
            $q      = '%' . ($_GET['q'] ?? '') . '%';
            $estado = $_GET['estado'] ?? '';
            $where  = "WHERE 1=1";
            $params = [];
            if (trim($_GET['q'] ?? '') !== '') {
                $where    .= " AND (v.codigo LIKE ? OR c.nombre LIKE ?)";
                $params[]  = $q; $params[] = $q;
            }
            if ($estado) { $where .= " AND v.estado = ?"; $params[] = $estado; }
            $stmt = $pdo->prepare("
                SELECT v.*, c.nombre AS cliente
                FROM   ventas v
                LEFT JOIN clientes c ON v.id_cliente = c.id
                $where
                ORDER  BY v.id DESC
            ");
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll());
        }
        break;

    // ── Crear nueva venta (con transacción) ───────────────────────
    case 'POST':
        requireRole(rolesVentas());
        $d = json_decode(file_get_contents('php://input'), true);
        if (!$d || empty($d['items'])) {
            http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'Items requeridos']); exit;
        }

        $pdo->beginTransaction();
        try {
            // Generar código único
            $total    = (float)($d['total']    ?? 0);
            $iva      = (float)($d['iva']      ?? 0);
            $subtotal = (float)($d['subtotal'] ?? 0);

            $last = $pdo->query("SELECT MAX(id) FROM ventas")->fetchColumn();
            $codigo = 'ORD-' . str_pad(($last + 1), 4, '0', STR_PAD_LEFT);

            $stmt = $pdo->prepare("
                INSERT INTO ventas (codigo, id_cliente, id_usuario, subtotal, iva, total, metodo_pago, estado)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'Completado')
            ");
            $stmt->execute([
                $codigo,
                $d['id_cliente'] ? (int)$d['id_cliente'] : null,
                $_SESSION['user_id'] ?? 1,
                $subtotal, $iva, $total,
                $d['metodo_pago'] ?? 'Efectivo',
            ]);
            $id_venta = (int)$pdo->lastInsertId();

            // Insertar detalle y descontar stock
            $stmtDet  = $pdo->prepare("
                INSERT INTO detalle_ventas (id_venta, id_producto, cantidad, precio_unitario, subtotal)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmtStk  = $pdo->prepare("
                UPDATE productos SET stock = stock - ? WHERE id = ? AND stock >= ?
            ");
            foreach ($d['items'] as $item) {
                $pid   = (int)$item['id_producto'];
                $qty   = (int)$item['cantidad'];
                $price = (float)$item['precio_unitario'];
                $stmtDet->execute([$id_venta, $pid, $qty, $price, $qty * $price]);
                $stmtStk->execute([$qty, $pid, $qty]);
            }

            // Auto-generar factura
            $numFac = 'FAC-' . str_pad($id_venta, 4, '0', STR_PAD_LEFT);
            $pdo->prepare("
                INSERT INTO facturas (numero, id_venta, id_cliente, subtotal, iva, total, estado, fecha)
                VALUES (?, ?, ?, ?, ?, ?, 'Pendiente', CURDATE())
            ")->execute([
                $numFac,
                $id_venta,
                $d['id_cliente'] ? (int)$d['id_cliente'] : null,
                $subtotal, $iva, $total,
            ]);

            $pdo->commit();
            echo json_encode(['ok' => true, 'id' => $id_venta, 'codigo' => $codigo]);

        } catch (Exception $e) {
            $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
        }
        break;

    // ── Cancelar venta ────────────────────────────────────────────
    case 'DELETE':
        if (!$id) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID requerido']); exit; }
        $pdo->prepare("UPDATE ventas SET estado='Cancelado' WHERE id=?")->execute([$id]);
        $pdo->prepare("UPDATE facturas SET estado='Cancelada' WHERE id_venta=?")->execute([$id]);
        echo json_encode(['ok' => true]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
}
