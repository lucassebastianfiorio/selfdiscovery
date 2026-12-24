<?php
declare(strict_types=1);

namespace App\Commerce;

use App\Core\Cache;
use App\Core\Database;

final class CatalogService
{
    private static array $testProductsMem = [];

    public static function findBySlug(string $slug): ?array
    {
        $product = Database::fetchOne(
            'SELECT * FROM products WHERE slug = ? AND is_active = 1 LIMIT 1',
            [$slug]
        );
        if ($product === null) {
            return null;
        }
        $product['items'] = Database::fetchAll(
            'SELECT * FROM product_items WHERE product_id = ?',
            [(int)$product['id']]
        );
        return $product;
    }

    public static function getProductsForTest(int $testId, string $lang): array
    {
        if (isset(self::$testProductsMem[$testId])) {
            return self::$testProductsMem[$testId];
        }

        $cacheKey = 'catalog_test_' . $testId;
        $cached = Cache::getFile($cacheKey);
        if (is_array($cached)) {
            self::$testProductsMem[$testId] = $cached;
            return $cached;
        }

        $rows = Database::fetchAll(
            "SELECT DISTINCT p.*
             FROM products p
             INNER JOIN product_items pi ON pi.product_id = p.id
             WHERE p.is_active = 1
               AND p.product_type IN ('single_test', 'bundle', 'all_access')
               AND ((pi.item_type = 'test_full_report' AND pi.target_id = ?) OR pi.item_type = 'all_tests')
             ORDER BY FIELD(p.product_type, 'single_test', 'bundle', 'all_access'), p.sort_order ASC, p.price_usd ASC",
            [$testId]
        );

        if (!empty($rows)) {
            $ids = array_map(static fn(array $r): int => (int)$r['id'], $rows);
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $allItems = Database::fetchAll(
                "SELECT * FROM product_items WHERE product_id IN ({$ph})",
                $ids
            );
            $byProd = [];
            foreach ($allItems as $it) {
                $byProd[(int)$it['product_id']][] = $it;
            }
            foreach ($rows as &$r) {
                $r['items'] = $byProd[(int)$r['id']] ?? [];
            }
            unset($r);
        }

        Cache::setFile($cacheKey, $rows, 300);
        self::$testProductsMem[$testId] = $rows;
        return $rows;
    }

    public static function getCoupleProductForTest(int $testId): ?array
    {
        $p = Database::fetchOne(
            "SELECT p.*
             FROM products p
             INNER JOIN product_items pi ON pi.product_id = p.id
             WHERE p.is_active = 1 AND pi.item_type = 'couple_report' AND (pi.target_id = ? OR pi.target_id IS NULL)
             ORDER BY p.sort_order ASC LIMIT 1",
            [$testId]
        );
        if ($p !== null) {
            $p['items'] = Database::fetchAll('SELECT * FROM product_items WHERE product_id = ?', [(int)$p['id']]);
        }
        return $p;
    }

    public static function findSingleProductForTest(int $testId): ?array
    {
        foreach (self::getProductsForTest($testId, 'en') as $p) {
            if (($p['product_type'] ?? '') === 'single_test') {
                return $p;
            }
        }
        return null;
    }

    public static function invalidateCache(): void
    {
        self::$testProductsMem = [];
        $dir = \App\Core\App::getInstance()->rootPath('storage/cache');
        if (is_dir($dir)) {
            foreach (glob($dir . '/catalog_test_*.json') ?: [] as $f) {
                @unlink($f);
            }
        }
    }
}

