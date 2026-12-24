<?php
declare(strict_types=1);

/**
 * Cron Job horario (cPanel):
 * 0 * * * * /usr/local/bin/php /ruta/al/proyecto/cron/cleanup.php >/dev/null 2>&1
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once dirname(__DIR__) . '/src/Core/App.php';

use App\Core\App;
use App\Core\Cache;
use App\Core\Database;

$app = App::boot(dirname(__DIR__));
if (!$app->isInstalled()) {
    exit(0);
}

$nowUtc = gmdate('Y-m-d H:i:s');
$cutoff30d = gmdate('Y-m-d H:i:s', time() - (30 * 86400));

// 1. Limpiar caché vencida en BD
$purgedDb = Cache::purgeExpiredDb();

// 2. Limpiar tokens de recuperación de contraseña expirados
$clearedResets = Database::query(
    'UPDATE users SET reset_token_hash = NULL, reset_expiry = NULL WHERE reset_expiry IS NOT NULL AND reset_expiry <= ?',
    [$nowUtc]
)->rowCount();

// 3. Marcar invitaciones de pareja expiradas
$expiredInvites = Database::query(
    "UPDATE partner_invitations SET status = 'expired' WHERE status = 'pending' AND expires_at <= ?",
    [$nowUtc]
)->rowCount();

// 4. Expirar entitlements temporales vencidos (los permanentes tienen expires_at IS NULL y nunca vencen)
$expiredEnts = Database::query(
    "UPDATE user_entitlements SET status = 'expired' WHERE status = 'active' AND expires_at IS NOT NULL AND expires_at <= ?",
    [$nowUtc]
)->rowCount();

// 5. Eliminar intentos anónimos abandonados mayores a 30 días, preservando siempre los vinculados a órdenes pendientes
$purgedAttempts = Database::query(
    "DELETE FROM test_attempts
     WHERE user_id IS NULL
       AND status != 'completed'
       AND last_activity_at < ?
       AND NOT EXISTS (
           SELECT 1 FROM test_results r
           INNER JOIN orders o ON o.context_result_id = r.id
           WHERE r.attempt_id = test_attempts.id AND o.status = 'pending'
       )",
    [$cutoff30d]
)->rowCount();

// 5b. Purgar eventos granulares question_answered mayores a 90 días para mantener ágil analytics_events
$cutoff90d = gmdate('Y-m-d H:i:s', time() - (90 * 86400));
$purgedAnalytics = Database::query(
    "DELETE FROM analytics_events WHERE event_name = 'question_answered' AND created_at < ? LIMIT 50000",
    [$cutoff90d]
)->rowCount();

// 6. Limpiar archivos de caché vencidos en storage/cache/
$purgedFiles = 0;
$cacheDir = $app->rootPath('storage/cache');
if (is_dir($cacheDir)) {
    foreach (glob($cacheDir . '/*.json') ?: [] as $file) {
        $raw = @file_get_contents($file);
        if ($raw === false) {
            continue;
        }
        $decoded = json_decode($raw, true);
        if (is_array($decoded) && !empty($decoded['exp']) && (int)$decoded['exp'] <= time()) {
            if (@unlink($file)) {
                $purgedFiles++;
            }
        }
    }
}

echo sprintf(
    "[%s] Cleanup OK — cache_db:%d resets:%d invites:%d ents:%d anon_attempts:%d analytics:%d files:%d\n",
    $nowUtc,
    $purgedDb,
    $clearedResets,
    $expiredInvites,
    $expiredEnts,
    $purgedAttempts,
    $purgedAnalytics,
    $purgedFiles
);
