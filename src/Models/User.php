<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
    public static function findById(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT id, email, first_name, last_name, lang, role, email_verified_at, password_changed_at, is_active, deleted_at, last_login_at, created_at
             FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1',
            [$id]
        );
    }

    public static function findByEmail(string $email): ?array
    {
        return Database::fetchOne(
            'SELECT id, email, password_hash, first_name, last_name, lang, role, email_verified_at, reset_token_hash, reset_expiry, is_active, deleted_at, last_login_at
             FROM users WHERE email = ? AND deleted_at IS NULL LIMIT 1',
            [strtolower(trim($email))]
        );
    }

    public static function create(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        Database::query(
            'INSERT INTO users (email, password_hash, first_name, last_name, lang, role, is_active, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)',
            [
                strtolower(trim((string)$data['email'])),
                (string)$data['password_hash'],
                trim((string)$data['first_name']),
                trim((string)($data['last_name'] ?? '')),
                in_array($data['lang'] ?? 'en', ['en', 'es'], true) ? $data['lang'] : 'en',
                in_array($data['role'] ?? 'user', ['user', 'admin'], true) ? $data['role'] : 'user',
                $now,
                $now,
            ]
        );
        return Database::lastInsertId();
    }

    public static function updateLastLogin(int $userId): void
    {
        $now = gmdate('Y-m-d H:i:s');
        Database::query(
            'UPDATE users SET last_login_at = ?, updated_at = ? WHERE id = ?',
            [$now, $now, $userId]
        );
    }

    public static function updatePassword(int $userId, string $passwordHash): void
    {
        $now = gmdate('Y-m-d H:i:s');
        Database::query(
            'UPDATE users SET password_hash = ?, password_changed_at = ?, reset_token_hash = NULL, reset_expiry = NULL, updated_at = ? WHERE id = ?',
            [$passwordHash, $now, $now, $userId]
        );
    }

    public static function setResetToken(int $userId, string $tokenHash, string $expiresAtUtc): void
    {
        Database::query(
            'UPDATE users SET reset_token_hash = ?, reset_expiry = ?, updated_at = ? WHERE id = ?',
            [$tokenHash, $expiresAtUtc, gmdate('Y-m-d H:i:s'), $userId]
        );
    }

    public static function findByResetTokenHash(string $tokenHash): ?array
    {
        return Database::fetchOne(
            'SELECT id, email, first_name, lang, reset_expiry
             FROM users
             WHERE reset_token_hash = ? AND is_active = 1 AND deleted_at IS NULL LIMIT 1',
            [$tokenHash]
        );
    }

    public static function recordConsent(int $userId, string $type, string $version, string $ipHash): void
    {
        Database::query(
            'INSERT INTO user_consents (user_id, consent_type, consent_version, ip_hash, accepted_at)
             VALUES (?, ?, ?, ?, ?)',
            [$userId, $type, $version, $ipHash, gmdate('Y-m-d H:i:s')]
        );
    }
}

