<?php
declare(strict_types=1);

namespace App\Core;

final class Security
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        $cookiePath = App::getInstance()->basePath();
        if ($cookiePath === '') {
            $cookiePath = '/';
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => $cookiePath,
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_name('SDT_SESS');
        session_start();

        $now = time();
        if (!isset($_SESSION['_created_at'])) {
            $_SESSION['_created_at'] = $now;
            $_SESSION['_rotated_at'] = $now;
            $_SESSION['_last_activity'] = $now;
            return;
        }

        // Enforce absolute (24h) and idle timeouts (45m admin / 2h user) for authenticated sessions
        if (!empty($_SESSION['user_id'])) {
            $isAdminSess = !empty($_SESSION['_is_admin']);
            $idleMax = $isAdminSess ? 2700 : 7200;
            $absMax  = 86400;
            $created = (int)($_SESSION['_created_at'] ?? $now);
            $lastAct = (int)($_SESSION['_last_activity'] ?? $now);

            if (($now - $created) > $absMax || ($now - $lastAct) > $idleMax) {
                $_SESSION = [];
                session_regenerate_id(true);
                $_SESSION['_created_at'] = $now;
                $_SESSION['_rotated_at'] = $now;
                $_SESSION['_last_activity'] = $now;
                return;
            }
        }

        // Periodic session ID rotation every 15 minutes
        if (($now - (int)($_SESSION['_rotated_at'] ?? $now)) > 900) {
            session_regenerate_id(true);
            $_SESSION['_rotated_at'] = $now;
        }

        $_SESSION['_last_activity'] = $now;
    }

    public static function regenerateSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            $now = time();
            $_SESSION['_created_at'] = $now;
            $_SESSION['_rotated_at'] = $now;
            $_SESSION['_last_activity'] = $now;
        }
    }

    public static function releaseSessionLock(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        self::startSession();
        $expected = $_SESSION['_csrf_token'] ?? '';
        if (!is_string($expected) || $expected === '' || !is_string($token) || $token === '') {
            return false;
        }
        return hash_equals($expected, $token);
    }

    public static function hashPassword(string $password): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_hash($password, $algo);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public static function needsRehash(string $hash): bool
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_needs_rehash($hash, $algo);
    }

    private static function appKey(): string
    {
        $key = trim((string)App::getInstance()->config('app.key', ''));
        if (strlen($key) < 32 || str_starts_with($key, 'CHANGE_ME_')) {
            throw new \RuntimeException('Invalid or unconfigured app.key.');
        }
        return $key;
    }

    public static function hmac(string $value): string
    {
        return hash_hmac('sha256', $value, self::appKey());
    }

    public static function randomToken(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public static function encrypt(string $plaintext): string
    {
        if ($plaintext === '') {
            return '';
        }
        $key = hash('sha256', self::appKey(), true);
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($ciphertext === false) {
            throw new \RuntimeException('Encryption failed.');
        }
        return base64_encode($iv . $tag . $ciphertext);
    }

    public static function decrypt(string $encoded): string
    {
        if ($encoded === '') {
            return '';
        }
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) < 28) {
            return '';
        }
        $key = hash('sha256', self::appKey(), true);
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ciphertext = substr($raw, 28);
        $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return $plain === false ? '' : $plain;
    }

    public static function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Strict allowlist HTML sanitizer: keeps only safe structural tags and strips ALL attributes.
     */
    public static function sanitizeHtml(string $html): string
    {
        if ($html === '') {
            return '';
        }
        $allowedTags = ['p', 'strong', 'em', 'ul', 'ol', 'li', 'br'];
        if (!class_exists(\DOMDocument::class)) {
            $stripped = strip_tags($html, '<p><strong><em><ul><ol><li><br>');
            return (string)preg_replace('/<(\w+)(\s+[^>]*)?>/i', '<$1>', $stripped);
        }

        $prev = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div>' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $wrapper = $dom->getElementsByTagName('div')->item(0);
        if (!$wrapper) {
            return self::e(strip_tags($html));
        }

        $cleanNode = static function (\DOMNode $node) use (&$cleanNode, $allowedTags): string {
            if ($node->nodeType === XML_TEXT_NODE) {
                return htmlspecialchars($node->nodeValue ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }
            if ($node->nodeType !== XML_ELEMENT_NODE) {
                return '';
            }
            $tag = strtolower($node->nodeName);
            if ($tag === 'script' || $tag === 'style' || $tag === 'iframe' || $tag === 'object') {
                return '';
            }
            $inner = '';
            foreach ($node->childNodes as $child) {
                $inner .= $cleanNode($child);
            }
            if (!in_array($tag, $allowedTags, true)) {
                return $inner;
            }
            if ($tag === 'br') {
                return '<br>';
            }
            return '<' . $tag . '>' . $inner . '</' . $tag . '>';
        };

        $out = '';
        foreach ($wrapper->childNodes as $child) {
            $out .= $cleanNode($child);
        }
        return $out;
    }

    /**
     * Atomic fixed-window rate limiting backed by cache_store.
     * Returns true if allowed, false if limit exceeded.
     */
    public static function checkRateLimit(string $bucket, int $maxAttempts, int $windowSeconds): bool
    {
        $key = 'rl_' . substr(hash('sha256', $bucket), 0, 48);
        $now = gmdate('Y-m-d H:i:s');
        $nextExp = gmdate('Y-m-d H:i:s', time() + $windowSeconds);

        Database::query(
            "INSERT INTO cache_store (cache_key, cache_value, expires_at)
             VALUES (?, '1', ?)
             ON DUPLICATE KEY UPDATE
               cache_value = IF(expires_at IS NOT NULL AND expires_at <= ?, '1', CAST(CAST(cache_value AS UNSIGNED) + 1 AS CHAR)),
               expires_at  = IF(expires_at IS NOT NULL AND expires_at <= ?, ?, expires_at)",
            [$key, $nextExp, $now, $now, $nextExp]
        );

        $current = (int)Database::fetchValue('SELECT cache_value FROM cache_store WHERE cache_key = ? LIMIT 1', [$key]);
        return $current <= $maxAttempts;
    }

    public static function clearRateLimit(string $bucket): void
    {
        $key = 'rl_' . substr(hash('sha256', $bucket), 0, 48);
        Cache::deleteDb($key);
    }

    public static function flash(string $type, string $message): void
    {
        self::startSession();
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    public static function pullFlashes(): array
    {
        self::startSession();
        $flashes = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($flashes) ? $flashes : [];
    }
}

