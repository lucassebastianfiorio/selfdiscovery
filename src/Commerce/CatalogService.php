<?php
declare(strict_types=1);

namespace App\Commerce;

use App\Core\Database;

final class CatalogService
{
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

        foreach ($rows as &$r) {
            $r['items'] = Database::fetchAll('SELECT * FROM product_items WHERE product_id = ?', [(int)$r['id']]);
        }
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
        $p = Database::fetchOne(
            "SELECT p.*
             FROM products p
             INNER JOIN product_items pi ON pi.product_id = p.id
             WHERE p.is_active = 1 AND p.product_type = 'single_test'
               AND pi.item_type = 'test_full_report' AND pi.target_id = ?
             ORDER BY p.sort_order ASC LIMIT 1",
            [$testId]
        );
        if ($p !== null) {
            $p['items'] = Database::fetchAll('SELECT * FROM product_items WHERE product_id = ?', [(int)$p['id']]);
        }
        return $p;
    }
}

