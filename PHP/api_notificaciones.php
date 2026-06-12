<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

$allowedOrigins = ['http://localhost', 'http://127.0.0.1'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowedOrigins, true)) {
  header('Access-Control-Allow-Origin: ' . $origin);
  header('Vary: Origin');
}

session_start();
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/permisos.php';

// Proteger endpoint
requireAuth();

$method = $_SERVER['REQUEST_METHOD'];

try {
  if ($method === 'GET') {
    // Obtener notificaciones del usuario actual
    $id_usuario = $_SESSION['user_id'];
    $limite = $_GET['limit'] ?? 10;
    
    $sql = "SELECT * FROM notificaciones 
            WHERE id_usuario = ? 
            ORDER BY created_at DESC 
            LIMIT ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_usuario, intval($limite)]);
    $notificaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Contar no leídas
    $sql_unread = "SELECT COUNT(*) as total FROM notificaciones WHERE id_usuario = ? AND leida = 0";
    $stmt_unread = $pdo->prepare($sql_unread);
    $stmt_unread->execute([$id_usuario]);
    $unread = $stmt_unread->fetch(PDO::FETCH_ASSOC)['total'];
    
    echo json_encode(['ok' => true, 'data' => $notificaciones, 'unread_count' => $unread]);
  }
  
  elseif ($method === 'POST') {
    // Crear notificación (para admin/sistema)
    requireAdmin();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id_usuario = intval($data['id_usuario'] ?? 0);
    $titulo = $data['titulo'] ?? '';
    $mensaje = $data['mensaje'] ?? '';
    $tipo = $data['tipo'] ?? 'Información';
    $url_accion = $data['url_accion'] ?? null;
    
    $sql = "INSERT INTO notificaciones (id_usuario, titulo, mensaje, tipo, url_accion, leida)
            VALUES (?, ?, ?, ?, ?, 0)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_usuario, $titulo, $mensaje, $tipo, $url_accion]);
    
    echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId()]);
  }
  
  elseif ($method === 'PUT') {
    // Marcar como leída
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? 0);
    
    $sql = "UPDATE notificaciones SET leida = 1 WHERE id = ? AND id_usuario = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id, $_SESSION['user_id']]);
    
    echo json_encode(['ok' => true]);
  }
  
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
