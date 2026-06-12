<?php
/**
 * API_REPORTES_CONTABLES.PHP
 * Reportes: Mayor, Balance General, Estado de Resultados, Flujo de Caja
 */

header('Content-Type: application/json; charset=utf-8');
session_start();
require_once 'conexion.php';
require_once 'permisos.php';

requireAuth();
requireRole(['Administrador', 'Contador', 'Auditor']);

$action = $_GET['action'] ?? $_POST['action'] ?? null;
$response = ['success' => false, 'data' => null, 'error' => null];

try {
    switch ($action) {
        // ============ LIBRO MAYOR ============
        case 'libor_mayor':
            $fecha_desde = $_GET['fecha_desde'] ?? date('Y-01-01');
            $fecha_hasta = $_GET['fecha_hasta'] ?? date('Y-m-d');
            $cuenta_id = $_GET['cuenta_id'] ?? null;
            
            $sql = "SELECT 
                        pc.id, pc.codigo, pc.nombre, pc.tipo_cuenta,
                        DATE(a.fecha_asiento) as fecha,
                        ad.debito, ad.credito,
                        ad.descripcion, ad.referencia,
                        @saldo := IFNULL(@saldo, 0) + IFNULL(ad.debito, 0) - IFNULL(ad.credito, 0) as saldo_acumulado
                    FROM asientos a
                    JOIN asientos_detalles ad ON a.id = ad.asiento_id
                    JOIN plan_cuentas pc ON ad.cuenta_id = pc.id
                    WHERE a.fecha_asiento BETWEEN ? AND ?
                    AND a.estado = 'Contabilizado'";
            
            $params = [$fecha_desde, $fecha_hasta];
            
            if ($cuenta_id) {
                $sql .= " AND ad.cuenta_id = ?";
                $params[] = $cuenta_id;
            }
            
            $sql .= " ORDER BY pc.id, a.fecha_asiento, ad.id";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $movimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Agrupar por cuenta
            $mayor = [];
            foreach ($movimientos as $mov) {
                $cta_id = $mov['id'];
                if (!isset($mayor[$cta_id])) {
                    $mayor[$cta_id] = [
                        'codigo' => $mov['codigo'],
                        'nombre' => $mov['nombre'],
                        'tipo_cuenta' => $mov['tipo_cuenta'],
                        'movimientos' => [],
                        'totales' => ['debito' => 0, 'credito' => 0]
                    ];
                }
                
                $mayor[$cta_id]['movimientos'][] = $mov;
                $mayor[$cta_id]['totales']['debito'] += $mov['debito'];
                $mayor[$cta_id]['totales']['credito'] += $mov['credito'];
            }
            
            $response['data'] = $mayor;
            $response['success'] = true;
            break;
        
        // ============ BALANCE GENERAL ============
        case 'balance_general':
            $fecha = $_GET['fecha'] ?? date('Y-m-d');
            
            // Saldos finales de todas las cuentas de balance
            $sql = "SELECT 
                        pc.id,
                        pc.codigo,
                        pc.nombre,
                        pc.tipo_cuenta,
                        pc.naturaleza,
                        COALESCE(pc.saldo_actual, 0) as saldo
                    FROM plan_cuentas pc
                    WHERE pc.tipo_cuenta IN ('Activo', 'Pasivo', 'Patrimonio')
                    AND pc.activa = 1
                    ORDER BY pc.tipo_cuenta, pc.codigo";
            
            $stmt = $pdo->query($sql);
            $cuentas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Estructurar balance
            $balance = [
                'fecha' => $fecha,
                'activo' => ['corriente' => [], 'no_corriente' => [], 'total' => 0],
                'pasivo' => ['corriente' => [], 'no_corriente' => [], 'total' => 0],
                'patrimonio' => ['total' => 0],
                'pasivo_patrimonio_total' => 0
            ];
            
            foreach ($cuentas as $cuenta) {
                $saldo = (float) $cuenta['saldo'];
                
                if ($cuenta['tipo_cuenta'] === 'Activo') {
                    if (in_array(substr($cuenta['codigo'], 0, 2), ['11'])) {
                        $balance['activo']['corriente'][] = $cuenta;
                        $balance['activo']['total'] += $saldo;
                    } else {
                        $balance['activo']['no_corriente'][] = $cuenta;
                        $balance['activo']['total'] += $saldo;
                    }
                } elseif ($cuenta['tipo_cuenta'] === 'Pasivo') {
                    if (in_array(substr($cuenta['codigo'], 0, 2), ['21'])) {
                        $balance['pasivo']['corriente'][] = $cuenta;
                        $balance['pasivo']['total'] += $saldo;
                    } else {
                        $balance['pasivo']['no_corriente'][] = $cuenta;
                        $balance['pasivo']['total'] += $saldo;
                    }
                } elseif ($cuenta['tipo_cuenta'] === 'Patrimonio') {
                    $balance['patrimonio']['total'] += $saldo;
                }
            }
            
            $balance['pasivo_patrimonio_total'] = $balance['pasivo']['total'] + $balance['patrimonio']['total'];
            
            $response['data'] = $balance;
            $response['success'] = true;
            break;
        
        // ============ ESTADO DE RESULTADOS ============
        case 'estado_resultados':
            $fecha_desde = $_GET['fecha_desde'] ?? date('Y-01-01');
            $fecha_hasta = $_GET['fecha_hasta'] ?? date('Y-12-31');
            
            $sql = "SELECT 
                        pc.tipo_cuenta,
                        pc.codigo,
                        pc.nombre,
                        COALESCE(SUM(CASE WHEN ad.debito > 0 THEN ad.debito ELSE 0 END), 0) as debito,
                        COALESCE(SUM(CASE WHEN ad.credito > 0 THEN ad.credito ELSE 0 END), 0) as credito
                    FROM asientos a
                    JOIN asientos_detalles ad ON a.id = ad.asiento_id
                    JOIN plan_cuentas pc ON ad.cuenta_id = pc.id
                    WHERE a.fecha_asiento BETWEEN ? AND ?
                    AND a.estado = 'Contabilizado'
                    AND pc.tipo_cuenta IN ('Ingreso', 'Egreso', 'Costo')
                    GROUP BY pc.id, pc.tipo_cuenta, pc.codigo, pc.nombre
                    ORDER BY pc.tipo_cuenta, pc.codigo";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$fecha_desde, $fecha_hasta]);
            $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Calcular totales
            $estado = [
                'periodo' => "$fecha_desde a $fecha_hasta",
                'ingresos' => [],
                'total_ingresos' => 0,
                'costos' => [],
                'total_costos' => 0,
                'gastos' => [],
                'total_gastos' => 0
            ];
            
            foreach ($resultados as $resultado) {
                $valor = $resultado['credito'] - $resultado['debito'];
                
                if ($resultado['tipo_cuenta'] === 'Ingreso') {
                    $estado['ingresos'][] = [...$resultado, 'valor' => $valor];
                    $estado['total_ingresos'] += $valor;
                } elseif ($resultado['tipo_cuenta'] === 'Costo') {
                    $estado['costos'][] = [...$resultado, 'valor' => $valor];
                    $estado['total_costos'] += $valor;
                } elseif ($resultado['tipo_cuenta'] === 'Egreso') {
                    $estado['gastos'][] = [...$resultado, 'valor' => $valor];
                    $estado['total_gastos'] += $valor;
                }
            }
            
            $estado['utilidad_bruta'] = $estado['total_ingresos'] - $estado['total_costos'];
            $estado['utilidad_operacional'] = $estado['utilidad_bruta'] - $estado['total_gastos'];
            
            $response['data'] = $estado;
            $response['success'] = true;
            break;
        
        // ============ SALDOS DE PRUEBA ============
        case 'saldos_prueba':
            $fecha = $_GET['fecha'] ?? date('Y-m-d');
            
            $sql = "SELECT 
                        pc.codigo,
                        pc.nombre,
                        pc.naturaleza,
                        COALESCE(pc.saldo_actual, 0) as saldo,
                        CASE 
                            WHEN pc.naturaleza = 'Débito' THEN COALESCE(pc.saldo_actual, 0)
                            ELSE 0
                        END as debito,
                        CASE 
                            WHEN pc.naturaleza = 'Crédito' THEN COALESCE(pc.saldo_actual, 0)
                            ELSE 0
                        END as credito
                    FROM plan_cuentas pc
                    WHERE pc.activa = 1
                    AND pc.saldo_actual != 0
                    ORDER BY pc.codigo";
            
            $stmt = $pdo->query($sql);
            $cuentas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $total_debito = array_sum(array_column($cuentas, 'debito'));
            $total_credito = array_sum(array_column($cuentas, 'credito'));
            
            $response['data'] = [
                'fecha' => $fecha,
                'cuentas' => $cuentas,
                'total_debito' => $total_debito,
                'total_credito' => $total_credito,
                'balanceado' => abs($total_debito - $total_credito) < 0.01
            ];
            $response['success'] = true;
            break;
        
        case 'resumen_cuentas':
            $tipo = $_GET['tipo'] ?? null;
            
            $sql = "SELECT 
                        codigo,
                        nombre,
                        tipo_cuenta,
                        saldo_actual,
                        COUNT(*) as num_movimientos
                    FROM plan_cuentas
                    WHERE activa = 1";
            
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
        
        default:
            throw new Exception("Acción no reconocida: $action");
    }
    
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
    http_response_code(400);
}

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>
