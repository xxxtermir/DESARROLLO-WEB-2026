<?php
// ── API Facturas ──────────────────────────────────────────────────
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, PUT, OPTIONS');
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
            $ventasMes = (float)$pdo->query("
                SELECT COALESCE(SUM(total),0) FROM facturas
                WHERE estado != 'Cancelada'
                  AND MONTH(fecha) = MONTH(CURDATE())
                  AND YEAR(fecha)  = YEAR(CURDATE())
            ")->fetchColumn();
            $totalFac = (int)$pdo->query("SELECT COUNT(*) FROM facturas")->fetchColumn();
            $porCobrar = (float)$pdo->query("
                SELECT COALESCE(SUM(total),0) FROM facturas WHERE estado = 'Pendiente'
            ")->fetchColumn();
            $porPagar = (float)$pdo->query("
                SELECT COALESCE(SUM(total),0) FROM compras WHERE estado = 'En tránsito'
            ")->fetchColumn();
            echo json_encode([
                'ventas_mes'  => round($ventasMes, 2),
                'total_fac'   => $totalFac,
                'por_cobrar'  => round($porCobrar, 2),
                'por_pagar'   => round($porPagar, 2),
            ]);
            break;
        }

        if ($id) {
            $stmt = $pdo->prepare("
                SELECT f.*, c.nombre AS cliente
                FROM   facturas f
                LEFT JOIN clientes c ON f.id_cliente = c.id
                WHERE  f.id = ?
            ");
            $stmt->execute([$id]);
            echo json_encode($stmt->fetch() ?: null);
        } else {
            $estado = $_GET['estado'] ?? '';
            $where  = "WHERE 1=1";
            $params = [];
            if ($estado) { $where .= " AND f.estado = ?"; $params[] = $estado; }
            $stmt = $pdo->prepare("
                SELECT f.*, c.nombre AS cliente
                FROM   facturas f
                LEFT JOIN clientes c ON f.id_cliente = c.id
                $where
                ORDER  BY f.id DESC
            ");
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll());
        }
        break;

    case 'PUT':
        requireRole(rolesVentas());
        // Solo actualizar estado de la factura
        if (!$id) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID requerido']); exit; }
        $d = json_decode(file_get_contents('php://input'), true);
        $pdo->prepare("UPDATE facturas SET estado=? WHERE id=?")->execute([$d['estado'] ?? 'Pendiente', $id]);
        echo json_encode(['ok' => true]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
}
