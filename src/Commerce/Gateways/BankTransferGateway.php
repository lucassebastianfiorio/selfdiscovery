<?php
declare(strict_types=1);

namespace App\Commerce\Gateways;

use App\Core\App;
use App\Core\Settings;

final class BankTransferGateway implements PaymentGatewayInterface
{
    public function code(): string
    {
        return 'bank_transfer';
    }

    public function isConfigured(): bool
    {
        return Settings::get('bank_transfer_enabled', 'no') === 'yes'
            && trim((string)Settings::get('bank_transfer_account', '')) !== '';
    }

    public function getBankDetails(string $lang = 'es'): array
    {
        $isEs = $lang === 'es';
        $defaultInst = $isEs
            ? 'Realiza la transferencia por el monto exacto indicado, guarda el comprobante (imagen o PDF) y súbelo en el formulario de abajo. Revisaremos tu pago y activaremos tu acceso permanente a la brevedad.'
            : 'Transfer the exact amount shown, save your receipt (image or PDF), and upload it using the form below. We will review your transfer and activate your permanent access shortly.';

        $inst = trim((string)Settings::get($isEs ? 'bank_transfer_instructions_es' : 'bank_transfer_instructions_en', ''));
        if ($inst === '') {
            $inst = $defaultInst;
        }

        return [
            'holder'       => (string)Settings::get('bank_transfer_holder', ''),
            'bank_name'    => (string)Settings::get('bank_transfer_bank_name', ''),
            'account'      => (string)Settings::get('bank_transfer_account', ''),
            'alias'        => (string)Settings::get('bank_transfer_alias', ''),
            'tax_id'       => (string)Settings::get('bank_transfer_tax_id', ''),
            'usd_details'  => (string)Settings::get('bank_transfer_usd_details', ''),
            'instructions' => $inst,
        ];
    }

    public function createCheckout(array $order, array $product, array $user, string $successUrl, string $cancelUrl, string $lang): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error' => $lang === 'es' ? 'Las transferencias bancarias no están habilitadas.' : 'Bank transfers are not enabled.'];
        }

        $url = App::getInstance()->url('/checkout/bank-transfer?order=' . urlencode((string)$order['order_number']), $lang);
        return [
            'ok'           => true,
            'redirect_url' => $url,
            'session_id'   => 'bt_' . $order['order_number'],
        ];
    }
}
