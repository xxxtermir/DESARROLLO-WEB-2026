<?php
if (!function_exists('logAuditoria')) {
    function logAuditoria($tabla, $registro_id, $operacion, $valores_previos = null, $valores_nuevos = null) {
        global $pdo;

        try {
            $stmt = $pdo->prepare("
                INSERT INTO auditoria
                (id_usuario, tabla, registro_id, operacion, valores_previos, valores_nuevos, ip_address, user_agent)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            return $stmt->execute([
                $_SESSION['user_id'] ?? null,
                $tabla,
                $registro_id,
                $operacion,
                $valores_previos ? json_encode($valores_previos, JSON_UNESCAPED_UNICODE) : null,
                $valores_nuevos ? json_encode($valores_nuevos, JSON_UNESCAPED_UNICODE) : null,
                $_SERVER['REMOTE_ADDR'] ?? '',
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)
            ]);
        } catch (Throwable $e) {
            return false;
        }
    }
}
?>
