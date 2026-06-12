<?php
// ── API Compras ───────────────────────────────────────────────────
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
        // Stats endpoint
        if (isset($_GET['stats'])) {
            $mesInicio = date('Y-m-01');
            $mesFin    = date('Y-m-t');

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM compras WHERE fecha BETWEEN ? AND ?");
            $stmt->execute([$mesInicio, $mesFin]);
            $ordenesMes = (int)$stmt->fetchColumn();

            $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM compras WHERE estado = 'Recibida' AND fecha BETWEEN ? AND ?");
            $stmt2->execute([$mesInicio, $mesFin]);
            $recibidas = (int)$stmt2->fetchColumn();

            $stmt3 = $pdo->query("SELECT COUNT(*) FROM compras WHERE estado = 'En tránsito'");
            $enTransito = (int)$stmt3->fetchColumn();

            $stmt4 = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM compras WHERE estado != 'Cancelada' AND fecha BETWEEN ? AND ?");
            $stmt4->execute([$mesInicio, $mesFin]);
            $totalInvertido = round((float)$stmt4->fetchColumn(), 2);

            echo json_encode([
                'ordenes_mes'     => $ordenesMes,
                'recibidas'       => $recibidas,
                'en_transito'     => $enTransito,
                'total_invertido' => $totalInvertido,
            ]);
            break;
        }

        if ($id) {
            $stmt = $pdo->prepare("
                SELECT c.*, p.nombre AS producto, pr.nombre AS proveedor
                FROM   compras c
                LEFT JOIN productos   p  ON c.id_producto  = p.id
                LEFT JOIN proveedores pr ON c.id_proveedor = pr.id
                WHERE  c.id = ?
            ");
            $stmt->execute([$id]);
            echo json_encode($stmt->fetch() ?: null);
        } else {
            $estado = $_GET['estado'] ?? '';
            $where  = "WHERE 1=1";
            $params = [];
            if ($estado) { $where .= " AND c.estado = ?"; $params[] = $estado; }
            $stmt = $pdo->prepare("
                SELECT c.*, p.nombre AS producto, pr.nombre AS proveedor
                FROM   compras c
                LEFT JOIN productos   p  ON c.id_producto  = p.id
                LEFT JOIN proveedores pr ON c.id_proveedor = pr.id
                $where
                ORDER  BY c.id DESC
            ");
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll());
        }
        break;

    case 'POST':
        requireRole(rolesInventario());
        $d = json_decode(file_get_contents('php://input'), true);
        if (!$d || empty($d['id_producto'])) {
            http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'Producto requerido']); exit;
        }
        $last   = $pdo->query("SELECT MAX(id) FROM compras")->fetchColumn();
        $codigo = 'OC-' . str_pad(($last + 1), 3, '0', STR_PAD_LEFT);
        $qty    = (int)($d['cantidad']       ?? 1);
        $costo  = (float)($d['costo_unitario'] ?? 0);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                INSERT INTO compras (codigo, id_producto, id_proveedor, cantidad, costo_unitario, total, estado, fecha)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $codigo,
                (int)$d['id_producto'],
                $d['id_proveedor'] ? (int)$d['id_proveedor'] : null,
                $qty, $costo, $qty * $costo,
                $d['estado'] ?? 'En tránsito',
                $d['fecha']  ?? date('Y-m-d'),
            ]);
            $newId = (int)$pdo->lastInsertId();

            // Si llega 'Recibida', actualizar stock
            if (($d['estado'] ?? '') === 'Recibida') {
                $pdo->prepare("UPDATE productos SET stock = stock + ? WHERE id = ?")
                    ->execute([$qty, (int)$d['id_producto']]);
            }

            $pdo->commit();
            echo json_encode(['ok' => true, 'id' => $newId, 'codigo' => $codigo]);
        } catch (Exception $e) {
            $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
        }
        break;

    case 'PUT':
        requireRole(rolesInventario());
        if (!$id) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID requerido']); exit; }
        $d = json_decode(file_get_contents('php://input'), true);

        // Si cambia a Recibida desde otro estado, actualizar stock
        $prev = $pdo->prepare("SELECT estado, id_producto, cantidad FROM compras WHERE id = ?");
        $prev->execute([$id]);
        $old = $prev->fetch();

        $pdo->beginTransaction();
        try {
            $qty   = (int)($d['cantidad']       ?? $old['cantidad']);
            $costo = (float)($d['costo_unitario'] ?? 0);
            $pdo->prepare("
                UPDATE compras SET estado=?, fecha=?, cantidad=?, costo_unitario=?, total=?
                WHERE id=?
            ")->execute([$d['estado'], $d['fecha'] ?? date('Y-m-d'), $qty, $costo, $qty * $costo, $id]);

            if ($old && $old['estado'] !== 'Recibida' && ($d['estado'] ?? '') === 'Recibida') {
                $pdo->prepare("UPDATE productos SET stock = stock + ? WHERE id = ?")
                    ->execute([$old['cantidad'], $old['id_producto']]);
            }
            $pdo->commit();
            echo json_encode(['ok' => true]);
        } catch (Exception $e) {
            $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
        }
        break;

    case 'DELETE':
        requireRole(rolesInventario());
        if (!$id) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID requerido']); exit; }
        $pdo->prepare("UPDATE compras SET estado='Cancelada' WHERE id=?")->execute([$id]);
        echo json_encode(['ok' => true]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
}
