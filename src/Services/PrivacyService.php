<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class PrivacyService
{
    public static function exportUserData(int $userId): array
    {
        $user = Database::fetchOne(
            'SELECT id, email, first_name, last_name, lang, created_at, last_login_at FROM users WHERE id = ?',
            [$userId]
        );
        $consents = Database::fetchAll(
            'SELECT consent_type, consent_version, accepted_at FROM user_consents WHERE user_id = ? ORDER BY accepted_at DESC',
            [$userId]
        );
        $results = Database::fetchAll(
            'SELECT result_token, test_id, test_version_id, lang, primary_code, scores_json, percentages_json, created_at
             FROM test_results WHERE user_id = ? ORDER BY created_at DESC',
            [$userId]
        );
        $orders = Database::fetchAll(
            'SELECT order_number, currency, total_amount, gateway, status, created_at, paid_at
             FROM orders WHERE user_id = ? ORDER BY created_at DESC',
            [$userId]
        );
        $entitlements = Database::fetchAll(
            'SELECT entitlement_type, target_id, status, starts_at, expires_at
             FROM user_entitlements WHERE user_id = ? ORDER BY created_at DESC',
            [$userId]
        );

        return [
            'exported_at_utc' => gmdate('Y-m-d H:i:s'),
            'profile'         => $user,
            'consents'        => $consents,
            'results'         => $results,
            'orders'          => $orders,
            'entitlements'    => $entitlements,
        ];
    }

    /**
     * Deletes personal data while preserving anonymized accounting integrity on orders.
     */
    public static function deleteAccount(int $userId, string $ipHash): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $anonEmail = 'deleted_' . $userId . '_' . bin2hex(random_bytes(4)) . '@deleted.local';

        Database::transaction(function () use ($userId, $anonEmail, $now): void {
            // Unlink any couple profiles
            Database::query("UPDATE couple_links SET status = 'unlinked' WHERE user_a_id = ? OR user_b_id = ?", [$userId, $userId]);
            // Delete individual answers and attempts
            Database::query('DELETE FROM test_attempts WHERE user_id = ?', [$userId]);
            Database::query('DELETE FROM test_results WHERE user_id = ?', [$userId]);
            Database::query('DELETE FROM partner_invitations WHERE inviter_user_id = ?', [$userId]);
            Database::query('DELETE FROM user_consents WHERE user_id = ?', [$userId]);
            Database::query('DELETE FROM user_entitlements WHERE user_id = ?', [$userId]);
            // Anonymize user row so orders FK remains valid for legal accounting
            Database::query(
                "UPDATE users
                 SET email = ?, password_hash = '', first_name = 'Deleted', last_name = '',
                     reset_token_hash = NULL, reset_expiry = NULL, is_active = 0, deleted_at = ?, updated_at = ?
                 WHERE id = ?",
                [$anonEmail, $now, $now, $userId]
            );
        });

        AuditService::log(null, 'account_deleted', 'user', $userId, $ipHash);
    }
}

