<?php
declare(strict_types=1);

namespace App\Commerce;

use App\Core\App;
use App\Core\Database;
use App\Core\Security;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\AuditService;
use App\Services\EmailService;

final class OrderService
{
    public static function createOrder(
        int $userId,
        array $product,
        array $pricing,
        string $gateway,
        ?int $contextResultId = null,
        ?int $contextCoupleLinkId = null
    ): array {
        $orderNumber = 'ORD-' . gmdate('Ymd') . '-' . strtoupper(substr(Security::randomToken(4), 0, 6));
        $idempotencyKey = 'pay_' . Security::randomToken(16);
        $now = gmdate('Y-m-d H:i:s');

        $snapshot = [
            'id'             => (int)$product['id'],
            'slug'           => (string)$product['slug'],
            'product_type'   => (string)$product['product_type'],
            'name_en'        => (string)$product['name_en'],
            'name_es'        => (string)$product['name_es'],
            'duration_days'  => $product['duration_days'] !== null ? (int)$product['duration_days'] : null,
            'base_price'     => (float)($pricing['base_price'] ?? $pricing['final_amount']),
            'promo_applied'  => !empty($pricing['is_promo']),
            'promo_ends_at'  => $pricing['promo_ends_at'] ?? null,
            'promo_discount' => (float)($pricing['promo_discount'] ?? 0.00),
            'items'          => $product['items'] ?? [],
        ];

        $orderId = (int)Database::transaction(function () use ($orderNumber, $userId, $product, $pricing, $gateway, $contextResultId, $contextCoupleLinkId, $snapshot, $idempotencyKey, $now): int {
            Database::query(
                "INSERT INTO orders (order_number, user_id, currency, subtotal, owned_credit_deduction, discount_amount, total_amount, gateway, status, context_result_id, context_couple_link_id, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?)",
                [
                    $orderNumber,
                    $userId,
                    $pricing['currency'],
                    $pricing['base_price'],
                    $pricing['credit_deduction'],
                    (float)($pricing['promo_discount'] ?? 0.00),
                    $pricing['final_amount'],
                    $gateway,
                    $contextResultId,
                    $contextCoupleLinkId,
                    $now,
                ]
            );
            $oid = Database::lastInsertId();

            Database::query(
                'INSERT INTO order_items (order_id, product_id, product_snapshot_json, unit_price, credit_applied, final_price)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [
                    $oid,
                    (int)$product['id'],
                    json_encode($snapshot, JSON_UNESCAPED_UNICODE),
                    $pricing['base_price'],
                    $pricing['credit_deduction'],
                    $pricing['final_amount'],
                ]
            );

            Database::query(
                "INSERT INTO payments (order_id, gateway, idempotency_key, original_amount, original_currency, charged_amount, charged_currency, amount, currency, status, transaction_at, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'initiated', ?, ?, ?)",
                [
                    $oid, $gateway, $idempotencyKey,
                    $pricing['base_price'], $pricing['currency'],
                    $pricing['final_amount'], $pricing['currency'],
                    $pricing['final_amount'], $pricing['currency'],
                    $now, $now, $now,
                ]
            );

            return $oid;
        });

