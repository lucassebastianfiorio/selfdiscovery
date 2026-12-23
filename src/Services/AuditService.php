<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class AuditService
{
    public static function log(
        ?int $actorUserId,
        string $action,
        string $entityType,
        ?int $entityId,
        string $ipHash,
        array $metadata = [],
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        try {
            Database::query(
                'INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, ip_hash, metadata_json, old_values_json, new_values_json, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $actorUserId,
                    substr($action, 0, 80),
                    substr($entityType, 0, 50),
                    $entityId,
                    $ipHash,
                    empty($metadata) ? null : json_encode($metadata, JSON_UNESCAPED_UNICODE),
                    $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
                    $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
                    gmdate('Y-m-d H:i:s'),
                ]
            );
        } catch (\Throwable $e) {
            error_log('AuditService error: ' . $e->getMessage());
        }
    }
}
