<?php
// ── Autenticación InvorixTech ─────────────────────────────────────────
error_reporting(0);
ini_set('display_errors', 0);
session_start();
header('Content-Type: application/json');

// Restrict CORS to same origin only (localhost / XAMPP)
$allowed = ['http://localhost', 'http://127.0.0.1'];
$origin  = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowed, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require_once __DIR__ . '/conexion.php';

$action = $_GET['action'] ?? 'login';

// ── Logout ────────────────────────────────────────────────────────
if ($action === 'logout') {
    session_destroy();
    echo json_encode(['ok' => true]);
    exit;
}

// ── Verificar sesión activa ────────────────────────────────────────
if ($action === 'check') {
    echo json_encode([
        'ok'     => isset($_SESSION['user_id']),
        'nombre' => $_SESSION['nombre'] ?? '',
        'rol'    => $_SESSION['rol']    ?? '',
    ]);
    exit;
}

// ── Login ─────────────────────────────────────────────────────────
$data     = json_decode(file_get_contents('php://input'), true) ?? [];
$username = trim($data['usuario'] ?? '');
$password = $data['password']  ?? '';

if (!$username || !$password) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Usuario y contraseña requeridos']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT u.*, r.nombre AS rol_nombre
    FROM   usuarios u
    LEFT JOIN roles r ON u.id_rol = r.id
    WHERE  u.username = ? AND u.estado = 'Activo'
    LIMIT  1
");
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Usuario o contraseña incorrectos']);
    exit;
}

// Actualizar último acceso
$pdo->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?")
    ->execute([$user['id']]);

$_SESSION['user_id']  = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['nombre']   = $user['nombre'];
$_SESSION['rol']      = $user['rol_nombre'];

echo json_encode([
    'ok'     => true,
    'nombre' => $user['nombre'],
    'rol'    => $user['rol_nombre'],
]);
