<?php
/**
 * InvorixTech - Phase 1 Setup
 * Execute: http://localhost/DESARROLLO-WEB-2026-1-PROYECTO/PHP/setup_phase1.php
 */

require_once __DIR__ . '/conexion.php';

$sql_file = __DIR__ . '/../SQL/Invorixtech_Phase1_Clean.sql';

if (!file_exists($sql_file)) {
    die("<h2>❌ Error: archivo $sql_file no encontrado</h2>");
}

$sql_content = file_get_contents($sql_file);

// Split by semicolon, preserving statements with multiple lines
$statements = preg_split('/;[\r\n]+(?!.*?CREATE|ALTER)/', $sql_content);

$success = 0;
$errors = [];

echo "<h2>🔧 InvorixTech Phase 1 Setup</h2>";
echo "<pre>";

foreach ($statements as $stmt) {
    $stmt = trim($stmt);
    
    // Skip empty statements and comments
    if (empty($stmt) || preg_match('/^\s*--/', $stmt)) {
        continue;
    }
    
    // Extract first line for preview
    $lines = explode("\n", $stmt);
    $preview = trim($lines[0]);
    if (strlen($preview) > 70) {
        $preview = substr($preview, 0, 67) . "...";
    }
    
    try {
        $pdo->exec($stmt);
        echo "✅ $preview\n";
        $success++;
    } catch (PDOException $e) {
        $code = $e->getCode();
        $msg = $e->getMessage();
        
        // Ignorar errores comunes (tabla ya existe, columna duplicada)
        if (strpos($msg, '1050') !== false || strpos($msg, '1060') !== false || strpos($msg, '1061') !== false) {
            echo "⚠️  $preview (tabla/índice ya existe)\n";
        } else {
            echo "❌ $preview\n    ERROR: $msg\n";
            $errors[] = $msg;
        }
    }
}

echo "</pre>";
echo "<h3>✅ Resumen</h3>";
echo "<ul>";
echo "<li>Sentencias ejecutadas: <strong>$success</strong></li>";
echo "<li>Errores: <strong>" . count($errors) . "</strong></li>";
echo "</ul>";

// Verify tables were created
$check_tables = [
    'planes', 'suscripciones', 'auditoria', 
    'oportunidades', 'crm_seguimiento', 'crm_contactos',
    'notificaciones', 'configuracion', 'facturas_dian'
];

echo "<h3>📋 Tablas creadas</h3>";
echo "<table border='1' cellpadding='8'>";

foreach ($check_tables as $table) {
    try {
        $result = $pdo->query("SELECT COUNT(*) FROM $table");
        $count = $result->fetchColumn();
        echo "<tr><td>✅ $table</td><td>Registros: $count</td></tr>";
    } catch (Exception $e) {
        echo "<tr><td>❌ $table</td><td style='color:red;'>" . $e->getMessage() . "</td></tr>";
    }
}

echo "</table>";
echo "<h3>✅ Setup completado correctamente</h3>";
echo "<p><a href='../HTML/menu_admin.html'>← Volver al sistema</a></p>";
?>
