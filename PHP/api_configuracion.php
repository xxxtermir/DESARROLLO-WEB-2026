<?php
/**
 * API: Configuración del Sistema
 * Endpoints: get, update, getAll
 */

header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/permisos.php';

// Solo Administrador puede acceder configuración
requireAdmin();

$action = $_GET['action'] ?? 'getAll';

try {
    switch ($action) {
        case 'getAll':
            getAllConfig();
            break;
        case 'get':
            getConfig();
            break;
        case 'update':
            updateConfig();
            break;
        case 'getDIAN':
            getDIANConfig();
            break;
        case 'updateDIAN':
            updateDIANConfig();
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

function getAllConfig() {
    global $pdo;
    
    $query = "SELECT clave, valor, tipo, descripcion FROM configuracion ORDER BY clave";
    $result = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
    
    // Convertir a objeto asociativo por clave
    $config = [];
    foreach ($result as $row) {
        $config[$row['clave']] = [
            'valor' => castValue($row['valor'], $row['tipo']),
            'tipo' => $row['tipo'],
            'descripcion' => $row['descripcion']
        ];
    }
    
    echo json_encode($config);
}

function getConfig() {
    global $pdo;
    
    $clave = $_GET['clave'] ?? null;
    
    if (!$clave) {
        throw new Exception('clave es requerido');
    }
    
    $stmt = $pdo->prepare("SELECT valor, tipo FROM configuracion WHERE clave = ?");
    $stmt->execute([$clave]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$result) {
        echo json_encode(['valor' => null]);
        return;
    }
    
    echo json_encode([
        'valor' => castValue($result['valor'], $result['tipo'])
    ]);
}

function updateConfig() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    $clave = $data['clave'] ?? null;
    $valor = $data['valor'] ?? null;
    
    if (!$clave) {
        throw new Exception('clave es requerido');
    }
    
    // Verificar que existe
    $stmt = $pdo->prepare("SELECT id FROM configuracion WHERE clave = ?");
    $stmt->execute([$clave]);
    if (!$stmt->fetch()) {
        throw new Exception('Configuración no existe');
    }
    
    // Actualizar
    $stmt = $pdo->prepare("UPDATE configuracion SET valor = ? WHERE clave = ?");
    $result = $stmt->execute([$valor, $clave]);
    
    echo json_encode(['ok' => $result]);
}

function getDIANConfig() {
    global $pdo;
    
    $query = "SELECT clave, valor, tipo FROM configuracion WHERE clave LIKE 'dian_%'";
    $result = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
    
    $config = [];
    foreach ($result as $row) {
        $config[$row['clave']] = castValue($row['valor'], $row['tipo']);
    }
    
    echo json_encode($config);
}

function updateDIANConfig() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    foreach ($data as $clave => $valor) {
        if (strpos($clave, 'dian_') === 0) {
            $stmt = $pdo->prepare("UPDATE configuracion SET valor = ? WHERE clave = ?");
            $stmt->execute([$valor, $clave]);
        }
    }
    
    echo json_encode(['ok' => true]);
}

// ============ HELPERS ============

function castValue($valor, $tipo) {
    if ($valor === null) return null;
    
    switch ($tipo) {
        case 'number':
            return (float) $valor;
        case 'boolean':
            return $valor === 'true' || $valor === '1' || $valor === true;
        case 'json':
            return json_decode($valor, true);
        default:
            return $valor;
    }
}
?>
