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
requireAuth();

$method = $_SERVER['REQUEST_METHOD'];

try {
  if ($method === 'GET') {
    // Listar seguimiento de una oportunidad
    $id_oportunidad = $_GET['id_oportunidad'] ?? null;
    
    if ($id_oportunidad) {
      $sql = "SELECT cs.*, u.nombre as usuario_nombre
              FROM crm_seguimiento cs
              JOIN usuarios u ON cs.id_usuario = u.id
              WHERE cs.id_oportunidad = ?
              ORDER BY cs.created_at DESC";
      $stmt = $pdo->prepare($sql);
      $stmt->execute([intval($id_oportunidad)]);
      $seguimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);
      
      echo json_encode(['ok' => true, 'data' => $seguimientos]);
    } else {
      http_response_code(400);
      echo json_encode(['ok' => false, 'error' => 'id_oportunidad required']);
    }
  }
  
  elseif ($method === 'POST') {
    // Crear seguimiento
    $data = json_decode(file_get_contents('php://input'), true);
    $id_oportunidad = intval($data['id_oportunidad'] ?? 0);
    $tipo = $data['tipo'] ?? 'Nota';
    $descripcion = $data['descripcion'] ?? '';
    $fecha_proxima = $data['fecha_proxima'] ?? null;
    $id_usuario = $_SESSION['user_id'] ?? 1;
    
    $sql = "INSERT INTO crm_seguimiento (id_oportunidad, id_usuario, tipo, descripcion, fecha_proxima, estado)
            VALUES (?, ?, ?, ?, ?, 'Completado')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_oportunidad, $id_usuario, $tipo, $descripcion, $fecha_proxima]);
    
    echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId()]);
  }
  
  elseif ($method === 'PUT') {
    // Actualizar seguimiento
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? 0);
    $estado = $data['estado'] ?? 'Completado';
    
    $sql = "UPDATE crm_seguimiento SET estado = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$estado, $id]);
    
    echo json_encode(['ok' => true]);
  }
  
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
