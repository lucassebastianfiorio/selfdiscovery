<?php
declare(strict_types=1);

namespace App\Commerce\Gateways;

interface PaymentGatewayInterface
{
    public function code(): string;

    public function isConfigured(): bool;

    /**
     * Creates an official hosted checkout session and returns redirect URL + external session ID.
     *
     * @return array{ok: bool, redirect_url?: string, session_id?: string, error?: string}
     */
    public function createCheckout(array $order, array $product, array $user, string $successUrl, string $cancelUrl, string $lang): array;
}

