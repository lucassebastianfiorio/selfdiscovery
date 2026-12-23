<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Engine\AnswerRepository;

/**
 * Privacy-minimized internal analytics + exact multi-currency commercial KPIs.
 * Never mixes currencies or uses estimated exchange rates.
 */
final class AnalyticsService
{
    public static function track(string $eventName, array $context = []): void
    {
        try {
            $sessionHash = AnswerRepository::guestSessionHash();
            Database::query(
                'INSERT INTO analytics_events (event_name, session_hash, user_id, test_id, variant_id, modality_code, product_id, gateway, promo_applied, lang, metadata_json, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    substr($eventName, 0, 60),
                    $sessionHash,
                    isset($context['user_id']) ? (int)$context['user_id'] : null,
                    isset($context['test_id']) ? (int)$context['test_id'] : null,
                    isset($context['variant_id']) ? (int)$context['variant_id'] : null,
                    isset($context['modality_code']) ? substr((string)$context['modality_code'], 0, 30) : null,
                    isset($context['product_id']) ? (int)$context['product_id'] : null,
                    isset($context['gateway']) ? substr((string)$context['gateway'], 0, 30) : null,
                    !empty($context['promo_applied']) ? 1 : 0,
                    in_array($context['lang'] ?? 'en', ['en', 'es'], true) ? $context['lang'] : 'en',
                    !empty($context['metadata']) ? json_encode($context['metadata'], JSON_UNESCAPED_UNICODE) : null,
                    gmdate('Y-m-d H:i:s'),
                ]
            );
        } catch (\Throwable $e) {
            error_log('AnalyticsService error: ' . $e->getMessage());
        }
    }

    public static function funnelSummary(?int $testId = null, int $days = 30): array
    {
        $since = gmdate('Y-m-d H:i:s', time() - ($days * 86400));
        $params = [$since];
        $where = 'created_at >= ?';
        if ($testId !== null && $testId > 0) {
            $where .= ' AND test_id = ?';
            $params[] = $testId;
        }

        $rows = Database::fetchAll(
            "SELECT event_name, COUNT(*) AS total, COUNT(DISTINCT session_hash) AS unique_sessions
             FROM analytics_events
             WHERE {$where}
             GROUP BY event_name",
            $params
        );

        $map = [];
        foreach ($rows as $r) {
            $map[(string)$r['event_name']] = [
                'total'           => (int)$r['total'],
                'unique_sessions' => (int)$r['unique_sessions'],
            ];
        }
        return $map;
    }

    /**
     * Exact multi-currency commercial summary (never converts or sums across currencies).
     */
    public static function commercialSummary(?int $testId = null, int $days = 30, ?string $currencyFilter = null): array
    {
        $since = gmdate('Y-m-d H:i:s', time() - ($days * 86400));
        $funnel = self::funnelSummary($testId, $days);

        $shortStarted   = (int)($funnel['short_started']['total'] ?? 0);
        $shortCompleted = (int)($funnel['short_completed']['total'] ?? 0);
        $fullStarted    = (int)($funnel['full_started']['total'] ?? 0);
        $fullCompleted  = (int)($funnel['full_completed']['total'] ?? 0);
        $totalStarters  = $shortStarted + $fullStarted;

        $params = [$since];
        $where = "p.status IN ('approved','refunded') AND COALESCE(p.transaction_at, p.created_at) >= ?";

        if ($currencyFilter !== null && $currencyFilter !== '' && strtoupper($currencyFilter) !== 'ALL') {
            $where .= ' AND COALESCE(p.charged_currency, p.currency) = ?';
            $params[] = strtoupper($currencyFilter);
        }

        $joinTest = '';
        if ($testId !== null && $testId > 0) {
            $joinTest = 'INNER JOIN order_items oi ON oi.order_id = o.id
                         INNER JOIN product_items pi ON pi.product_id = oi.product_id AND (pi.target_id = ? OR pi.item_type = \'all_tests\')';
            array_unshift($params, $testId);
        }

        $currencyRows = Database::fetchAll(
            "SELECT COALESCE(p.charged_currency, p.currency) AS curr,
                    COUNT(DISTINCT p.id) AS sales_count,
                    COALESCE(SUM(COALESCE(p.charged_amount, p.amount)), 0) AS gross_revenue,
                    COALESCE(SUM(p.refunded_amount), 0) AS refunded_total
             FROM payments p
             INNER JOIN orders o ON o.id = p.order_id
             {$joinTest}
             WHERE {$where}
             GROUP BY curr
             ORDER BY curr ASC",
            $params
        );

        $byCurrency = [];
        $totalSales = 0;
        foreach ($currencyRows as $cr) {
            $gross = round((float)$cr['gross_revenue'], 2);
            $refunded = round((float)$cr['refunded_total'], 2);
            $net = round(max(0.0, $gross - $refunded), 2);
            $sales = (int)$cr['sales_count'];
            $totalSales += $sales;
            $revPer100 = $totalStarters > 0 ? round(($net / $totalStarters) * 100, 2) : 0.00;

            $byCurrency[(string)$cr['curr']] = [
                'currency'        => (string)$cr['curr'],
                'sales_count'     => $sales,
                'gross_revenue'   => $gross,
                'refunded_total'  => $refunded,
                'net_revenue'     => $net,
                'rev_per_100'     => $revPer100,
            ];
        }

        // Promo sales count in period
        $promoParams = [$since];
        $promoWhere = "event_name = 'payment_completed' AND promo_applied = 1 AND created_at >= ?";
        if ($testId !== null && $testId > 0) {
            $promoWhere .= ' AND test_id = ?';
            $promoParams[] = $testId;
        }
        $promoSales = (int)Database::fetchValue("SELECT COUNT(*) FROM analytics_events WHERE {$promoWhere}", $promoParams);

        $shortToFullConv = $shortCompleted > 0 ? round(($totalSales / $shortCompleted) * 100, 1) : 0.0;

        return [
            'short_started'      => $shortStarted,
            'short_completed'    => $shortCompleted,
            'full_started'       => $fullStarted,
            'full_completed'     => $fullCompleted,
            'total_starters'     => $totalStarters,
            'total_sales'        => $totalSales,
            'promo_sales'        => $promoSales,
            'short_to_full_rate' => $shortToFullConv,
            'by_currency'        => $byCurrency,
            'funnel'             => $funnel,
        ];
    }

    public static function questionDropoff(int $testId, int $days = 30): array
    {
        $since = gmdate('Y-m-d H:i:s', time() - ($days * 86400));
        return Database::fetchAll(
            "SELECT modality_code, current_question_index AS question_index, COUNT(*) AS dropped_count
             FROM test_attempts
             WHERE test_id = ? AND is_admin_test = 0 AND status != 'completed' AND started_at >= ?
             GROUP BY modality_code, current_question_index
             ORDER BY dropped_count DESC
             LIMIT 10",
            [$testId, $since]
        );
    }
}
