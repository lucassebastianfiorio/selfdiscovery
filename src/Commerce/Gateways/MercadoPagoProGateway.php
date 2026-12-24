<?php
declare(strict_types=1);

namespace App\Commerce\Gateways;

use App\Core\App;
use App\Core\Settings;

final class MercadoPagoProGateway implements PaymentGatewayInterface
{
    public function code(): string
    {
        return 'mercadopago';
    }

    public function isConfigured(): bool
    {
        return $this->accessToken() !== '';
    }

    private function accessToken(): string
    {
        $mode = (string)Settings::get('mp_mode', 'sandbox');
        return trim((string)Settings::get($mode === 'live' ? 'mp_access_token_live' : 'mp_access_token_sandbox', ''));
    }

    public function webhookSecret(): string
    {
        $mode = (string)Settings::get('mp_mode', 'sandbox');
        return trim((string)Settings::get($mode === 'live' ? 'mp_webhook_secret_live' : 'mp_webhook_secret_sandbox', ''));
    }

    public function createCheckout(array $order, array $product, array $user, string $successUrl, string $cancelUrl, string $lang): array
    {
        $token = $this->accessToken();
        if ($token === '') {
            return ['ok' => false, 'error' => 'MercadoPago is not configured.'];
        }

        $name = $lang === 'es' ? (string)$product['name_es'] : (string)$product['name_en'];
        $webhookUrl = App::getInstance()->url('/api/v1/webhooks/mercadopago');

        $payload = [
            'items' => [[
                'title'       => $name,
                'quantity'    => 1,
                'currency_id' => strtoupper((string)$order['currency']),
                'unit_price'  => round((float)$order['total_amount'], 2),
            ]],
            'payer' => [
                'email' => (string)$user['email'],
                'name'  => (string)$user['first_name'],
            ],
            'external_reference' => (string)$order['id'],
            'back_urls' => [
                'success' => $successUrl,
                'pending' => $successUrl,
                'failure' => $cancelUrl,
            ],
            'auto_return'      => 'approved',
            'notification_url' => $webhookUrl,
        ];

        $res = $this->request('POST', '/checkout/preferences', $payload, (string)$order['idempotency_key']);
        $mode = (string)Settings::get('mp_mode', 'sandbox');
        $initPoint = $mode === 'live'
            ? ($res['body']['init_point'] ?? '')
            : ($res['body']['sandbox_init_point'] ?? $res['body']['init_point'] ?? '');

        if (!$res['ok'] || $initPoint === '') {
            return ['ok' => false, 'error' => $res['error'] ?? 'Could not initialize MercadoPago Checkout Pro.'];
        }

        return [
            'ok'           => true,
            'redirect_url' => (string)$initPoint,
            'session_id'   => (string)($res['body']['id'] ?? ''),
        ];
    }

    public function getPayment(string $paymentId): array
    {
        return $this->request('GET', '/v1/payments/' . urlencode($paymentId));
    }

    /**
     * Verifies MercadoPago x-signature header with replay protection.
     * In live mode, fails closed if webhook secret is missing.
     */
    public function verifyWebhookSignature(string $xSignature, string $xRequestId, string $dataId): bool
    {
        $secret = $this->webhookSecret();
        $mode = (string)Settings::get('mp_mode', 'sandbox');
        if ($secret === '') {
            return $mode !== 'live';
        }
        if ($xSignature === '') {
            return false;
        }

        $ts = '';
        $v1 = '';
        foreach (explode(',', $xSignature) as $part) {
            $kv = explode('=', trim($part), 2);
            if (count($kv) === 2) {
                if ($kv[0] === 'ts') {
                    $ts = $kv[1];
                } elseif ($kv[0] === 'v1') {
                    $v1 = $kv[1];
                }
            }
        }
        if ($ts === '' || $v1 === '' || !ctype_digit($ts)) {
            return false;
        }

        // Replay protection: 5 minute tolerance (handles ms or s timestamps)
        $tsSec = strlen($ts) > 10 ? (int)floor(((int)$ts) / 1000) : (int)$ts;
        if (abs(time() - $tsSec) > 300) {
            return false;
        }

        $manifest = sprintf('id:%s;request-id:%s;ts:%s;', $dataId, $xRequestId, $ts);
        $expected = hash_hmac('sha256', $manifest, $secret);
        return hash_equals($expected, $v1);
    }

    public function testConnection(): array
    {
        return $this->request('GET', '/users/me');
    }

    private function request(string $method, string $endpoint, array $body = [], ?string $idempotencyKey = null): array
    {
        $token = $this->accessToken();
        if ($token === '') {
            return ['ok' => false, 'error' => 'Missing MercadoPago access token'];
        }

        $ch = curl_init('https://api.mercadopago.com' . $endpoint);
        $headers = [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json',
        ];
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $headers[] = 'X-Idempotency-Key: ' . $idempotencyKey;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => $headers,
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }

        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'error' => 'cURL error: ' . $curlErr];
        }

        $decoded = json_decode($raw, true);
        if ($httpCode < 200 || $httpCode >= 300) {
            return ['ok' => false, 'error' => $decoded['message'] ?? "MercadoPago HTTP {$httpCode}", 'body' => $decoded];
        }

        return ['ok' => true, 'body' => is_array($decoded) ? $decoded : []];
    }
}

