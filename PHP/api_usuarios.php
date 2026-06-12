<?php
// ── API Usuarios ──────────────────────────────────────────────────
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/permisos.php';
requireAdmin(); // Solo Administrador puede gestionar usuarios

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {

    case 'GET':
        if ($id) {
            $stmt = $pdo->prepare("
                SELECT u.id, u.nombre, u.username, u.email, u.id_rol, u.estado, u.ultimo_acceso,
                       r.nombre AS rol
                FROM   usuarios u LEFT JOIN roles r ON u.id_rol = r.id
                WHERE  u.id = ?
            ");
            $stmt->execute([$id]);
            echo json_encode($stmt->fetch() ?: null);
        } else {
            $stmt = $pdo->query("
                SELECT u.id, u.nombre, u.username, u.email, u.id_rol, u.estado, u.ultimo_acceso,
                       r.nombre AS rol
                FROM   usuarios u LEFT JOIN roles r ON u.id_rol = r.id
                ORDER  BY u.id
            ");
            echo json_encode($stmt->fetchAll());
        }
        break;

    case 'POST':
        $d = json_decode(file_get_contents('php://input'), true);
        if (!$d || empty($d['nombre']) || empty($d['username']) || empty($d['password'])) {
            http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'Nombre, usuario y contraseña requeridos']); exit;
        }
        // Verificar username único
        $check = $pdo->prepare("SELECT id FROM usuarios WHERE username = ?");
        $check->execute([$d['username']]);
        if ($check->fetch()) {
            http_response_code(409); echo json_encode(['ok'=>false,'msg'=>'El nombre de usuario ya existe']); exit;
        }
        $hash = password_hash($d['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("
            INSERT INTO usuarios (nombre, username, email, password_hash, id_rol, estado)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $d['nombre'],
            $d['username'],
            $d['email']   ?? '',
            $hash,
            $d['id_rol']  ?? 1,
            $d['estado']  ?? 'Activo',
        ]);
        echo json_encode(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
        break;

    case 'PUT':
        if (!$id) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID requerido']); exit; }
        $d = json_decode(file_get_contents('php://input'), true);

        if (!empty($d['password'])) {
            // Actualizar con nueva contraseña
            $hash = password_hash($d['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                UPDATE usuarios SET nombre=?, email=?, id_rol=?, estado=?, password_hash=? WHERE id=?
            ");
            $stmt->execute([$d['nombre'], $d['email']??'', $d['id_rol']??1, $d['estado']??'Activo', $hash, $id]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE usuarios SET nombre=?, email=?, id_rol=?, estado=? WHERE id=?
            ");
            $stmt->execute([$d['nombre'], $d['email']??'', $d['id_rol']??1, $d['estado']??'Activo', $id]);
        }
        echo json_encode(['ok' => true]);
        break;

    case 'DELETE':
        if (!$id) { http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'ID requerido']); exit; }
        // Proteger al admin principal
        $check = $pdo->prepare("SELECT username FROM usuarios WHERE id = ?");
        $check->execute([$id]);
        $usr = $check->fetch();
        if ($usr && $usr['username'] === 'admin') {
            http_response_code(403); echo json_encode(['ok'=>false,'msg'=>'No se puede eliminar el administrador principal']); exit;
        }
        $pdo->prepare("UPDATE usuarios SET estado='Inactivo' WHERE id=?")->execute([$id]);
        echo json_encode(['ok' => true]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
}