        return [
            'id'              => $orderId,
            'order_number'    => $orderNumber,
            'idempotency_key' => $idempotencyKey,
            'total_amount'    => $pricing['final_amount'],
            'currency'        => $pricing['currency'],
        ];
    }

    /**
     * Idempotently marks an order paid and grants permanent/temporary entitlements.
     */
    public static function markPaid(int $orderId, string $externalPaymentId, ?string $rawEventId = null): bool
    {
        if ($rawEventId !== null && $rawEventId !== '') {
            $alreadyProcessed = Database::fetchValue(
                'SELECT id FROM payments WHERE raw_event_id = ? LIMIT 1',
                [$rawEventId]
            );
            if ($alreadyProcessed) {
                return true; // Idempotent webhook
            }
        }

        $order = Database::fetchOne('SELECT * FROM orders WHERE id = ? LIMIT 1', [$orderId]);
        if ($order === null) {
            return false;
        }
        if ($order['status'] === 'paid') {
            return true;
        }

        $now = gmdate('Y-m-d H:i:s');
        $items = Database::fetchAll('SELECT product_id, product_snapshot_json FROM order_items WHERE order_id = ?', [$orderId]);

        $transitioned = (bool)Database::transaction(function () use ($order, $orderId, $items, $externalPaymentId, $rawEventId, $now): bool {
            // Atomic guard: only one concurrent caller (webhook or checkout/success) can transition to 'paid'
            $stmt = Database::query(
                "UPDATE orders SET status = 'paid', paid_at = ? WHERE id = ? AND status != 'paid'",
                [$now, $orderId]
            );
            if ($stmt->rowCount() !== 1) {
                return false;
            }

            Database::query(
                "UPDATE payments SET external_payment_id = ?, raw_event_id = COALESCE(?, raw_event_id), status = 'approved', transaction_at = ?, updated_at = ? WHERE order_id = ?",
                [$externalPaymentId, $rawEventId, $now, $now, $orderId]
            );
            // Ensure buyer's account is confirmed/activated automatically on payment approval
            Database::query(
                'UPDATE users SET email_verified_at = COALESCE(email_verified_at, ?), updated_at = ? WHERE id = ?',
                [$now, $now, (int)$order['user_id']]
            );

            $contextCoupleLinkId = !empty($order['context_couple_link_id']) ? (int)$order['context_couple_link_id'] : null;

            foreach ($items as $item) {
                $snapshot = json_decode((string)$item['product_snapshot_json'], true) ?: [];
                $grantedBy = (($snapshot['product_type'] ?? '') === 'bundle' || ($snapshot['product_type'] ?? '') === 'all_access')
                    ? 'bundle'
                    : 'purchase';
                if (!empty($item['product_id'])) {
                    EntitlementService::grantFromProduct((int)$order['user_id'], (int)$item['product_id'], $orderId, $grantedBy, $contextCoupleLinkId);
                }
            }

            // When a couple_report order is bound to a specific active couple link with mutual consent,
            // grant the couple_report entitlement scoped to that couple_link_id to BOTH partners idempotently.
            if ($contextCoupleLinkId !== null) {
                $cl = Database::fetchOne(
                    "SELECT id, user_a_id, user_b_id, status, consent_a, consent_b
                     FROM couple_links
                     WHERE id = ? AND status = 'active' AND consent_a = 1 AND consent_b = 1
                     LIMIT 1",
                    [$contextCoupleLinkId]
                );
                if ($cl !== null && ((int)$cl['user_a_id'] === (int)$order['user_id'] || (int)$cl['user_b_id'] === (int)$order['user_id'])) {
                    EntitlementService::grant((int)$cl['user_a_id'], 'couple_report', $contextCoupleLinkId, $orderId, 'purchase');
                    EntitlementService::grant((int)$cl['user_b_id'], 'couple_report', $contextCoupleLinkId, $orderId, 'purchase');
                }
            }
            return true;
        });

        if (!$transitioned) {
            return true; // Already processed concurrently
        }

        $firstSnap = !empty($items[0]['product_snapshot_json']) ? (json_decode((string)$items[0]['product_snapshot_json'], true) ?: []) : [];
        $testIdFromSnap = null;
        foreach (($firstSnap['items'] ?? []) as $si) {
            if (!empty($si['target_id'])) {
                $testIdFromSnap = (int)$si['target_id'];
                break;
            }
        }
        AnalyticsService::track('payment_completed', [
            'user_id'       => (int)$order['user_id'],
            'test_id'       => $testIdFromSnap,
            'product_id'    => !empty($items[0]['product_id']) ? (int)$items[0]['product_id'] : null,
            'gateway'       => (string)$order['gateway'],
            'promo_applied' => !empty($firstSnap['promo_applied']) ? 1 : 0,
            'metadata'      => ['amount' => (float)$order['total_amount'], 'currency' => (string)$order['currency']],
        ]);

        // Send purchase confirmation email
        $user = User::findById((int)$order['user_id']);
        if ($user !== null) {
            $lang = (string)$user['lang'];
            $subject = $lang === 'es'
                ? 'Confirmación de compra — ' . $order['order_number']
                : 'Purchase confirmation — ' . $order['order_number'];
            EmailService::sendTemplate((string)$user['email'], $subject, 'purchase-receipt', [
                'firstName'   => (string)$user['first_name'],
                'orderNumber' => (string)$order['order_number'],
                'amount'      => number_format((float)$order['total_amount'], 2) . ' ' . $order['currency'],
                'portalUrl'   => App::getInstance()->url('/account', $lang),
                'lang'        => $lang,
            ]);
        }

        return true;
    }

    public static function markRefunded(int $orderId, ?float $amount = null, string $reason = 'Refund processed', ?int $adminUserId = null, string $ipHash = ''): bool
    {
        $order = Database::fetchOne('SELECT * FROM orders WHERE id = ? LIMIT 1', [$orderId]);
        if ($order === null) {
            return false;
        }
        $refundAmt = $amount ?? (float)$order['total_amount'];
        $now = gmdate('Y-m-d H:i:s');

        Database::transaction(function () use ($orderId, $refundAmt, $reason, $now): void {
            Database::query("UPDATE orders SET status = 'refunded' WHERE id = ?", [$orderId]);
            Database::query(
                "UPDATE payments SET status = 'refunded', refunded_amount = ?, updated_at = ? WHERE order_id = ?",
                [$refundAmt, $now, $orderId]
            );
            EntitlementService::revokeByOrder($orderId, $reason);
        });

        AuditService::log($adminUserId, 'order_refunded', 'order', $orderId, $ipHash, ['amount' => $refundAmt, 'reason' => $reason]);
        return true;
    }
}

