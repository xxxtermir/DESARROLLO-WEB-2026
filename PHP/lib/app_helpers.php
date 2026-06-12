<?php
function jsonInput(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }

    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function jsonResponse(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function getConfigValue(PDO $pdo, string $clave, $default = null)
{
    $stmt = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = ? LIMIT 1");
    $stmt->execute([$clave]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? $row['valor'] : $default;
}

function upsertConfigValue(PDO $pdo, string $clave, ?string $valor, string $tipo = 'string', string $descripcion = ''): void
{
    $stmt = $pdo->prepare("
        INSERT INTO configuracion (clave, valor, tipo, descripcion)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE valor = VALUES(valor), tipo = VALUES(tipo), descripcion = VALUES(descripcion)
    ");
    $stmt->execute([$clave, $valor, $tipo, $descripcion]);
}

function logSystemEvent(PDO $pdo, string $tabla, $registroId, string $operacion, $previos = null, $nuevos = null): void
{
    try {
        $stmt = $pdo->prepare("
            INSERT INTO auditoria
            (id_usuario, tabla, registro_id, operacion, valores_previos, valores_nuevos, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_SESSION['user_id'] ?? null,
            $tabla,
            $registroId,
            $operacion,
            $previos !== null ? json_encode($previos, JSON_UNESCAPED_UNICODE) : null,
            $nuevos !== null ? json_encode($nuevos, JSON_UNESCAPED_UNICODE) : null,
            $_SERVER['REMOTE_ADDR'] ?? '',
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
        ]);
    } catch (Throwable $e) {
        // La auditoria no debe romper el flujo principal.
    }
}
?>
