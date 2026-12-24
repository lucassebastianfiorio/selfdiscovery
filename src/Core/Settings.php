<?php
declare(strict_types=1);

namespace App\Core;

final class Settings
{
    private const PLAIN_CACHE_KEY = 'settings_plain_v1';

    private static ?array $plainCache = null;
    private static array $secretCache = [];

    private static function loadPlain(): void
    {
        if (self::$plainCache !== null) {
            return;
        }
        $cached = Cache::getFile(self::PLAIN_CACHE_KEY);
        if (is_array($cached)) {
            self::$plainCache = $cached;
            return;
        }
        self::$plainCache = [];
        try {
            $rows = Database::fetchAll('SELECT option_key, option_value FROM settings WHERE is_encrypted = 0');
            foreach ($rows as $row) {
                self::$plainCache[(string)$row['option_key']] = (string)($row['option_value'] ?? '');
            }
            Cache::setFile(self::PLAIN_CACHE_KEY, self::$plainCache, 3600);
        } catch (\Throwable $e) {
            self::$plainCache = [];
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::loadPlain();
        if (array_key_exists($key, self::$plainCache)) {
            return self::$plainCache[$key];
        }
        if (array_key_exists($key, self::$secretCache)) {
            return self::$secretCache[$key] !== null ? self::$secretCache[$key] : $default;
        }

        // Lazy-load and decrypt encrypted settings only when explicitly requested
        try {
            $row = Database::fetchOne(
                'SELECT option_value, is_encrypted FROM settings WHERE option_key = ? LIMIT 1',
                [$key]
            );
            if ($row === null) {
                self::$secretCache[$key] = null;
                return $default;
            }
            $val = (string)($row['option_value'] ?? '');
            if ((int)$row['is_encrypted'] === 1 && $val !== '') {
                $val = Security::decrypt($val);
            }
            self::$secretCache[$key] = $val;
            return $val;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public static function set(string $key, string $value, bool $encrypt = false): void
    {
        $stored = ($encrypt && $value !== '') ? Security::encrypt($value) : $value;
        Database::query(
            'INSERT INTO settings (option_key, option_value, is_encrypted, updated_at)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE option_value = VALUES(option_value), is_encrypted = VALUES(is_encrypted), updated_at = VALUES(updated_at)',
            [$key, $stored, $encrypt ? 1 : 0, gmdate('Y-m-d H:i:s')]
        );
        if ($encrypt) {
            if (self::$plainCache !== null) {
                unset(self::$plainCache[$key]);
            }
            self::$secretCache[$key] = $value;
        } else {
            if (self::$plainCache === null) {
                self::loadPlain();
            }
            self::$plainCache[$key] = $value;
            unset(self::$secretCache[$key]);
        }
        Cache::deleteFile(self::PLAIN_CACHE_KEY);
    }
}

