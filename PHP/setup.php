!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>InvorixTech - Setup de Contraseñas</title>
  <style>
    body { font-family: sans-serif; max-width: 480px; margin: 60px auto; padding: 20px; }
    .ok  { color: #10b981; } .err { color: #ef4444; }
    h2   { color: #4f46e5; }
  </style>
</head>
<body>
<?php
// ── Script de configuración inicial (EJECUTAR UNA SOLA VEZ) ───────
// Acceder en: http://localhost/DESARROLLO-WEB-2026-1-PROYECTO/PHP/setup.php
// ELIMINAR este archivo después de ejecutarlo.

require_once __DIR__ . '/conexion.php';

$credentials = [
    'admin'    => 'admin123',
    'ljimenez' => 'cajero123',
    'rgomez'   => 'inv123',
    'cvega'    => 'cajero123',
    'mleon'    => 'auditor123',
    'dpardo'   => 'cajero123',
];

echo '<h2>InvorixTech — Setup inicial de contraseñas</h2>';

$ok    = 0;
$error = 0;

foreach ($credentials as $username => $plain) {
    $hash = password_hash($plain, PASSWORD_DEFAULT);
    try {
        $stmt = $pdo->prepare("UPDATE usuarios SET password_hash = ? WHERE username = ?");
        $stmt->execute([$hash, $username]);
        if ($stmt->rowCount() > 0) {
            echo "<p class='ok'>✅ <strong>$username</strong> → contraseña configurada</p>";
            $ok++;
        } else {
            echo "<p class='err'>⚠️ <strong>$username</strong> → usuario no encontrado en la BD</p>";
            $error++;
        }
    } catch (PDOException $e) {
        echo "<p class='err'>❌ <strong>$username</strong> → error: " . htmlspecialchars($e->getMessage()) . "</p>";
        $error++;
    }
}

echo "<hr>";
echo "<p><strong>Resultado: $ok usuarios configurados, $error errores.</strong></p>";
if ($ok > 0) {
    echo "<p style='color:#ef4444'><strong>⚠️ ELIMINA o renombra este archivo (setup.php) por seguridad.</strong></p>";
    echo "<p>Puedes iniciar sesión con: <code>admin / admin123</code></p>";
}
?>
</body>
</html>
