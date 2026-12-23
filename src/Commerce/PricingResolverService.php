<?php
declare(strict_types=1);

namespace App\Commerce;

/**
 * Single Source of Truth for dynamic pricing and scheduled promotions.
 * Expired promotions automatically stop applying in real time (UTC) with zero frontend trust.
 */
final class PricingResolverService
{
    public static function resolve(array $product, string $currency = 'USD', ?int $nowTs = null): array
    {
        $curr = strtoupper(trim($currency));
        $isLocal = ($curr !== 'USD');
        $basePrice = $isLocal && isset($product['price_local']) && $product['price_local'] !== null
            ? (float)$product['price_local']
            : (float)($product['price_usd'] ?? 0.0);

        $promoCandidate = $isLocal
            ? (isset($product['promo_price_local']) && $product['promo_price_local'] !== null ? (float)$product['promo_price_local'] : null)
            : (isset($product['promo_price_usd']) && $product['promo_price_usd'] !== null ? (float)$product['promo_price_usd'] : null);

        $now = $nowTs ?? time();
        $promoActive = (int)($product['promo_active'] ?? 0) === 1;
        $withinWindow = true;

        if ($promoActive) {
            if (!empty($product['promo_starts_at'])) {
                $start = strtotime((string)$product['promo_starts_at'] . ' UTC');
                if ($start !== false && $now < $start) {
                    $withinWindow = false;
                }
            }
            if (!empty($product['promo_ends_at'])) {
                $end = strtotime((string)$product['promo_ends_at'] . ' UTC');
                if ($end !== false && $now >= $end) {
                    $withinWindow = false;
                }
            }
        }

        $isPromo = $promoActive && $withinWindow && $promoCandidate !== null && $promoCandidate >= 0.0 && $promoCandidate < $basePrice;
        $activePrice = $isPromo ? $promoCandidate : $basePrice;

        return [
            'currency'       => $curr,
            'base_price'     => round($basePrice, 2),
            'active_price'   => round($activePrice, 2),
            'is_promo'       => $isPromo,
            'promo_ends_at'  => $isPromo ? ($product['promo_ends_at'] ?? null) : null,
            'discount_saved' => $isPromo ? round($basePrice - $activePrice, 2) : 0.00,
        ];
    }
}

