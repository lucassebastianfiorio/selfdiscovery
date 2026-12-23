<?php
declare(strict_types=1);

namespace App\Commerce\Gateways;

use App\Core\Settings;

final class StripeCheckoutGateway implements PaymentGatewayInterface
{
    public function code(): string
    {
        return 'stripe';
    }

    public function isConfigured(): bool
    {
        return $this->secretKey() !== '';
    }

    private function secretKey(): string
    {
        $mode = (string)Settings::get('stripe_mode', 'test');
        return trim((string)Settings::get($mode === 'live' ? 'stripe_secret_live' : 'stripe_secret_test', ''));
    }

    public function webhookSecret(): string
    {
        $mode = (string)Settings::get('stripe_mode', 'test');
        return trim((string)Settings::get($mode === 'live' ? 'stripe_webhook_live' : 'stripe_webhook_test', ''));
    }

    public function createCheckout(array $order, array $product, array $user, string $successUrl, string $cancelUrl, string $lang): array
    {
        $sk = $this->secretKey();
        if ($sk === '') {
            return ['ok' => false, 'error' => 'Stripe is not configured.'];
        }

        $name = $lang === 'es' ? (string)$product['name_es'] : (string)$product['name_en'];
        $amountCents = (int)round(((float)$order['total_amount']) * 100);

        $params = [
            'mode'                                           => 'payment',
            'customer_email'                                 => (string)$user['email'],
            'client_reference_id'                            => (string)$order['id'],
            'success_url'                                    => $successUrl . '&session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'                                     => $cancelUrl,
            'line_items[0][quantity]'                        => 1,
            'line_items[0][price_data][currency]'            => strtolower((string)$order['currency']),
            'line_items[0][price_data][unit_amount]'         => $amountCents,
            'line_items[0][price_data][product_data][name]'  => $name,
            'metadata[order_id]'                             => (string)$order['id'],
            'metadata[order_number]'                         => (string)$order['order_number'],
            'payment_intent_data[metadata][order_id]'        => (string)$order['id'],
        ];

        $res = $this->request('POST', '/checkout/sessions', $params, (string)$order['idempotency_key']);
        if (!$res['ok'] || empty($res['body']['url'])) {
            return ['ok' => false, 'error' => $res['error'] ?? 'Could not initialize Stripe Checkout.'];
        }

        return [
            'ok'           => true,
            'redirect_url' => (string)$res['body']['url'],
            'session_id'   => (string)$res['body']['id'],
        ];
    }

    public function retrieveSession(string $sessionId): array
    {
        return $this->request('GET', '/checkout/sessions/' . urlencode($sessionId));
    }

    public function verifyWebhookSignature(string $payload, string $sigHeader): bool
    {
        $secret = $this->webhookSecret();
        if ($secret === '' || $sigHeader === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $sigHeader) as $part) {
            $kv = explode('=', trim($part), 2);
            if (count($kv) === 2) {
                if ($kv[0] === 't') {
                    $timestamp = (int)$kv[1];
                } elseif ($kv[0] === 'v1') {
                    $signatures[] = $kv[1];
                }
            }
        }

        // Replay protection: 5 minute tolerance
        if ($timestamp === null || abs(time() - $timestamp) > 300 || empty($signatures)) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
        foreach ($signatures as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }
        return false;
    }

    public function testConnection(): array
    {
        return $this->request('GET', '/balance');
    }

    private function request(string $method, string $endpoint, array $params = [], ?string $idempotencyKey = null): array
    {
        $sk = $this->secretKey();
        if ($sk === '') {
            return ['ok' => false, 'error' => 'Missing Stripe secret key'];
        }

        $ch = curl_init('https://api.stripe.com/v1' . $endpoint);
        $headers = ['Authorization: Bearer ' . $sk];
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $headers[] = 'Idempotency-Key: ' . $idempotencyKey;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => $headers,
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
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
            return ['ok' => false, 'error' => $decoded['error']['message'] ?? "Stripe HTTP {$httpCode}", 'body' => $decoded];
        }

        return ['ok' => true, 'body' => is_array($decoded) ? $decoded : []];
    }
}

