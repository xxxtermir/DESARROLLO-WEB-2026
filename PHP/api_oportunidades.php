<?php
/**
 * API: CRM - Oportunidades
 * Endpoints: list, create, update, delete, getSeguimientos, addSeguimiento
 */

header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/permisos.php';

// Todos necesitan autenticación
requireAuth();

$action = $_GET['action'] ?? 'list';

try {
    switch ($action) {
        case 'list':
            listOportunidades();
            break;
        case 'create':
            requireRole(['Administrador', 'Cajero']);
            createOportunidad();
            break;
        case 'update':
            requireRole(['Administrador', 'Cajero']);
            updateOportunidad();
            break;
        case 'delete':
            requireRole(['Administrador', 'Cajero']);
            deleteOportunidad();
            break;
        case 'getSeguimientos':
            getSeguimientos();
            break;
        case 'addSeguimiento':
            requireRole(['Administrador', 'Cajero']);
            addSeguimiento();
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

function listOportunidades() {
    global $pdo;
    
    $query = "SELECT id, nombre, id_cliente, valor_estimado, probabilidad, etapa, prioridad, descripcion, fecha_cierre, created_at 
              FROM oportunidades 
              WHERE estado = 'Activa' 
              ORDER BY updated_at DESC";
    
    $result = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($result);
}

function createOportunidad() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $stmt = $pdo->prepare("
        INSERT INTO oportunidades 
        (nombre, id_cliente, id_usuario, valor_estimado, probabilidad, etapa, prioridad, descripcion, fecha_cierre, estado)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Activa')
    ");
    
    $result = $stmt->execute([
        $data['nombre'] ?? '',
        $data['id_cliente'] ?? null,
        $_SESSION['user_id'],
        $data['valor_estimado'] ?? 0,
        $data['probabilidad'] ?? 50,
        $data['etapa'] ?? 'Prospecto',
        $data['prioridad'] ?? 'Media',
        $data['descripcion'] ?? '',
        $data['fecha_cierre'] ?? null,
    ]);
    
    if ($result) {
        echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId()]);
    } else {
        throw new Exception('Error al crear oportunidad');
    }
}

function updateOportunidad() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $stmt = $pdo->prepare("
        UPDATE oportunidades 
        SET nombre = ?, id_cliente = ?, valor_estimado = ?, probabilidad = ?, 
            etapa = ?, prioridad = ?, descripcion = ?, fecha_cierre = ?
        WHERE id = ?
    ");
    
    $result = $stmt->execute([
        $data['nombre'] ?? '',
        $data['id_cliente'] ?? null,
        $data['valor_estimado'] ?? 0,
        $data['probabilidad'] ?? 50,
        $data['etapa'] ?? 'Prospecto',
        $data['prioridad'] ?? 'Media',
        $data['descripcion'] ?? '',
        $data['fecha_cierre'] ?? null,
        $data['id'] ?? null,
    ]);
    
    echo json_encode(['ok' => $result]);
}

function deleteOportunidad() {
    global $pdo;
    
    $id = $_GET['id'] ?? null;
    
    $stmt = $pdo->prepare("UPDATE oportunidades SET estado = 'Archivada' WHERE id = ?");
    $result = $stmt->execute([$id]);
    
    echo json_encode(['ok' => $result]);
}

function getSeguimientos() {
    global $pdo;
    
    $id_oportunidad = $_GET['id'] ?? null;
    
    $query = "SELECT id, tipo, descripcion, estado, created_at 
              FROM crm_seguimiento 
              WHERE id_oportunidad = ? 
              ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$id_oportunidad]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($result);
}

function addSeguimiento() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $stmt = $pdo->prepare("
        INSERT INTO crm_seguimiento 
        (id_oportunidad, id_usuario, tipo, descripcion, estado)
        VALUES (?, ?, ?, ?, 'Completado')
    ");
    
    $result = $stmt->execute([
        $data['id_oportunidad'] ?? null,
        $_SESSION['user_id'],
        $data['tipo'] ?? 'Nota',
        $data['descripcion'] ?? '',
    ]);
    
    echo json_encode(['ok' => $result]);
}
?>
