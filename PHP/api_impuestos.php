<?php
/**
 * API_IMPUESTOS.PHP
 * Gestión de impuestos, retenciones y movimientos fiscales
 */

header('Content-Type: application/json; charset=utf-8');
session_start();
require_once 'conexion.php';
require_once 'permisos.php';
require_once __DIR__ . '/lib/auditoria_helper.php';

requireAuth();
requireRole(['Administrador', 'Contador']);

$action = $_GET['action'] ?? $_POST['action'] ?? null;
$response = ['success' => false, 'data' => null, 'error' => null];

try {
    switch ($action) {
        // ============ LISTAR IMPUESTOS ============
        case 'listar':
            $sql = "SELECT * FROM impuestos ORDER BY nombre";
            $stmt = $pdo->query($sql);
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;
        
        // ============ CREAR IMPUESTO ============
        case 'crear':
            $nombre = $_POST['nombre'] ?? null;
            $tipo = $_POST['tipo'] ?? null;
            $porcentaje = $_POST['porcentaje'] ?? null;
            $descripcion = $_POST['descripcion'] ?? null;
            $cuenta_impuesto_id = $_POST['cuenta_impuesto_id'] ?? null;
            $activo = isset($_POST['activo']) ? 1 : 0;
            
            if (!$nombre || !$tipo || $porcentaje === null) {
                throw new Exception('Nombre, tipo y porcentaje son requeridos');
            }
            
            $stmt = $pdo->prepare("INSERT INTO impuestos (nombre, tipo, porcentaje, descripcion, cuenta_impuesto_id, activo) 
                                  VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nombre, $tipo, $porcentaje, $descripcion, $cuenta_impuesto_id, $activo]);
            
            $impuesto_id = $pdo->lastInsertId();
            logAuditoria('impuestos', $impuesto_id, 'INSERT', [], json_encode($_POST));
            
            $response['data'] = ['impuesto_id' => $impuesto_id];
            $response['success'] = true;
            break;
        
        // ============ OBTENER IMPUESTO ============
        case 'obtener':
            $id = $_GET['id'] ?? null;
            if (!$id) throw new Exception('ID requerido');
            
            $stmt = $pdo->prepare("SELECT * FROM impuestos WHERE id = ?");
            $stmt->execute([$id]);
            $response['data'] = $stmt->fetch(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;
        
        // ============ ACTUALIZAR IMPUESTO ============
        case 'actualizar':
            $id = $_POST['id'] ?? null;
            if (!$id) throw new Exception('ID requerido');
            
            $nombre = $_POST['nombre'] ?? null;
            $porcentaje = $_POST['porcentaje'] ?? null;
            $descripcion = $_POST['descripcion'] ?? null;
            $activo = isset($_POST['activo']) ? 1 : 0;
            
            $stmt = $pdo->prepare("UPDATE impuestos SET nombre = ?, porcentaje = ?, descripcion = ?, activo = ? WHERE id = ?");
            $stmt->execute([$nombre, $porcentaje, $descripcion, $activo, $id]);
            
            logAuditoria('impuestos', $id, 'UPDATE', [], ['nombre' => $nombre, 'porcentaje' => $porcentaje]);
            
            $response['success'] = true;
            $response['data'] = ['mensaje' => 'Impuesto actualizado'];
            break;
        
        // ============ ELIMINAR IMPUESTO ============
        case 'eliminar':
            $id = $_POST['id'] ?? null;
            if (!$id) throw new Exception('ID requerido');
            
            $stmt = $pdo->prepare("DELETE FROM impuestos WHERE id = ?");
            $stmt->execute([$id]);
            
            logAuditoria('impuestos', $id, 'DELETE', ['id' => $id], []);
            
            $response['success'] = true;
            $response['data'] = ['mensaje' => 'Impuesto eliminado'];
            break;
        
        // ============ REGISTRAR MOVIMIENTO DE IMPUESTO ============
        case 'registrarMovimiento':
            $factura_id = $_POST['factura_id'] ?? null;
            $impuesto_id = $_POST['impuesto_id'] ?? null;
            $base_gravable = $_POST['base_gravable'] ?? 0;
            $tipo_movimiento = $_POST['tipo_movimiento'] ?? 'Venta';
            
            if (!$impuesto_id) throw new Exception('Impuesto requerido');
            
            // Obtener porcentaje del impuesto
            $stmt = $pdo->prepare("SELECT porcentaje FROM impuestos WHERE id = ?");
            $stmt->execute([$impuesto_id]);
            $impuesto = $stmt->fetch();
            
            $valor_impuesto = ($base_gravable * $impuesto['porcentaje']) / 100;
            
            $stmt = $pdo->prepare("INSERT INTO movimientos_impuestos (factura_id, impuesto_id, base_gravable, valor_impuesto, fecha_movimiento, tipo_movimiento) 
                                  VALUES (?, ?, ?, ?, NOW(), ?)");
            $stmt->execute([$factura_id, $impuesto_id, $base_gravable, $valor_impuesto, $tipo_movimiento]);
            
            $response['data'] = ['movimiento_id' => $pdo->lastInsertId(), 'valor_impuesto' => $valor_impuesto];
            $response['success'] = true;
            break;
        
        // ============ LISTAR MOVIMIENTOS POR PERÍODO ============
        case 'listarMovimientos':
            $fecha_desde = $_GET['fecha_desde'] ?? date('Y-01-01');
            $fecha_hasta = $_GET['fecha_hasta'] ?? date('Y-m-d');
            $tipo = $_GET['tipo'] ?? null;
            
            $sql = "SELECT 
                        mi.*, 
                        i.nombre as impuesto_nombre,
                        i.tipo as impuesto_tipo,
                        i.porcentaje
                    FROM movimientos_impuestos mi
                    JOIN impuestos i ON mi.impuesto_id = i.id
                    WHERE mi.fecha_movimiento BETWEEN ? AND ?";
            
            $params = [$fecha_desde, $fecha_hasta];
            
            if ($tipo) {
                $sql .= " AND i.tipo = ?";
                $params[] = $tipo;
            }
            
            $sql .= " ORDER BY mi.fecha_movimiento DESC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;
        
        // ============ GENERAR DECLARATIVA FISCAL ============
        case 'generarDeclarativa':
            $periodo = $_POST['periodo'] ?? 'Mensual';
            $mes = $_POST['mes'] ?? date('n');
            $anio = $_POST['anio'] ?? date('Y');
            
            // Calcular totales
            $fecha_desde = "$anio-$mes-01";
            $fecha_hasta = date('Y-m-t', strtotime($fecha_desde));
            
            $sql = "SELECT 
                        i.tipo,
                        SUM(mi.base_gravable) as base_total,
                        SUM(mi.valor_impuesto) as impuesto_total
                    FROM movimientos_impuestos mi
                    JOIN impuestos i ON mi.impuesto_id = i.id
                    WHERE mi.fecha_movimiento BETWEEN ? AND ?
                    GROUP BY i.tipo";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$fecha_desde, $fecha_hasta]);
            $totales = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $total_ventas = 0;
            $iva_generado = 0;
            $iva_descontable = 0;
            
            foreach ($totales as $total) {
                if ($total['tipo'] === 'IVA') {
                    $total_ventas += $total['base_total'];
                    $iva_generado += $total['impuesto_total'];
                }
            }
            
            $iva_a_pagar = $iva_generado - $iva_descontable;
            
            $stmt = $pdo->prepare("INSERT INTO declarativas (periodo, mes_inicio, mes_fin, anio, total_ventas, iva_generado, iva_descontable, iva_a_pagar, estado) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Borrador')");
            $stmt->execute([$periodo, $mes, $mes, $anio, $total_ventas, $iva_generado, $iva_descontable, $iva_a_pagar]);
            
            $declarativa_id = $pdo->lastInsertId();
            logAuditoria('declarativas', $declarativa_id, 'INSERT', [], ['periodo' => $periodo, 'mes' => $mes, 'anio' => $anio]);
            
            $response['data'] = [
                'declarativa_id' => $declarativa_id,
                'total_ventas' => $total_ventas,
                'iva_generado' => $iva_generado,
                'iva_a_pagar' => $iva_a_pagar
            ];
            $response['success'] = true;
            break;
        
        // ============ LISTAR DECLARATIVAS ============
        case 'listarDeclarativas':
            $sql = "SELECT * FROM declarativas ORDER BY anio DESC, mes_fin DESC";
            $stmt = $pdo->query($sql);
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;
        
        // ============ PRESENTAR DECLARATIVA ============
        case 'presentarDeclarativa':
            requireRole(['Administrador']);
            
            $id = $_POST['id'] ?? null;
            if (!$id) throw new Exception('ID de declarativa requerido');
            
            $stmt = $pdo->prepare("UPDATE declarativas SET estado = 'Presentada', fecha_presentacion = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            
            logAuditoria('declarativas', $id, 'UPDATE', ['estado' => 'Borrador'], ['estado' => 'Presentada']);
            
            $response['success'] = true;
            $response['data'] = ['mensaje' => 'Declarativa presentada'];
            break;
        
        // ============ CALCULAR IMPUESTO ============
        case 'calcular':
            $base = $_POST['base'] ?? 0;
            $impuesto_id = $_POST['impuesto_id'] ?? null;
            
            if (!$impuesto_id) throw new Exception('Impuesto requerido');
            
            $stmt = $pdo->prepare("SELECT porcentaje FROM impuestos WHERE id = ?");
            $stmt->execute([$impuesto_id]);
            $impuesto = $stmt->fetch();
            
            $valor = ($base * $impuesto['porcentaje']) / 100;
            $total = $base + $valor;
            
            $response['data'] = [
                'base' => $base,
                'porcentaje' => $impuesto['porcentaje'],
                'valor_impuesto' => $valor,
                'total' => $total
            ];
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
