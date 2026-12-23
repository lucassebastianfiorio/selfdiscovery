<?php
declare(strict_types=1);

namespace App\Engine;

/**
 * Evaluates commercial/public availability for tests, modalities, and products.
 * Never revokes access to already-owned entitlements or historical results.
 */
final class AvailabilityService
{
    public static function isAvailable(array $entity, ?int $nowTs = null): bool
    {
        $status = (string)($entity['availability_status'] ?? 'active');
        if (isset($entity['is_active']) && (int)$entity['is_active'] === 0 && $status !== 'scheduled') {
            return false;
        }
        if ($status === 'draft' || $status === 'inactive') {
            return false;
        }

        $now = $nowTs ?? time();
        if (!empty($entity['available_from'])) {
            $from = strtotime((string)$entity['available_from'] . ' UTC');
            if ($from !== false && $now < $from) {
                return false;
            }
        }
        if (!empty($entity['available_until'])) {
            $until = strtotime((string)$entity['available_until'] . ' UTC');
            if ($until !== false && $now >= $until) {
                return false;
            }
        }

        return true;
    }

    public static function statusLabel(array $entity, string $lang = 'en'): string
    {
        $status = (string)($entity['availability_status'] ?? 'active');
        $map = $lang === 'es'
            ? ['draft' => 'Borrador', 'active' => 'Activo', 'inactive' => 'Inactivo', 'scheduled' => 'Programado']
            : ['draft' => 'Draft', 'active' => 'Active', 'inactive' => 'Inactive', 'scheduled' => 'Scheduled'];
        return $map[$status] ?? ucfirst($status);
    }
}

