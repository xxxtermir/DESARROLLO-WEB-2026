<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost, http://127.0.0.1');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

session_start();
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/permisos.php';

// Proteger endpoint - Solo admin puede gestionar suscripciones
requireAdmin();

$method = $_SERVER['REQUEST_METHOD'];

try {
  if ($method === 'GET') {
    // Listar suscripciones de cliente
    $id_cliente = $_GET['id_cliente'] ?? null;
    
    if ($id_cliente) {
      $sql = "SELECT s.*, c.nombre as cliente_nombre, p.nombre as plan_nombre, p.precio_mes, p.precio_ano
              FROM suscripciones s
              JOIN clientes c ON s.id_cliente = c.id
              JOIN planes p ON s.id_plan = p.id
              WHERE s.id_cliente = ? AND s.estado != 'Cancelada'
              ORDER BY s.fecha_inicio DESC";
      $stmt = $pdo->prepare($sql);
      $stmt->execute([$id_cliente]);
    } else {
      // Listar todas
      $sql = "SELECT s.*, c.nombre as cliente_nombre, p.nombre as plan_nombre
              FROM suscripciones s
              JOIN clientes c ON s.id_cliente = c.id
              JOIN planes p ON s.id_plan = p.id
              WHERE s.estado != 'Cancelada'
              ORDER BY s.created_at DESC";
      $stmt = $pdo->prepare($sql);
      $stmt->execute();
    }
    
    $suscripciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['ok' => true, 'data' => $suscripciones]);
  }
  
  elseif ($method === 'POST') {
    // Crear suscripción
    $data = json_decode(file_get_contents('php://input'), true);
    $id_cliente = intval($data['id_cliente'] ?? 0);
    $id_plan = intval($data['id_plan'] ?? 0);
    $metodo_pago = $data['metodo_pago'] ?? 'Tarjeta';
    $valor_pagado = floatval($data['valor_pagado'] ?? 0);
    
    // Calcular fecha_fin basada en el plan (30 días por defecto)
    $fecha_inicio = date('Y-m-d');
    $fecha_fin = date('Y-m-d', strtotime('+30 days'));
    
    $sql = "INSERT INTO suscripciones (id_cliente, id_plan, fecha_inicio, fecha_fin, estado, metodo_pago, valor_pagado)
            VALUES (?, ?, ?, ?, 'Activa', ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_cliente, $id_plan, $fecha_inicio, $fecha_fin, $metodo_pago, $valor_pagado]);
    
    echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId()]);
  }
  
  elseif ($method === 'PUT') {
    // Actualizar suscripción
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? 0);
    $estado = $data['estado'] ?? 'Activa';
    
    $sql = "UPDATE suscripciones SET estado = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$estado, $id]);
    
    echo json_encode(['ok' => true]);
  }
  
  elseif ($method === 'DELETE') {
    // Cancelar suscripción
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? 0);
    
    $sql = "UPDATE suscripciones SET estado = 'Cancelada' WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    
    echo json_encode(['ok' => true]);
  }
  
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
