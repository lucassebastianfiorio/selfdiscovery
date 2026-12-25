<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\I18n;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Core\Validator;
use App\Engine\AnswerRepository;
use App\Models\User;

final class AuthService
{
    public static function currentUser(): ?array
    {
        Security::startSession();
        $userId = $_SESSION['user_id'] ?? null;
        if (!is_int($userId) && !ctype_digit((string)$userId)) {
            return null;
        }
        static $cached = null;
        if ($cached !== null && (int)$cached['id'] === (int)$userId) {
            return $cached;
        }
        $user = User::findById((int)$userId);
        if ($user === null || (int)$user['is_active'] !== 1) {
            self::logout();
            return null;
        }
        if (!empty($user['password_changed_at']) && isset($_SESSION['_auth_at'])) {
            $pwTs = strtotime((string)$user['password_changed_at'] . ' UTC');
            if ($pwTs !== false && (int)$_SESSION['_auth_at'] < $pwTs) {
                self::logout();
                return null;
            }
        }
        $cached = $user;
        return $user;
    }

    public static function isLoggedIn(): bool
    {
        return self::currentUser() !== null;
    }

    public static function requireAuth(Request $request): array
    {
        $user = self::currentUser();
        if ($user === null) {
            $loginUrl = App::getInstance()->url('/login', $request->lang());
            Response::redirect($loginUrl);
        }
        return $user;
    }

    public static function requireAdmin(Request $request): array
    {
        $user = self::requireAuth($request);
        if ($user['role'] !== 'admin') {
            Response::abort(403);
        }
        return $user;
    }

    public static function register(Request $request): array
    {
        $i18n = I18n::getInstance();
        $ipHash = $request->ipHash();

        if (!Security::checkRateLimit('register_ip_' . $ipHash, 5, 3600)) {
            return ['ok' => false, 'error' => $i18n->t('auth_rate_limited')];
        }

        $firstName = $request->string('first_name');
        $lastName  = $request->string('last_name');
        $email     = strtolower($request->string('email'));
        $password  = (string)$request->input('password', '');
        $confirm   = (string)$request->input('password_confirm', '');
        $terms     = (string)$request->input('accept_terms', '') === '1';

        if (!Validator::name($firstName)) {
            return ['ok' => false, 'error' => $i18n->t('auth_err_name')];
        }
        if (!Validator::email($email)) {
            return ['ok' => false, 'error' => $i18n->t('auth_err_email')];
        }
        if (!Validator::password($password)) {
            return ['ok' => false, 'error' => $i18n->t('auth_err_password_min')];
        }
        if ($password !== $confirm) {
            return ['ok' => false, 'error' => $i18n->t('auth_err_password_match')];
        }
        if (!$terms) {
            return ['ok' => false, 'error' => $i18n->t('auth_err_terms')];
        }

        if (User::findByEmail($email) !== null) {
            return ['ok' => false, 'error' => $i18n->t('auth_err_email_exists')];
        }

        $userId = User::create([
            'email'         => $email,
            'password_hash' => Security::hashPassword($password),
            'first_name'    => $firstName,
            'last_name'     => $lastName,
            'lang'          => $request->lang(),
            'role'          => 'user',
        ]);

        User::recordConsent($userId, 'terms', '1.0', $ipHash);
        User::recordConsent($userId, 'privacy', '1.0', $ipHash);

        AuditService::log($userId, 'user_registered', 'user', $userId, $ipHash);

        self::establishSession($userId, $request->lang(), 'user');
        $pendingResult = (string)($_SESSION['_pending_checkout']['result'] ?? '');
        $claim = AnswerRepository::attachGuestRecordsToUser($userId, $pendingResult !== '' ? $pendingResult : null);

        return ['ok' => true, 'user_id' => $userId, 'claim' => $claim];
    }

    public static function login(Request $request): array
    {
        $i18n = I18n::getInstance();
        $ipHash = $request->ipHash();
        $email = strtolower($request->string('email'));
        $password = (string)$request->input('password', '');

        if (!Security::checkRateLimit('login_ip_' . $ipHash, 10, 600)
            || ($email !== '' && !Security::checkRateLimit('login_email_' . $email, 5, 600))) {
            AuditService::log(null, 'login_rate_limited', 'user', null, $ipHash);
            return ['ok' => false, 'error' => $i18n->t('auth_rate_limited')];
        }

        if (!Validator::email($email) || $password === '') {
            return ['ok' => false, 'error' => $i18n->t('auth_err_invalid_credentials')];
        }

        $user = User::findByEmail($email);
        if ($user === null || (int)$user['is_active'] !== 1 || !Security::verifyPassword($password, (string)$user['password_hash'])) {
            AuditService::log($user['id'] ?? null, 'login_failed', 'user', $user['id'] ?? null, $ipHash);
            return ['ok' => false, 'error' => $i18n->t('auth_err_invalid_credentials')];
        }

        if (Security::needsRehash((string)$user['password_hash'])) {
            User::updatePassword((int)$user['id'], Security::hashPassword($password));
        }

        Security::clearRateLimit('login_email_' . $email);
        User::updateLastLogin((int)$user['id']);
        AuditService::log((int)$user['id'], 'login_success', 'user', (int)$user['id'], $ipHash);

        self::establishSession((int)$user['id'], (string)$user['lang'], (string)$user['role']);
        $pendingResult = (string)($_SESSION['_pending_checkout']['result'] ?? '');
        $claim = AnswerRepository::attachGuestRecordsToUser((int)$user['id'], $pendingResult !== '' ? $pendingResult : null);

        return ['ok' => true, 'user' => $user, 'claim' => $claim];
    }

