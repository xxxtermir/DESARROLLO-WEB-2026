<?php
/**
 * Debug Phase 1 Setup - Ver errores detallados
 */

require_once __DIR__ . '/conexion.php';

$sql_file = __DIR__ . '/../SQL/Invorixtech_Phase1.sql';
$sql_content = file_get_contents($sql_file);

// Dividir por punto y coma
$statements = array_filter(
    preg_split('/;[\r\n]+/', $sql_content),
    fn($s) => !empty(trim($s)) && !preg_match('/^\s*--/', trim($s))
);

echo count($statements) . " sentencias encontradas.\n\n";

$i = 0;
foreach ($statements as $stmt) {
    $stmt = trim($stmt);
    if (empty($stmt)) continue;
    
    $i++;
    $preview = substr($stmt, 0, 60);
    echo "[$i] Ejecutando: " . str_replace("\n", " ", $preview) . "...\n";
    
    try {
        $pdo->exec($stmt);
        echo "    ✅ OK\n";
    } catch (PDOException $e) {
        echo "    ❌ ERROR: " . $e->getMessage() . "\n";
    }
}

echo "\n✅ Proceso completado.\n";
?>
