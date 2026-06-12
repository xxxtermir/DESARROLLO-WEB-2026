<?php
/**
 * API DIAN: configuracion, certificados digitales y envio a DIAN.
 */
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/permisos.php';
require_once __DIR__ . '/lib/DianService.php';

requireAuth();

$action = $_GET['action'] ?? $_POST['action'] ?? 'getConfig';
$service = new DianService($pdo);

try {
    switch ($action) {
        case 'getConfig':
            requireAdmin();
            jsonResponse(['success' => true, 'data' => $service->getConfig()]);
            break;

        case 'updateConfig':
            requireAdmin();
            $data = jsonInput();
            $clave = $_POST['clave'] ?? $data['clave'] ?? null;
            $valor = $_POST['valor'] ?? $data['valor'] ?? null;
            $tipo = $_POST['tipo'] ?? $data['tipo'] ?? 'string';

            if (!$clave || strpos($clave, 'dian_') !== 0) {
                throw new Exception('Configuracion DIAN invalida');
            }

            upsertConfigValue($pdo, $clave, $valor, $tipo, 'Configuracion DIAN');
            logSystemEvent($pdo, 'configuracion', null, 'UPDATE', ['clave' => $clave], ['valor' => $valor]);
            jsonResponse(['success' => true, 'data' => ['mensaje' => 'Configuracion actualizada']]);
            break;

        case 'toggleDIAN':
            requireAdmin();
            $habilitada = ($_POST['habilitada'] ?? 'false') === 'true';
            if ($habilitada) {
                foreach (['dian_nit', 'dian_ambiente', 'dian_certificado_path', 'dian_pin', 'dian_url_ws'] as $campo) {
                    if (!getConfigValue($pdo, $campo, '')) {
                        throw new Exception("Falta configurar: $campo");
                    }
                }
            }

            upsertConfigValue($pdo, 'dian_habilitada', $habilitada ? 'true' : 'false', 'boolean', 'Facturacion electronica habilitada');
            logSystemEvent($pdo, 'configuracion', null, 'UPDATE', [], ['dian_habilitada' => $habilitada]);
            jsonResponse(['success' => true, 'data' => ['habilitada' => $habilitada]]);
            break;

        case 'validarCertificado':
            requireAdmin();
            $ruta = $_POST['ruta_certificado'] ?? $_POST['ruta'] ?? getConfigValue($pdo, 'dian_certificado_path', '');
            $pin = $_POST['pin'] ?? getConfigValue($pdo, 'dian_pin', '');
            $info = $service->validateCertificate($ruta, $pin);
            jsonResponse(['success' => true, 'data' => ['valido' => true, 'certificado' => $info]]);
            break;

        case 'generarXML':
            requireRole(['Administrador', 'Cajero']);
            $facturaId = (int)($_GET['factura_id'] ?? $_POST['factura_id'] ?? 0);
            if ($facturaId <= 0) {
                throw new Exception('factura_id requerido');
            }
            $xml = $service->buildInvoiceXml($facturaId);
            header('Content-Type: application/xml; charset=utf-8');
            echo $xml;
            exit;

        case 'enviarDIAN':
            requireRole(['Administrador', 'Cajero']);
            if (getConfigValue($pdo, 'dian_habilitada', 'false') !== 'true') {
                throw new Exception('DIAN no esta habilitada en la configuracion');
            }
            $facturaId = (int)($_POST['factura_id'] ?? jsonInput()['factura_id'] ?? 0);
            if ($facturaId <= 0) {
                throw new Exception('factura_id requerido');
            }
            jsonResponse(['success' => true, 'data' => $service->sendInvoice($facturaId)]);
            break;

        case 'listarEnvios':
            requireRole(['Administrador', 'Cajero', 'Auditor']);
            $stmt = $pdo->query("
                SELECT e.*, f.numero, f.total, c.nombre AS cliente
                FROM dian_envios e
                JOIN facturas f ON e.id_factura = f.id
                LEFT JOIN clientes c ON f.id_cliente = c.id
                ORDER BY e.id DESC
                LIMIT 100
            ");
            jsonResponse(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'resumen':
            requireRole(['Administrador', 'Cajero', 'Auditor']);
            $stmt = $pdo->query("
                SELECT COALESCE(estado_dian, 'Generada') AS estado, COUNT(*) AS cantidad, COALESCE(SUM(total), 0) AS valor_total
                FROM facturas
                GROUP BY COALESCE(estado_dian, 'Generada')
            ");
            jsonResponse(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        default:
            throw new Exception("Accion no reconocida: $action");
    }
} catch (Throwable $e) {
    jsonResponse(['success' => false, 'error' => $e->getMessage()], 400);
}
?>
