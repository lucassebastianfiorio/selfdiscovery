<?php
declare(strict_types=1);

namespace App\Commerce;

use App\Core\Database;

/**
 * Decoupled access rights engine.
 * Purchased results have expires_at = NULL (permanent ownership).
 * Temporary programs (30/60/90 days) have expires_at set independently.
 */
final class EntitlementService
{
    public static function hasEntitlement(int $userId, string $type, ?int $targetId = null): bool
    {
        $now = gmdate('Y-m-d H:i:s');

        // All-Access unlocks any test_full_access / test_full_report
        if (in_array($type, ['test_full_access', 'test_full_report'], true)) {
            $hasAll = Database::fetchValue(
                "SELECT id FROM user_entitlements
                 WHERE user_id = ? AND entitlement_type = 'all_tests' AND status = 'active'
                   AND (expires_at IS NULL OR expires_at > ?)
                 LIMIT 1",
                [$userId, $now]
            );
            if ($hasAll) {
                return true;
            }
            // Match either test_full_access or legacy test_full_report
            $row = Database::fetchValue(
                "SELECT id FROM user_entitlements
                 WHERE user_id = ? AND entitlement_type IN ('test_full_access','test_full_report')
                   AND target_id = ? AND status = 'active'
                   AND (expires_at IS NULL OR expires_at > ?)
                 LIMIT 1",
                [$userId, $targetId, $now]
            );
            return (bool)$row;
        }

        if ($targetId === null) {
            $row = Database::fetchValue(
                "SELECT id FROM user_entitlements
                 WHERE user_id = ? AND entitlement_type = ? AND target_id IS NULL AND status = 'active'
                   AND (expires_at IS NULL OR expires_at > ?)
                 LIMIT 1",
                [$userId, $type, $now]
            );
            return (bool)$row;
        }

        $row = Database::fetchValue(
            "SELECT id FROM user_entitlements
             WHERE user_id = ? AND entitlement_type = ? AND target_id = ? AND status = 'active'
               AND (expires_at IS NULL OR expires_at > ?)
             LIMIT 1",
            [$userId, $type, $targetId, $now]
        );
        return (bool)$row;
    }

    public static function canAccessFullReport(?int $userId, int $testId): bool
    {
        if ($userId === null || $userId <= 0) {
            return false;
        }
        return self::hasEntitlement($userId, 'test_full_access', $testId);
    }

    /**
     * Server-side guard for Freemium modalities.
     * Free modalities are always accessible; paid modalities require active permanent entitlement
     * (and allow unlimited re-executions without paying again).
     */
    public static function canAccessModality(?int $userId, int $testId, array $modality): bool
    {
        if (($modality['access_policy'] ?? 'free') === 'free') {
            return true;
        }
        if ($userId === null || $userId <= 0) {
            return false;
        }
        return self::hasEntitlement($userId, 'test_full_access', $testId);
    }

    public static function canAccessCoupleReport(?int $userId, int $testId, int $coupleLinkId): bool
    {
        if ($userId === null || $userId <= 0) {
            return false;
        }
        return self::hasEntitlement($userId, 'couple_report', $coupleLinkId)
            || self::hasEntitlement($userId, 'couple_report', $testId);
    }

    public static function ownedTestIds(int $userId): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $hasAll = Database::fetchValue(
            "SELECT id FROM user_entitlements
             WHERE user_id = ? AND entitlement_type = 'all_tests' AND status = 'active'
               AND (expires_at IS NULL OR expires_at > ?)
             LIMIT 1",
            [$userId, $now]
        );
        if ($hasAll) {
            $all = Database::fetchAll('SELECT id FROM tests WHERE is_active = 1');
            return array_map(static fn(array $r): int => (int)$r['id'], $all);
        }

        $rows = Database::fetchAll(
            "SELECT DISTINCT target_id FROM user_entitlements
             WHERE user_id = ? AND entitlement_type IN ('test_full_access','test_full_report') AND status = 'active'
               AND target_id IS NOT NULL AND (expires_at IS NULL OR expires_at > ?)",
            [$userId, $now]
        );
        return array_map(static fn(array $r): int => (int)$r['target_id'], $rows);
    }

    public static function grant(
        int $userId,
        string $type,
        ?int $targetId,
        ?int $orderId = null,
        string $grantedBy = 'purchase',
        ?int $durationDays = null,
        ?int $adminUserId = null,
        ?string $modalityCode = null
    ): int {
        // Normalize legacy test_full_report -> test_full_access
        if ($type === 'test_full_report') {
            $type = 'test_full_access';
        }
        // Avoid duplicate permanent grants
        if ($durationDays === null && self::hasEntitlement($userId, $type, $targetId)) {
            return 0;
        }

        $now = gmdate('Y-m-d H:i:s');
        $expiresAt = ($durationDays !== null && $durationDays > 0)
            ? gmdate('Y-m-d H:i:s', time() + ($durationDays * 86400))
            : null;

        Database::query(
            "INSERT INTO user_entitlements (user_id, entitlement_type, target_id, modality_code, source_order_id, granted_by, granted_by_admin_id, status, starts_at, expires_at, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?, ?, ?)",
            [$userId, $type, $targetId, $modalityCode, $orderId, $grantedBy, $adminUserId, $now, $expiresAt, $now]
        );

        return Database::lastInsertId();
    }

    public static function grantFromProduct(int $userId, int $productId, ?int $orderId, string $grantedBy = 'purchase'): void
    {
        $product = Database::fetchOne('SELECT duration_days FROM products WHERE id = ?', [$productId]);
        $defaultDuration = $product && $product['duration_days'] !== null ? (int)$product['duration_days'] : null;

        $items = Database::fetchAll('SELECT item_type, target_id, modality_code, duration_days_override FROM product_items WHERE product_id = ?', [$productId]);
        foreach ($items as $item) {
            $itemType = (string)$item['item_type'];
            $targetId = $item['target_id'] !== null ? (int)$item['target_id'] : null;
            $modCode  = !empty($item['modality_code']) ? (string)$item['modality_code'] : ($itemType === 'test_full_report' ? 'full' : null);
            $dur = $item['duration_days_override'] !== null
                ? (int)$item['duration_days_override']
                : ($itemType === 'program' ? $defaultDuration : null);

            self::grant($userId, $itemType, $targetId, $orderId, $grantedBy, $dur, null, $modCode);
        }
    }

    public static function revoke(int $entitlementId, string $reason): void
    {
        Database::query(
            "UPDATE user_entitlements SET status = 'revoked', revoked_reason = ? WHERE id = ?",
            [substr($reason, 0, 255), $entitlementId]
        );
    }

    public static function revokeByOrder(int $orderId, string $reason): void
    {
        Database::query(
            "UPDATE user_entitlements SET status = 'revoked', revoked_reason = ? WHERE source_order_id = ? AND status = 'active'",
            [substr($reason, 0, 255), $orderId]
        );
    }

    public static function listForUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT * FROM user_entitlements WHERE user_id = ? ORDER BY created_at DESC',
            [$userId]
        );
    }
}

