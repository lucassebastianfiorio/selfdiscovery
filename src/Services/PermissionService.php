<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Response;

/**
 * Decoupled capability-based permission layer.
 * V1 uses strictly two roles: 'admin' (full admin capabilities) and 'user' (end-user capabilities).
 * Structured so granular permissions and intermediate roles can be added in V2 without refactoring controllers.
 */
final class PermissionService
{
    private const ROLE_CAPABILITIES = [
        'admin' => [
            'admin.dashboard',
            'admin.tests.manage',
            'admin.modalities.manage',
            'admin.questions.manage',
            'admin.methodology.manage',
            'admin.pricing.manage',
            'admin.products.manage',
            'admin.orders.manage',
            'admin.orders.refund',
            'admin.entitlements.manage',
            'admin.users.manage',
            'admin.analytics.view',
            'admin.settings.manage',
            'admin.audit.view',
            'user.portal',
        ],
        'user' => [
            'user.portal',
            'user.tests.take',
            'user.results.view_own',
            'user.purchases.manage_own',
            'user.privacy.manage_own',
        ],
    ];

    public static function can(?array $user, string $capability): bool
    {
        if ($user === null || (int)($user['is_active'] ?? 0) !== 1) {
            return false;
        }
        $role = (string)($user['role'] ?? 'user');
        $caps = self::ROLE_CAPABILITIES[$role] ?? [];
        return in_array($capability, $caps, true);
    }

    public static function requireCapability(?array $user, string $capability): void
    {
        if (!self::can($user, $capability)) {
            Response::abort(403);
        }
    }
}

