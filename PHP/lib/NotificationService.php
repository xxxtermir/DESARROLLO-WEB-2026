<?php
require_once __DIR__ . '/app_helpers.php';

class NotificationService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function enqueue(array $data): array
    {
        $channel = strtolower($data['channel'] ?? $data['canal'] ?? '');
        if (!in_array($channel, ['whatsapp', 'sms', 'push'], true)) {
            throw new Exception('Canal no soportado');
        }

        $recipient = trim($data['recipient'] ?? $data['destinatario'] ?? '');
        $message = trim($data['message'] ?? $data['mensaje'] ?? '');
        if (!$recipient || !$message) {
            throw new Exception('recipient y message son requeridos');
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO notificaciones_envios (canal, destinatario, mensaje, plantilla, estado, metadata)
            VALUES (?, ?, ?, ?, 'Pendiente', ?)
        ");
        $stmt->execute([
            $channel,
            $recipient,
            $message,
            $data['template'] ?? $data['plantilla'] ?? null,
            json_encode($data, JSON_UNESCAPED_UNICODE),
        ]);

        return ['id' => (int)$this->pdo->lastInsertId(), 'estado' => 'Pendiente'];
    }

    public function dispatchPending(int $limit = 20): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM notificaciones_envios WHERE estado = 'Pendiente' ORDER BY id ASC LIMIT ?");
        $stmt->execute([$limit]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $results = [];

        foreach ($rows as $row) {
            $results[] = $this->send($row);
        }

        return $results;
    }

    public function registerDevice(int $userId, array $data): array
    {
        $token = trim($data['device_token'] ?? '');
        if (!$token) {
            throw new Exception('device_token es requerido');
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO mobile_dispositivos (id_usuario, device_token, plataforma, ultimo_acceso)
            VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE plataforma = VALUES(plataforma), ultimo_acceso = NOW(), activo = 1
        ");
        $stmt->execute([$userId, $token, $data['platform'] ?? $data['plataforma'] ?? 'web']);
        return ['ok' => true];
    }

    private function send(array $row): array
    {
        $channel = $row['canal'];
        $response = ['message' => 'Proveedor no configurado'];
        $status = 'ConfiguracionPendiente';

        if ($channel === 'whatsapp') {
            [$status, $response] = $this->sendWhatsApp($row);
        } elseif ($channel === 'sms') {
            [$status, $response] = $this->sendSms($row);
        } elseif ($channel === 'push') {
            [$status, $response] = $this->sendPush($row);
        }

        $stmt = $this->pdo->prepare("
            UPDATE notificaciones_envios
            SET estado = ?, respuesta_proveedor = ?, intentos = intentos + 1,
                enviado_at = IF(? = 'Enviado', NOW(), enviado_at), updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$status, json_encode($response, JSON_UNESCAPED_UNICODE), $status, $row['id']]);

        return ['id' => (int)$row['id'], 'canal' => $channel, 'estado' => $status, 'respuesta' => $response];
    }

    private function sendWhatsApp(array $row): array
    {
        $token = getConfigValue($this->pdo, 'whatsapp_token', '');
        $phoneId = getConfigValue($this->pdo, 'whatsapp_phone_number_id', '');
        if (!$token || !$phoneId) {
            return ['ConfiguracionPendiente', ['message' => 'Configura whatsapp_token y whatsapp_phone_number_id']];
        }

        $url = "https://graph.facebook.com/v20.0/$phoneId/messages";
        return $this->postJson($url, $token, [
            'messaging_product' => 'whatsapp',
            'to' => preg_replace('/\D+/', '', $row['destinatario']),
            'type' => 'text',
            'text' => ['body' => $row['mensaje']],
        ]);
    }

    private function sendSms(array $row): array
    {
        $endpoint = getConfigValue($this->pdo, 'sms_endpoint', '');
        $token = getConfigValue($this->pdo, 'sms_api_key', '');
        if (!$endpoint || !$token) {
            return ['ConfiguracionPendiente', ['message' => 'Configura sms_endpoint y sms_api_key']];
        }

        return $this->postJson($endpoint, $token, [
            'to' => $row['destinatario'],
            'message' => $row['mensaje'],
        ]);
    }

    private function sendPush(array $row): array
    {
        return ['Pendiente', ['message' => 'Push registrado para consumo de app movil']];
    }

    private function postJson(string $url, string $bearerToken, array $payload): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $bearerToken],
            CURLOPT_TIMEOUT => 30,
        ]);
        $body = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = $body === false ? curl_error($ch) : null;
        curl_close($ch);

        $json = json_decode((string)$body, true) ?: ['raw' => $body, 'error' => $error, 'http_status' => $http];
        return [($http >= 200 && $http < 300) ? 'Enviado' : 'Error', $json];
    }
}
?>