    public static function logout(Request $request = null): void
    {
        Security::startSession();
        $uid = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
        if ($uid !== null && $request !== null) {
            AuditService::log($uid, 'logout', 'user', $uid, $request->ipHash());
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        // Expire SDT_GUEST cookie as well so shared devices never leak guest session hashes across logins
        if (!headers_sent()) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
            $cookiePath = App::getInstance()->basePath();
            if ($cookiePath === '') {
                $cookiePath = '/';
            }
            setcookie('SDT_GUEST', '', [
                'expires'  => time() - 42000,
                'path'     => $cookiePath,
                'domain'   => '',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        unset($_COOKIE['SDT_GUEST']);
        AnswerRepository::resetGuestCache();
        session_destroy();
    }

    public static function requestPasswordReset(Request $request): array
    {
        $i18n = I18n::getInstance();
        $ipHash = $request->ipHash();
        $email = strtolower($request->string('email'));

        if (!Security::checkRateLimit('reset_ip_' . $ipHash, 5, 600)) {
            return ['ok' => false, 'error' => $i18n->t('auth_rate_limited')];
        }
        if (!Validator::email($email)) {
            return ['ok' => false, 'error' => $i18n->t('auth_err_email')];
        }

        $user = User::findByEmail($email);
        if ($user !== null && (int)$user['is_active'] === 1) {
            $rawToken = Security::randomToken(32);
            $tokenHash = hash('sha256', $rawToken);
            $expiresAt = gmdate('Y-m-d H:i:s', time() + 3600); // 1 hora UTC
            User::setResetToken((int)$user['id'], $tokenHash, $expiresAt);

            $lang = (string)$user['lang'];
            $resetUrl = App::getInstance()->url('/reset-password?token=' . urlencode($rawToken), $lang);
            $subject = $lang === 'es'
                ? 'Restablece tu contraseña'
                : 'Reset your password';

            EmailService::sendTemplate($email, $subject, 'reset-password', [
                'firstName' => (string)$user['first_name'],
                'resetUrl'  => $resetUrl,
                'lang'      => $lang,
            ]);

            AuditService::log((int)$user['id'], 'password_reset_requested', 'user', (int)$user['id'], $ipHash);
        }

        // Siempre devolver éxito genérico para no filtrar existencia de cuentas
        return ['ok' => true, 'message' => $i18n->t('auth_reset_sent')];
    }

    public static function confirmPasswordReset(Request $request): array
    {
        $i18n = I18n::getInstance();
        if (!Security::checkRateLimit('reset_confirm_ip_' . $request->ipHash(), 10, 900)) {
            return ['ok' => false, 'error' => $i18n->t('auth_rate_limited')];
        }
        $rawToken = $request->string('token');
        $password = (string)$request->input('password', '');
        $confirm  = (string)$request->input('password_confirm', '');

        if ($rawToken === '') {
            return ['ok' => false, 'error' => $i18n->t('auth_reset_invalid')];
        }
        if (!Validator::password($password)) {
            return ['ok' => false, 'error' => $i18n->t('auth_err_password_min')];
        }
        if ($password !== $confirm) {
            return ['ok' => false, 'error' => $i18n->t('auth_err_password_match')];
        }

        $tokenHash = hash('sha256', $rawToken);
        $user = User::findByResetTokenHash($tokenHash);

        if ($user === null || empty($user['reset_expiry']) || strtotime($user['reset_expiry'] . ' UTC') <= time()) {
            return ['ok' => false, 'error' => $i18n->t('auth_reset_invalid')];
        }

        User::updatePassword((int)$user['id'], Security::hashPassword($password));
        AuditService::log((int)$user['id'], 'password_reset_completed', 'user', (int)$user['id'], $request->ipHash());

        return ['ok' => true, 'message' => $i18n->t('auth_reset_success')];
    }

    private static function establishSession(int $userId, string $lang, string $role = 'user'): void
    {
        Security::startSession();
        Security::regenerateSession();
        $_SESSION['user_id'] = $userId;
        $_SESSION['_is_admin'] = ($role === 'admin');
        $_SESSION['_auth_at'] = time();
        $_SESSION['user_lang'] = in_array($lang, ['en', 'es'], true) ? $lang : 'en';
    }
}

