<?php
/**
 * API_CONTABILIDAD.PHP
 * Gestión de asientos contables, plan de cuentas y movimientos
 */

header('Content-Type: application/json; charset=utf-8');
session_start();
require_once 'conexion.php';
require_once 'permisos.php';
require_once __DIR__ . '/lib/auditoria_helper.php';

requireAuth();

$action = $_GET['action'] ?? $_POST['action'] ?? null;
$response = ['success' => false, 'data' => null, 'error' => null];

try {
    switch ($action) {
        // ============ PLAN DE CUENTAS ============
        case 'getPlanCuentas':
            $tipo = $_GET['tipo'] ?? null;
            $sql = "SELECT * FROM plan_cuentas WHERE activa = 1";
            if ($tipo) {
                $sql .= " AND tipo_cuenta = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$tipo]);
            } else {
                $stmt = $pdo->query($sql);
            }
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;
        
        case 'getCuenta':
            requireRole(['Administrador', 'Contador', 'Auditor']);
            $id = $_GET['id'] ?? null;
            if (!$id) throw new Exception('ID de cuenta requerido');
            
            $stmt = $pdo->prepare("SELECT * FROM plan_cuentas WHERE id = ?");
            $stmt->execute([$id]);
            $response['data'] = $stmt->fetch(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;
        
        // ============ ASIENTOS CONTABLES ============
        case 'crearAsiento':
            requireRole(['Administrador', 'Contador']);
            
            $usuario_id = $_SESSION['user_id'];
            $concepto = $_POST['concepto'] ?? null;
            $fecha_asiento = $_POST['fecha_asiento'] ?? date('Y-m-d');
            $tipo_comprobante = $_POST['tipo_comprobante'] ?? 'Ajuste';
            $numero_comprobante = $_POST['numero_comprobante'] ?? null;
            $detalles = json_decode($_POST['detalles'] ?? '[]', true);
            $observacion = $_POST['observacion'] ?? null;
            
            if (!$concepto || empty($detalles)) {
                throw new Exception('Concepto y detalles son requeridos');
            }
            
            // Validar que débitos = créditos
            $total_debito = array_sum(array_column($detalles, 'debito'));
            $total_credito = array_sum(array_column($detalles, 'credito'));
            
            if (abs($total_debito - $total_credito) > 0.01) {
                throw new Exception('Débitos y créditos deben ser iguales');
            }
            
            // Insertar asiento
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("INSERT INTO asientos (concepto, fecha_asiento, tipo_comprobante, numero_comprobante, usuario_id, observacion, estado) 
                                  VALUES (?, ?, ?, ?, ?, ?, 'Borrador')");
            $stmt->execute([$concepto, $fecha_asiento, $tipo_comprobante, $numero_comprobante, $usuario_id, $observacion]);
            $asiento_id = $pdo->lastInsertId();
            
            // Insertar detalles
            $stmt = $pdo->prepare("INSERT INTO asientos_detalles (asiento_id, cuenta_id, tercero_id, debito, credito, descripcion, referencia, centro_costo) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            foreach ($detalles as $detalle) {
                $stmt->execute([
                    $asiento_id,
                    $detalle['cuenta_id'],
                    $detalle['tercero_id'] ?? null,
                    $detalle['debito'] ?? 0,
                    $detalle['credito'] ?? 0,
                    $detalle['descripcion'] ?? null,
                    $detalle['referencia'] ?? null,
                    $detalle['centro_costo'] ?? null
                ]);
            }
            
            // Log auditoría
            logAuditoria('asientos', $asiento_id, 'INSERT', [], json_encode($_POST));
            
            $pdo->commit();
            $response['data'] = ['asiento_id' => $asiento_id, 'total_debito' => $total_debito];
            $response['success'] = true;
            break;
        
        case 'listarAsientos':
            requireRole(['Administrador', 'Contador', 'Auditor']);
            
            $fecha_desde = $_GET['fecha_desde'] ?? date('Y-m-01');
            $fecha_hasta = $_GET['fecha_hasta'] ?? date('Y-m-t');
            $estado = $_GET['estado'] ?? null;
            $limit = $_GET['limit'] ?? 50;
            $offset = $_GET['offset'] ?? 0;
            
            $sql = "SELECT a.*, u.nombre as usuario_nombre, COUNT(ad.id) as num_detalles
                    FROM asientos a
                    LEFT JOIN usuarios u ON a.usuario_id = u.id
                    LEFT JOIN asientos_detalles ad ON a.id = ad.asiento_id
                    WHERE a.fecha_asiento BETWEEN ? AND ?";
            
            $params = [$fecha_desde, $fecha_hasta];
            
            if ($estado) {
                $sql .= " AND a.estado = ?";
                $params[] = $estado;
            }
            
            $sql .= " GROUP BY a.id ORDER BY a.fecha_asiento DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;
        
        case 'getAsientoDetalles':
            requireRole(['Administrador', 'Contador', 'Auditor']);
            
            $asiento_id = $_GET['id'] ?? null;
            if (!$asiento_id) throw new Exception('ID de asiento requerido');
            
            $stmt = $pdo->prepare("SELECT a.*, ad.id as detalle_id, ad.cuenta_id, ad.tercero_id, ad.debito, ad.credito, ad.descripcion, 
                                          ad.referencia, ad.centro_costo, pc.codigo, pc.nombre as cuenta_nombre
                                   FROM asientos a
                                   LEFT JOIN asientos_detalles ad ON a.id = ad.asiento_id
                                   LEFT JOIN plan_cuentas pc ON ad.cuenta_id = pc.id
                                   WHERE a.id = ?");
            $stmt->execute([$asiento_id]);
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;
        
        case 'contabilizarAsiento':
            requireRole(['Administrador', 'Contador']);
            
            $asiento_id = $_POST['id'] ?? null;
            if (!$asiento_id) throw new Exception('ID de asiento requerido');
            
            $pdo->beginTransaction();
            
            // Actualizar estado
            $stmt = $pdo->prepare("UPDATE asientos SET estado = 'Contabilizado' WHERE id = ?");
            $stmt->execute([$asiento_id]);
            
            // Actualizar saldos de cuentas
            $stmt = $pdo->prepare("SELECT cuenta_id, SUM(debito) as total_debito, SUM(credito) as total_credito 
                                  FROM asientos_detalles WHERE asiento_id = ? GROUP BY cuenta_id");
            $stmt->execute([$asiento_id]);
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $neto = ($row['total_debito'] ?? 0) - ($row['total_credito'] ?? 0);
                $upd = $pdo->prepare("UPDATE plan_cuentas SET saldo_actual = saldo_actual + ? WHERE id = ?");
                $upd->execute([$neto, $row['cuenta_id']]);
            }
            
            logAuditoria('asientos', $asiento_id, 'UPDATE', ['estado' => 'Borrador'], ['estado' => 'Contabilizado']);
            
            $pdo->commit();
            $response['success'] = true;
            $response['data'] = ['mensaje' => 'Asiento contabilizado correctamente'];
            break;
        
        case 'eliminarAsiento':
            requireRole(['Administrador', 'Contador']);
            
            $asiento_id = $_POST['id'] ?? null;
            if (!$asiento_id) throw new Exception('ID de asiento requerido');
            
            // Verificar que esté en borrador
            $stmt = $pdo->prepare("SELECT estado FROM asientos WHERE id = ?");
            $stmt->execute([$asiento_id]);
            $asiento = $stmt->fetch();
            
            if ($asiento['estado'] !== 'Borrador') {
                throw new Exception('Solo se pueden eliminar asientos en estado Borrador');
            }
            
            $stmt = $pdo->prepare("DELETE FROM asientos WHERE id = ?");
            $stmt->execute([$asiento_id]);
            
            logAuditoria('asientos', $asiento_id, 'DELETE', ['asiento_id' => $asiento_id], []);
            
            $response['success'] = true;
            $response['data'] = ['mensaje' => 'Asiento eliminado'];
            break;
        
        // ============ TERCEROS ============
        case 'crearTercero':
            requireRole(['Administrador', 'Contador']);
            
            $numero_id = $_POST['numero_identificacion'];
            $nombre = $_POST['nombre'];
            $tipo_id = $_POST['tipo_identificacion'] ?? 'NIT';
            $tipo_tercero = $_POST['tipo_tercero'] ?? 'Proveedor';
            
            $stmt = $pdo->prepare("INSERT INTO terceros (tipo_identificacion, numero_identificacion, nombre, tipo_tercero, direccion, ciudad, telefono, email) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $tipo_id,
                $numero_id,
                $nombre,
                $tipo_tercero,
                $_POST['direccion'] ?? null,
                $_POST['ciudad'] ?? null,
                $_POST['telefono'] ?? null,
                $_POST['email'] ?? null
            ]);
            
            $tercero_id = $pdo->lastInsertId();
            logAuditoria('terceros', $tercero_id, 'INSERT', [], json_encode($_POST));
            
            $response['data'] = ['tercero_id' => $tercero_id];
            $response['success'] = true;
            break;
        
        case 'listarTerceros':
            $tipo = $_GET['tipo'] ?? null;
            $sql = "SELECT * FROM terceros WHERE activo = 1";
            
            if ($tipo) {
                $sql .= " AND tipo_tercero = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$tipo]);
            } else {
                $stmt = $pdo->query($sql);
            }
            
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;
        
        default:
            throw new Exception("Acción no reconocida: $action");
    }
    
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
    http_response_code(400);
}

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>
