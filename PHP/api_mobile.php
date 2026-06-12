<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/permisos.php';
require_once __DIR__ . '/lib/NotificationService.php';

requireAuth();

$service = new NotificationService($pdo);
$action = $_GET['action'] ?? $_POST['action'] ?? 'dashboard';

try {
    switch ($action) {
        case 'dashboard':
            $data = [
                'usuario' => [
                    'id' => $_SESSION['user_id'],
                    'nombre' => $_SESSION['nombre'] ?? '',
                    'rol' => $_SESSION['rol'] ?? '',
                ],
                'notificaciones_no_leidas' => (int)$pdo->query("SELECT COUNT(*) FROM notificaciones WHERE id_usuario = " . (int)$_SESSION['user_id'] . " AND leida = 0")->fetchColumn(),
                'ventas_hoy' => (float)$pdo->query("SELECT COALESCE(SUM(total), 0) FROM ventas WHERE DATE(created_at) = CURDATE() AND estado != 'Cancelado'")->fetchColumn(),
            ];
            jsonResponse(['ok' => true, 'data' => $data]);
            break;

        case 'registerDevice':
            jsonResponse(['ok' => true, 'data' => $service->registerDevice((int)$_SESSION['user_id'], jsonInput())]);
            break;

        case 'notifications':
            $stmt = $pdo->prepare("SELECT * FROM notificaciones WHERE id_usuario = ? ORDER BY created_at DESC LIMIT 50");
            $stmt->execute([$_SESSION['user_id']]);
            jsonResponse(['ok' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'sendMessage':
            requireAdmin();
            jsonResponse(['ok' => true, 'data' => $service->enqueue(jsonInput())]);
            break;

        case 'dispatchMessages':
            requireAdmin();
            jsonResponse(['ok' => true, 'data' => $service->dispatchPending((int)($_GET['limit'] ?? 20))]);
            break;

        default:
            throw new Exception('Accion no reconocida');
    }
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'msg' => $e->getMessage()], 400);
}
?>
