<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost, http://127.0.0.1');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

session_start();
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/permisos.php';

// Proteger endpoint
requireAdmin();

$method = $_SERVER['REQUEST_METHOD'];

try {
  if ($method === 'GET') {
    // Listar planes
    $sql = "SELECT * FROM planes WHERE activo = 1 ORDER BY orden ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $planes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($planes as &$plan) {
      if (is_string($plan['funcionalidades'])) {
        $plan['funcionalidades'] = json_decode($plan['funcionalidades'], true);
      }
    }
    
    echo json_encode(['ok' => true, 'data' => $planes]);
  }
  
  elseif ($method === 'POST') {
    // Crear plan
    $data = json_decode(file_get_contents('php://input'), true);
    $nombre = $data['nombre'] ?? '';
    $descripcion = $data['descripcion'] ?? '';
    $precio_mes = floatval($data['precio_mes'] ?? 0);
    $precio_ano = floatval($data['precio_ano'] ?? 0);
    $funcionalidades = json_encode($data['funcionalidades'] ?? []);
    
    $sql = "INSERT INTO planes (nombre, descripcion, precio_mes, precio_ano, funcionalidades, activo) 
            VALUES (?, ?, ?, ?, ?, 1)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$nombre, $descripcion, $precio_mes, $precio_ano, $funcionalidades]);
    
    echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId()]);
  }
  
  elseif ($method === 'PUT') {
    // Actualizar plan
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? 0);
    $nombre = $data['nombre'] ?? '';
    $precio_mes = floatval($data['precio_mes'] ?? 0);
    $precio_ano = floatval($data['precio_ano'] ?? 0);
    $funcionalidades = json_encode($data['funcionalidades'] ?? []);
    
    $sql = "UPDATE planes SET nombre = ?, precio_mes = ?, precio_ano = ?, funcionalidades = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$nombre, $precio_mes, $precio_ano, $funcionalidades, $id]);
    
    echo json_encode(['ok' => true]);
  }
  
  elseif ($method === 'DELETE') {
    // Eliminar plan (marcar inactivo)
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? 0);
    
    $sql = "UPDATE planes SET activo = 0 WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    
    echo json_encode(['ok' => true]);
  }
  
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
