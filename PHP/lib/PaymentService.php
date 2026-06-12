<?php
require_once __DIR__ . '/app_helpers.php';

class PaymentService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function createTransaction(array $data): array
    {
        $provider = strtolower(trim($data['provider'] ?? ''));
        if (!in_array($provider, ['stripe', 'pse', 'datafono'], true)) {
            throw new Exception('Proveedor de pago no soportado');
        }

        $facturaId = (int)($data['factura_id'] ?? 0);
        $amount = (float)($data['amount'] ?? 0);
        if ($facturaId <= 0 || $amount <= 0) {
            throw new Exception('factura_id y amount son requeridos');
        }

        $reference = strtoupper($provider) . '-' . $facturaId . '-' . date('YmdHis');
        $stmt = $this->pdo->prepare("
            INSERT INTO pagos_integraciones (id_factura, proveedor, referencia, valor, moneda, estado, metadata)
            VALUES (?, ?, ?, ?, ?, 'Creado', ?)
        ");
        $stmt->execute([
            $facturaId,
            $provider,
            $reference,
            $amount,
            $data['currency'] ?? 'COP',
            json_encode($data, JSON_UNESCAPED_UNICODE),
        ]);
        $paymentId = (int)$this->pdo->lastInsertId();

        if ($provider === 'stripe') {
            return $this->createStripeCheckout($paymentId, $reference, $amount, $data);
        }

        if ($provider === 'pse') {
            return $this->createPsePayment($paymentId, $reference, $amount, $data);
        }

        return $this->createDataphonePayment($paymentId, $reference, $amount, $data);
    }

    public function updateStatus(string $provider, string $reference, string $status, array $payload = []): array
    {
        $mapped = $this->mapStatus($status);
        $stmt = $this->pdo->prepare("
            UPDATE pagos_integraciones
            SET estado = ?, metadata = ?, updated_at = NOW()
            WHERE proveedor = ? AND referencia = ?
        ");
        $stmt->execute([$mapped, json_encode($payload, JSON_UNESCAPED_UNICODE), strtolower($provider), $reference]);

        $payment = $this->findByReference($provider, $reference);
        if ($payment && $mapped === 'Aprobado') {
            $this->pdo->prepare("UPDATE facturas SET estado = 'Pagada' WHERE id = ?")->execute([$payment['id_factura']]);
        }

        return ['referencia' => $reference, 'estado' => $mapped];
    }

    private function createStripeCheckout(int $paymentId, string $reference, float $amount, array $data): array
    {
        $secret = getConfigValue($this->pdo, 'stripe_secret_key', '');
        if (!$secret) {
            return $this->markPendingSetup($paymentId, $reference, 'Configura stripe_secret_key para crear sesiones reales.');
        }

        $successUrl = $data['success_url'] ?? 'http://localhost/DESARROLLO-WEB-2026-1-PROYECTO/HTML/facturacion_finanzas.html';
        $cancelUrl = $data['cancel_url'] ?? $successUrl;
        $payload = http_build_query([
            'mode' => 'payment',
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'client_reference_id' => $reference,
            'line_items[0][price_data][currency]' => strtolower($data['currency'] ?? 'cop'),
            'line_items[0][price_data][product_data][name]' => $data['description'] ?? 'Pago factura InvorixTech',
            'line_items[0][price_data][unit_amount]' => (int)round($amount * 100),
            'line_items[0][quantity]' => 1,
        ]);

        $ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD => $secret . ':',
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_TIMEOUT => 30,
        ]);
        $body = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = $body === false ? curl_error($ch) : null;
        curl_close($ch);

        $json = json_decode((string)$body, true) ?: [];
        $estado = ($http >= 200 && $http < 300 && isset($json['url'])) ? 'Pendiente' : 'Error';
        $this->pdo->prepare("
            UPDATE pagos_integraciones SET estado = ?, proveedor_id = ?, checkout_url = ?, metadata = ?, updated_at = NOW()
            WHERE id = ?
        ")->execute([$estado, $json['id'] ?? null, $json['url'] ?? null, json_encode($json ?: ['error' => $error], JSON_UNESCAPED_UNICODE), $paymentId]);

        return [
            'id' => $paymentId,
            'referencia' => $reference,
            'estado' => $estado,
            'checkout_url' => $json['url'] ?? null,
            'provider_response' => $json ?: ['error' => $error, 'http_status' => $http],
        ];
    }

    private function createPsePayment(int $paymentId, string $reference, float $amount, array $data): array
    {
        $endpoint = getConfigValue($this->pdo, 'pse_endpoint', '');
        $apiKey = getConfigValue($this->pdo, 'pse_api_key', '');
        if (!$endpoint || !$apiKey) {
            return $this->markPendingSetup($paymentId, $reference, 'Configura pse_endpoint y pse_api_key para conectar tu agregador PSE.');
        }

        return $this->postJsonProvider($paymentId, $reference, $endpoint, $apiKey, [
            'reference' => $reference,
            'amount' => $amount,
            'currency' => $data['currency'] ?? 'COP',
            'bank_code' => $data['bank_code'] ?? null,
            'payer' => $data['payer'] ?? [],
        ]);
    }

    private function createDataphonePayment(int $paymentId, string $reference, float $amount, array $data): array
    {
        $terminal = getConfigValue($this->pdo, 'datafono_terminal_id', '');
        if (!$terminal) {
            return $this->markPendingSetup($paymentId, $reference, 'Configura datafono_terminal_id para registrar terminales.');
        }

        $this->pdo->prepare("UPDATE pagos_integraciones SET estado = 'Pendiente', proveedor_id = ?, updated_at = NOW() WHERE id = ?")
            ->execute([$terminal, $paymentId]);
        return [
            'id' => $paymentId,
            'referencia' => $reference,
            'estado' => 'Pendiente',
            'terminal_id' => $terminal,
            'mensaje' => 'Transaccion creada para conciliacion con datafono.',
        ];
    }

    private function postJsonProvider(int $paymentId, string $reference, string $endpoint, string $apiKey, array $payload): array
    {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $apiKey],
            CURLOPT_TIMEOUT => 30,
        ]);
        $body = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = $body === false ? curl_error($ch) : null;
        curl_close($ch);

        $json = json_decode((string)$body, true) ?: [];
        $estado = ($http >= 200 && $http < 300) ? 'Pendiente' : 'Error';
        $this->pdo->prepare("
            UPDATE pagos_integraciones SET estado = ?, proveedor_id = ?, checkout_url = ?, metadata = ?, updated_at = NOW()
            WHERE id = ?
        ")->execute([$estado, $json['id'] ?? null, $json['url'] ?? null, json_encode($json ?: ['error' => $error], JSON_UNESCAPED_UNICODE), $paymentId]);

        return [
            'id' => $paymentId,
            'referencia' => $reference,
            'estado' => $estado,
            'checkout_url' => $json['url'] ?? null,
            'provider_response' => $json ?: ['error' => $error, 'http_status' => $http],
        ];
    }

    private function markPendingSetup(int $paymentId, string $reference, string $message): array
    {
        $this->pdo->prepare("UPDATE pagos_integraciones SET estado = 'ConfiguracionPendiente', metadata = ? WHERE id = ?")
            ->execute([json_encode(['message' => $message], JSON_UNESCAPED_UNICODE), $paymentId]);
        return ['id' => $paymentId, 'referencia' => $reference, 'estado' => 'ConfiguracionPendiente', 'mensaje' => $message];
    }

    private function findByReference(string $provider, string $reference): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM pagos_integraciones WHERE proveedor = ? AND referencia = ? LIMIT 1");
        $stmt->execute([strtolower($provider), $reference]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function mapStatus(string $status): string
    {
        $value = strtolower($status);
        if (in_array($value, ['paid', 'approved', 'aprobado', 'succeeded', 'success'], true)) {
            return 'Aprobado';
        }
        if (in_array($value, ['failed', 'rejected', 'rechazado', 'error'], true)) {
            return 'Rechazado';
        }
        if (in_array($value, ['cancelled', 'canceled', 'cancelado'], true)) {
            return 'Cancelado';
        }
        return 'Pendiente';
    }
}
?>
