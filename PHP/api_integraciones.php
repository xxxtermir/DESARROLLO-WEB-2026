<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/permisos.php';
require_once __DIR__ . '/lib/PaymentService.php';

$service = new PaymentService($pdo);
$action = $_GET['action'] ?? $_POST['action'] ?? 'listPayments';

try {
    if ($action === 'webhook') {
        $data = jsonInput();
        $provider = $_GET['provider'] ?? $data['provider'] ?? '';
        $reference = $data['reference'] ?? $data['client_reference_id'] ?? $data['data']['object']['client_reference_id'] ?? '';
        $status = $data['status'] ?? $data['type'] ?? $data['data']['object']['payment_status'] ?? 'pending';
        if (!$provider || !$reference) {
            throw new Exception('provider y reference son requeridos');
        }
        jsonResponse(['ok' => true, 'data' => $service->updateStatus($provider, $reference, $status, $data)]);
    }

    requireAuth();

    switch ($action) {
        case 'createPayment':
            requireRole(['Administrador', 'Cajero']);
            jsonResponse(['ok' => true, 'data' => $service->createTransaction(jsonInput() + $_POST)]);
            break;

        case 'updatePayment':
            requireRole(['Administrador', 'Cajero']);
            $data = jsonInput();
            jsonResponse(['ok' => true, 'data' => $service->updateStatus(
                $data['provider'] ?? '',
                $data['reference'] ?? '',
                $data['status'] ?? 'pending',
                $data
            )]);
            break;

        case 'listPayments':
            requireRole(['Administrador', 'Cajero', 'Auditor']);
            $stmt = $pdo->query("
                SELECT p.*, f.numero, c.nombre AS cliente
                FROM pagos_integraciones p
                JOIN facturas f ON p.id_factura = f.id
                LEFT JOIN clientes c ON f.id_cliente = c.id
                ORDER BY p.id DESC
                LIMIT 100
            ");
            jsonResponse(['ok' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'getConfig':
            requireAdmin();
            $stmt = $pdo->query("SELECT clave, valor, tipo FROM configuracion WHERE clave LIKE 'stripe_%' OR clave LIKE 'pse_%' OR clave LIKE 'datafono_%'");
            jsonResponse(['ok' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'updateConfig':
            requireAdmin();
            $data = jsonInput() + $_POST;
            foreach ($data as $clave => $valor) {
                if (preg_match('/^(stripe|pse|datafono)_/', $clave)) {
                    $isSecret = strpos($clave, 'key') !== false || strpos($clave, 'secret') !== false;
                    upsertConfigValue($pdo, $clave, (string)$valor, $isSecret ? 'password' : 'string', 'Integraciones de pago');
                }
            }
            jsonResponse(['ok' => true]);
            break;

        default:
            throw new Exception('Accion no reconocida');
    }
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'msg' => $e->getMessage()], 400);
}
?>
