<?php
declare(strict_types=1);

namespace App\Core;

final class Cache
{
    public static function getDb(string $key, mixed $default = null): mixed
    {
        $row = Database::fetchOne(
            'SELECT cache_value, expires_at FROM cache_store WHERE cache_key = ? LIMIT 1',
            [$key]
        );
        if ($row === null) {
            return $default;
        }
        if ($row['expires_at'] !== null && strtotime($row['expires_at'] . ' UTC') <= time()) {
            self::deleteDb($key);
            return $default;
        }
        return $row['cache_value'];
    }

    public static function setDb(string $key, string $value, ?int $ttlSeconds = 3600): void
    {
        $expiresAt = $ttlSeconds !== null ? gmdate('Y-m-d H:i:s', time() + $ttlSeconds) : null;
        Database::query(
            'INSERT INTO cache_store (cache_key, cache_value, expires_at)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE cache_value = VALUES(cache_value), expires_at = VALUES(expires_at)',
            [$key, $value, $expiresAt]
        );
    }

    public static function deleteDb(string $key): void
    {
        Database::query('DELETE FROM cache_store WHERE cache_key = ?', [$key]);
    }

    public static function purgeExpiredDb(): int
    {
        $stmt = Database::query(
            'DELETE FROM cache_store WHERE expires_at IS NOT NULL AND expires_at <= ?',
            [gmdate('Y-m-d H:i:s')]
        );
        return $stmt->rowCount();
    }

    public static function getFile(string $key, mixed $default = null): mixed
    {
        $file = self::filePath($key);
        if (!is_file($file)) {
            return $default;
        }
        $raw = file_get_contents($file);
        if ($raw === false) {
            return $default;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !array_key_exists('data', $decoded)) {
            return $default;
        }
        if (!empty($decoded['exp']) && (int)$decoded['exp'] <= time()) {
            @unlink($file);
            return $default;
        }
        return $decoded['data'];
    }

    public static function setFile(string $key, mixed $data, ?int $ttlSeconds = 3600): void
    {
        $file = self::filePath($key);
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $payload = [
            'exp'  => $ttlSeconds !== null ? time() + $ttlSeconds : null,
            'data' => $data,
        ];
        file_put_contents($file, json_encode($payload, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    public static function deleteFile(string $key): void
    {
        $file = self::filePath($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private static function filePath(string $key): string
    {
        $safe = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key);
        return App::getInstance()->rootPath('storage/cache/' . $safe . '.json');
    }
}

