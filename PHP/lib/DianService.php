<?php
require_once __DIR__ . '/app_helpers.php';

class DianService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getConfig(): array
    {
        $stmt = $this->pdo->query("SELECT clave, valor FROM configuracion WHERE clave LIKE 'dian_%'");
        $config = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $config[$row['clave']] = $row['valor'];
        }
        return $config;
    }

    public function validateCertificate(string $path, string $pin): array
    {
        if (!is_file($path)) {
            throw new Exception('Certificado no encontrado');
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($ext, ['p12', 'pfx'], true)) {
            throw new Exception('El certificado debe ser .p12 o .pfx');
        }

        $content = file_get_contents($path);
        $certs = [];
        if (!openssl_pkcs12_read($content, $certs, $pin)) {
            throw new Exception('No se pudo abrir el certificado. Verifica el PIN.');
        }

        $parsed = openssl_x509_parse($certs['cert']);
        if (!$parsed) {
            throw new Exception('El certificado no tiene un X509 valido');
        }

        return [
            'subject' => $parsed['subject'] ?? [],
            'issuer' => $parsed['issuer'] ?? [],
            'valid_from' => date('Y-m-d H:i:s', $parsed['validFrom_time_t'] ?? time()),
            'valid_to' => date('Y-m-d H:i:s', $parsed['validTo_time_t'] ?? time()),
            'expires_in_days' => floor((($parsed['validTo_time_t'] ?? time()) - time()) / 86400),
        ];
    }

    public function buildInvoiceXml(int $facturaId): string
    {
        $stmt = $this->pdo->prepare("
            SELECT f.*, c.nombre AS cliente_nombre, c.email AS cliente_email, c.telefono AS cliente_telefono,
                   c.direccion AS cliente_direccion, v.codigo AS venta_codigo
            FROM facturas f
            LEFT JOIN clientes c ON f.id_cliente = c.id
            LEFT JOIN ventas v ON f.id_venta = v.id
            WHERE f.id = ?
        ");
        $stmt->execute([$facturaId]);
        $factura = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$factura) {
            throw new Exception('Factura no encontrada');
        }

        $config = $this->getConfig();
        $numero = $factura['numero_electronico'] ?: $factura['numero'];
        $issueDate = $factura['fecha'] ?: date('Y-m-d');

        $xml = new DOMDocument('1.0', 'UTF-8');
        $xml->formatOutput = true;
        $invoice = $xml->createElement('Invoice');
        $invoice->setAttribute('xmlns', 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2');
        $invoice->setAttribute('xmlns:cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
        $invoice->setAttribute('xmlns:cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
        $xml->appendChild($invoice);

        $this->appendText($xml, $invoice, 'cbc:ID', $numero);
        $this->appendText($xml, $invoice, 'cbc:IssueDate', $issueDate);
        $this->appendText($xml, $invoice, 'cbc:InvoiceTypeCode', '01');
        $this->appendText($xml, $invoice, 'cbc:DocumentCurrencyCode', 'COP');

        $supplier = $xml->createElement('cac:AccountingSupplierParty');
        $party = $xml->createElement('cac:Party');
        $this->appendText($xml, $party, 'cbc:Name', $config['dian_razon_social'] ?? getConfigValue($this->pdo, 'empresa_nombre', 'InvorixTech'));
        $this->appendText($xml, $party, 'cbc:CompanyID', $config['dian_nit'] ?? getConfigValue($this->pdo, 'empresa_nit', ''));
        $supplier->appendChild($party);
        $invoice->appendChild($supplier);

        $customer = $xml->createElement('cac:AccountingCustomerParty');
        $customerParty = $xml->createElement('cac:Party');
        $this->appendText($xml, $customerParty, 'cbc:Name', $factura['cliente_nombre'] ?: 'Consumidor final');
        $this->appendText($xml, $customerParty, 'cbc:ElectronicMail', $factura['cliente_email'] ?: '');
        $customer->appendChild($customerParty);
        $invoice->appendChild($customer);

        $taxTotal = $xml->createElement('cac:TaxTotal');
        $this->appendAmount($xml, $taxTotal, 'cbc:TaxAmount', (float)$factura['iva']);
        $invoice->appendChild($taxTotal);

        $legalTotal = $xml->createElement('cac:LegalMonetaryTotal');
        $this->appendAmount($xml, $legalTotal, 'cbc:LineExtensionAmount', (float)$factura['subtotal']);
        $this->appendAmount($xml, $legalTotal, 'cbc:TaxInclusiveAmount', (float)$factura['total']);
        $this->appendAmount($xml, $legalTotal, 'cbc:PayableAmount', (float)$factura['total']);
        $invoice->appendChild($legalTotal);

        return $xml->saveXML();
    }

    public function sendInvoice(int $facturaId): array
    {
        $config = $this->getConfig();
        foreach (['dian_url_ws', 'dian_certificado_path', 'dian_pin', 'dian_software_id', 'dian_software_pin'] as $key) {
            if (empty($config[$key])) {
                throw new Exception("Falta configurar $key");
            }
        }

        $certInfo = $this->validateCertificate($config['dian_certificado_path'], $config['dian_pin']);
        if (($certInfo['expires_in_days'] ?? 0) < 1) {
            throw new Exception('El certificado digital esta vencido o vence hoy');
        }

        $xml = $this->buildInvoiceXml($facturaId);
        $trackId = 'INV-' . $facturaId . '-' . date('YmdHis');
        $soap = $this->buildSoapEnvelope($trackId, $xml, $config);
        $started = microtime(true);
        $responseBody = null;
        $statusCode = 0;
        $error = null;

        $stmt = $this->pdo->prepare("
            INSERT INTO dian_envios (id_factura, track_id, ambiente, endpoint, request_xml, estado)
            VALUES (?, ?, ?, ?, ?, 'Pendiente')
        ");
        $stmt->execute([$facturaId, $trackId, $config['dian_ambiente'] ?? '2', $config['dian_url_ws'], $soap]);
        $envioId = (int)$this->pdo->lastInsertId();

        try {
            $ch = curl_init($config['dian_url_ws']);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/soap+xml; charset=utf-8',
                    'Accept: application/soap+xml, text/xml',
                ],
                CURLOPT_POSTFIELDS => $soap,
                CURLOPT_TIMEOUT => 45,
            ]);
            $responseBody = curl_exec($ch);
            $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($responseBody === false) {
                $error = curl_error($ch);
            }
            curl_close($ch);
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        $estado = ($statusCode >= 200 && $statusCode < 300 && !$error) ? 'Enviada' : 'Error';
        $codigo = $this->extractResponseCode((string)$responseBody, $statusCode);
        $mensaje = $error ?: $this->extractResponseMessage((string)$responseBody);
        $duration = (int)round((microtime(true) - $started) * 1000);

        $upd = $this->pdo->prepare("
            UPDATE dian_envios
            SET response_xml = ?, http_status = ?, codigo_respuesta = ?, mensaje_respuesta = ?,
                estado = ?, duracion_ms = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $upd->execute([$responseBody, $statusCode, $codigo, $mensaje, $estado, $duration, $envioId]);

        $this->pdo->prepare("
            UPDATE facturas
            SET estado_dian = ?, xml_bin = ?, fecha_autorizacion = IF(? = 'Enviada', NOW(), fecha_autorizacion),
                motivo_rechazo = IF(? = 'Error', ?, motivo_rechazo)
            WHERE id = ?
        ")->execute([$estado === 'Enviada' ? 'Enviada' : 'Rechazada', $xml, $estado, $estado, $mensaje, $facturaId]);

        logSystemEvent($this->pdo, 'dian_envios', $envioId, 'INSERT', null, [
            'factura_id' => $facturaId,
            'estado' => $estado,
            'http_status' => $statusCode,
        ]);

        return [
            'envio_id' => $envioId,
            'track_id' => $trackId,
            'estado' => $estado,
            'http_status' => $statusCode,
            'codigo_respuesta' => $codigo,
            'mensaje' => $mensaje,
        ];
    }

    private function buildSoapEnvelope(string $trackId, string $invoiceXml, array $config): string
    {
        $payload = base64_encode($invoiceXml);
        $softwareSecurityCode = hash('sha384', ($config['dian_software_id'] ?? '') . ($config['dian_software_pin'] ?? '') . $trackId);
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<soap:Envelope xmlns:soap="http://www.w3.org/2003/05/soap-envelope" xmlns:wcf="http://wcf.dian.colombia">'
            . '<soap:Header/>'
            . '<soap:Body>'
            . '<wcf:SendBillSync>'
            . '<wcf:fileName>' . htmlspecialchars($trackId . '.xml', ENT_XML1, 'UTF-8') . '</wcf:fileName>'
            . '<wcf:contentFile>' . $payload . '</wcf:contentFile>'
            . '<wcf:softwareSecurityCode>' . $softwareSecurityCode . '</wcf:softwareSecurityCode>'
            . '</wcf:SendBillSync>'
            . '</soap:Body>'
            . '</soap:Envelope>';
    }

    private function extractResponseCode(string $body, int $fallback): string
    {
        if (preg_match('/<[^>]*StatusCode[^>]*>(.*?)<\/[^>]*StatusCode>/i', $body, $m)) {
            return trim(strip_tags($m[1]));
        }
        return (string)$fallback;
    }

    private function extractResponseMessage(string $body): string
    {
        if (preg_match('/<[^>]*StatusMessage[^>]*>(.*?)<\/[^>]*StatusMessage>/i', $body, $m)) {
            return trim(strip_tags($m[1]));
        }
        if (preg_match('/<[^>]*ErrorMessage[^>]*>(.*?)<\/[^>]*ErrorMessage>/is', $body, $m)) {
            return trim(strip_tags($m[1]));
        }
        return $body ? 'Respuesta recibida de DIAN' : 'Sin respuesta del servicio';
    }

    private function appendText(DOMDocument $xml, DOMElement $parent, string $name, string $value): void
    {
        $parent->appendChild($xml->createElement($name, htmlspecialchars($value, ENT_XML1, 'UTF-8')));
    }

    private function appendAmount(DOMDocument $xml, DOMElement $parent, string $name, float $value): void
    {
        $node = $xml->createElement($name, number_format($value, 2, '.', ''));
        $node->setAttribute('currencyID', 'COP');
        $parent->appendChild($node);
    }
}
?>
