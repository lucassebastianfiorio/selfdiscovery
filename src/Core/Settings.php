<?php
declare(strict_types=1);

namespace App\Core;

final class Settings
{
    private static ?array $cache = null;

    private static function loadAll(): void
    {
        if (self::$cache !== null) {
            return;
        }
        self::$cache = [];
        try {
            $rows = Database::fetchAll('SELECT option_key, option_value, is_encrypted FROM settings');
            foreach ($rows as $row) {
                $val = (string)($row['option_value'] ?? '');
                if ((int)$row['is_encrypted'] === 1 && $val !== '') {
                    $val = Security::decrypt($val);
                }
                self::$cache[$row['option_key']] = $val;
            }
        } catch (\Throwable $e) {
            self::$cache = [];
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::loadAll();
        return array_key_exists($key, self::$cache) ? self::$cache[$key] : $default;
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
        self::$cache[$key] = $value;
    }
}

