<?php
declare(strict_types=1);

namespace App\Commerce;

use App\Core\Database;

/**
 * Calculates dynamic pricing + active promotions + fair bundle credit for already-owned entitlements.
 */
final class BundlePricingService
{
    public static function calculate(array $product, ?int $userId, string $currency = 'USD'): array
    {
        $resolved = PricingResolverService::resolve($product, $currency);
        $isLocal = $resolved['currency'] !== 'USD';
        $basePrice = $resolved['base_price'];
        $activePrice = $resolved['active_price'];

        if ($userId === null || $userId <= 0) {
            return [
                'currency'          => $resolved['currency'],
                'base_price'        => $basePrice,
                'active_price'      => $activePrice,
                'is_promo'          => $resolved['is_promo'],
                'promo_ends_at'     => $resolved['promo_ends_at'],
                'promo_discount'    => $resolved['discount_saved'],
                'credit_deduction'  => 0.00,
                'final_amount'      => $activePrice,
                'already_owned_all' => false,
                'owned_items_count' => 0,
            ];
        }

        $items = $product['items'] ?? Database::fetchAll('SELECT * FROM product_items WHERE product_id = ?', [(int)$product['id']]);
        if (empty($items)) {
            return [
                'currency'          => $resolved['currency'],
                'base_price'        => $basePrice,
                'active_price'      => $activePrice,
                'is_promo'          => $resolved['is_promo'],
                'promo_ends_at'     => $resolved['promo_ends_at'],
                'promo_discount'    => $resolved['discount_saved'],
                'credit_deduction'  => 0.00,
                'final_amount'      => $activePrice,
                'already_owned_all' => false,
                'owned_items_count' => 0,
            ];
        }

        $ownedCount = 0;
        $totalItems = count($items);
        $credit = 0.0;

        foreach ($items as $item) {
            $type = (string)$item['item_type'];
            $targetId = $item['target_id'] !== null ? (int)$item['target_id'] : null;

            if ($type === 'all_tests') {
                if (EntitlementService::hasEntitlement($userId, 'all_tests', null)) {
                    $ownedCount = $totalItems;
                    $credit = $activePrice;
                    break;
                }
                foreach (EntitlementService::ownedTestIds($userId) as $tid) {
                    $credit += self::findSingleItemPrice($tid, $resolved['currency']);
                }
                continue;
            }

            if (EntitlementService::hasEntitlement($userId, $type, $targetId)) {
                $ownedCount++;
                if ($targetId !== null) {
                    $credit += self::findSingleItemPrice($targetId, $resolved['currency']);
                }
            }
        }

        $alreadyOwnedAll = ($totalItems > 0 && $ownedCount >= $totalItems);
        $appliedCredit = $alreadyOwnedAll ? $activePrice : min($activePrice, round($credit, 2));
        $finalAmount = max(0.00, round($activePrice - $appliedCredit, 2));

        return [
            'currency'          => $resolved['currency'],
            'base_price'        => $basePrice,
            'active_price'      => $activePrice,
            'is_promo'          => $resolved['is_promo'],
            'promo_ends_at'     => $resolved['promo_ends_at'],
            'promo_discount'    => $resolved['discount_saved'],
            'credit_deduction'  => $appliedCredit,
            'final_amount'      => $finalAmount,
            'already_owned_all' => $alreadyOwnedAll,
            'owned_items_count' => $ownedCount,
        ];
    }

    /** @var array<int, ?array> */
    private static array $singleProductCache = [];

    private static function findSingleItemPrice(int $testId, string $currency): float
    {
        if (!array_key_exists($testId, self::$singleProductCache)) {
            self::$singleProductCache[$testId] = Database::fetchOne(
                "SELECT p.*
                 FROM products p
                 INNER JOIN product_items pi ON pi.product_id = p.id
                 WHERE p.product_type = 'single_test' AND pi.item_type = 'test_full_report' AND pi.target_id = ?
                 ORDER BY p.id ASC LIMIT 1",
                [$testId]
            );
        }
        $row = self::$singleProductCache[$testId];
        if ($row === null) {
            return 0.0;
        }
        return PricingResolverService::resolve($row, $currency)['active_price'];
    }
}
