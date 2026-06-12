<?php
/**
 * API: Auditoría - Log de todos los cambios del sistema
 * Endpoints: list, getByUser, getByTable
 */

header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/permisos.php';

// Solo Administrador y Auditor pueden ver auditoría
requireRole(['Administrador', 'Auditor']);

$action = $_GET['action'] ?? 'list';

try {
    switch ($action) {
        case 'list':
            listAuditoria();
            break;
        case 'getByUser':
            getAuditoriaByUser();
            break;
        case 'getByTable':
            getAuditoriaByTable();
            break;
        case 'getByDate':
            getAuditoriaByDate();
            break;
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Action no válido']);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}

// ============ FUNCIONES ============

function listAuditoria() {
    global $pdo;
    
    $limit = $_GET['limit'] ?? 100;
    $offset = $_GET['offset'] ?? 0;
    
    $query = "SELECT a.id, a.id_usuario, u.nombre as usuario, a.tabla, a.registro_id, 
                     a.operacion, a.ip_address, a.timestamp 
              FROM auditoria a
              LEFT JOIN usuarios u ON a.id_usuario = u.id
              ORDER BY a.timestamp DESC
              LIMIT ? OFFSET ?";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$limit, $offset]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($result);
}

function getAuditoriaByUser() {
    global $pdo;
    
    $id_usuario = $_GET['user_id'] ?? null;
    $limit = $_GET['limit'] ?? 50;
    
    if (!$id_usuario) {
        throw new Exception('user_id es requerido');
    }
    
    $query = "SELECT a.id, a.tabla, a.registro_id, a.operacion, a.ip_address, a.timestamp 
              FROM auditoria a
              WHERE a.id_usuario = ?
              ORDER BY a.timestamp DESC
              LIMIT ?";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$id_usuario, $limit]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($result);
}

function getAuditoriaByTable() {
    global $pdo;
    
    $tabla = $_GET['tabla'] ?? null;
    $limit = $_GET['limit'] ?? 50;
    
    if (!$tabla) {
        throw new Exception('tabla es requerido');
    }
    
    $query = "SELECT a.id, a.id_usuario, u.nombre as usuario, a.registro_id, 
                     a.operacion, a.ip_address, a.timestamp 
              FROM auditoria a
              LEFT JOIN usuarios u ON a.id_usuario = u.id
              WHERE a.tabla = ?
              ORDER BY a.timestamp DESC
              LIMIT ?";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$tabla, $limit]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($result);
}

function getAuditoriaByDate() {
    global $pdo;
    
    $fecha_desde = $_GET['desde'] ?? null;
    $fecha_hasta = $_GET['hasta'] ?? null;
    
    if (!$fecha_desde || !$fecha_hasta) {
        throw new Exception('desde y hasta son requeridos');
    }
    
    $query = "SELECT a.id, a.id_usuario, u.nombre as usuario, a.tabla, a.operacion, 
                     a.timestamp 
              FROM auditoria a
              LEFT JOIN usuarios u ON a.id_usuario = u.id
              WHERE DATE(a.timestamp) BETWEEN ? AND ?
              ORDER BY a.timestamp DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$fecha_desde, $fecha_hasta]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($result);
}

/**
 * Función auxiliar para registrar cambios (llamar desde otros APIs)
 */
function logAuditoria($tabla, $registro_id, $operacion, $valores_previos = null, $valores_nuevos = null) {
    global $pdo;
    
    $id_usuario = $_SESSION['user_id'] ?? null;
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
    
    $stmt = $pdo->prepare("
        INSERT INTO auditoria 
        (id_usuario, tabla, registro_id, operacion, valores_previos, valores_nuevos, ip_address, user_agent)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    return $stmt->execute([
        $id_usuario,
        $tabla,
        $registro_id,
        $operacion,
        $valores_previos ? json_encode($valores_previos) : null,
        $valores_nuevos ? json_encode($valores_nuevos) : null,
        $ip_address,
        $user_agent
    ]);
}
?>
