<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\I18n;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Services\AuthService;

final class AuthController
{
    public function showLogin(Request $request): void
    {
        $next = $this->sanitizeNext((string)$request->query('next', ''));
        if (AuthService::isLoggedIn()) {
            Response::redirect($this->resolvePostAuthUrl($request, $next));
        }

        Response::view('auth/login', [
            'request'   => $request,
            'pageTitle' => I18n::getInstance()->t('auth_login_title'),
            'error'     => null,
            'oldEmail'  => '',
            'next'      => $next,
        ]);
    }

    public function login(Request $request): void
    {
        $i18n = I18n::getInstance();
        $next = $this->sanitizeNext($request->string('next'));

        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::view('auth/login', [
                'request'   => $request,
                'pageTitle' => $i18n->t('auth_login_title'),
                'error'     => $i18n->t('auth_err_csrf'),
                'oldEmail'  => $request->string('email'),
                'next'      => $next,
            ], 'layouts/public', 403);
        }

        $result = AuthService::login($request);
        if (!$result['ok']) {
            Response::view('auth/login', [
                'request'   => $request,
                'pageTitle' => $i18n->t('auth_login_title'),
                'error'     => $result['error'],
                'oldEmail'  => $request->string('email'),
                'next'      => $next,
            ], 'layouts/public', 422);
        }

        if (($result['claim']['token_status'] ?? '') === 'owned_by_other') {
            unset($_SESSION['_pending_checkout']);
            Security::flash('error', $request->lang() === 'es'
                ? 'Ese resultado pertenece a otra cuenta y no puede asociarse a tu usuario.'
                : 'That result belongs to another account and cannot be attached to your user.');
            Response::redirect(App::getInstance()->url('/account', $request->lang()));
        }

        Response::redirect($this->resolvePostAuthUrl($request, $next));
    }

    public function showRegister(Request $request): void
    {
        $next = $this->sanitizeNext((string)$request->query('next', ''));
        if (AuthService::isLoggedIn()) {
            Response::redirect($this->resolvePostAuthUrl($request, $next));
        }

        Response::view('auth/register', [
            'request'   => $request,
            'pageTitle' => I18n::getInstance()->t('auth_register_title'),
            'error'     => null,
            'old'       => [],
            'next'      => $next,
        ]);
    }

    public function register(Request $request): void
    {
        $i18n = I18n::getInstance();
        $next = $this->sanitizeNext($request->string('next'));
        $old = [
            'first_name' => $request->string('first_name'),
            'last_name'  => $request->string('last_name'),
            'email'      => $request->string('email'),
        ];

        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::view('auth/register', [
                'request'   => $request,
                'pageTitle' => $i18n->t('auth_register_title'),
                'error'     => $i18n->t('auth_err_csrf'),
                'old'       => $old,
                'next'      => $next,
            ], 'layouts/public', 403);
        }

        $result = AuthService::register($request);
        if (!$result['ok']) {
            Response::view('auth/register', [
                'request'   => $request,
                'pageTitle' => $i18n->t('auth_register_title'),
                'error'     => $result['error'],
                'old'       => $old,
                'next'      => $next,
            ], 'layouts/public', 422);
        }

        Security::flash('success', $i18n->t('auth_welcome_flash'));
        if (($result['claim']['token_status'] ?? '') === 'owned_by_other') {
            unset($_SESSION['_pending_checkout']);
            Security::flash('error', $request->lang() === 'es'
                ? 'Ese resultado pertenece a otra cuenta y no puede asociarse a tu usuario.'
                : 'That result belongs to another account and cannot be attached to your user.');
            Response::redirect(App::getInstance()->url('/account', $request->lang()));
        }

        Response::redirect($this->resolvePostAuthUrl($request, $next));
    }

    public function logout(Request $request): void
    {
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::abort(403);
        }
        AuthService::logout($request);
        Security::flash('success', I18n::getInstance()->t('auth_logout_flash'));
        Response::redirect(App::getInstance()->url('/', $request->lang()));
    }

    public function showForgot(Request $request): void
    {
        Response::view('auth/forgot', [
            'request'   => $request,
            'pageTitle' => I18n::getInstance()->t('auth_forgot_title'),
            'error'     => null,
            'success'   => null,
        ]);
    }

    public function sendReset(Request $request): void
    {
        $i18n = I18n::getInstance();
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::view('auth/forgot', [
                'request'   => $request,
                'pageTitle' => $i18n->t('auth_forgot_title'),
                'error'     => $i18n->t('auth_err_csrf'),
                'success'   => null,
            ], 'layouts/public', 403);
        }

        $result = AuthService::requestPasswordReset($request);
        Response::view('auth/forgot', [
            'request'   => $request,
            'pageTitle' => $i18n->t('auth_forgot_title'),
            'error'     => $result['ok'] ? null : $result['error'],
            'success'   => $result['ok'] ? $result['message'] : null,
        ]);
    }

    public function showReset(Request $request): void
    {
        Response::view('auth/reset', [
            'request'   => $request,
            'pageTitle' => I18n::getInstance()->t('auth_reset_title'),
            'token'     => (string)$request->query('token', ''),
            'error'     => null,
        ]);
    }

    public function resetPassword(Request $request): void
    {
        $i18n = I18n::getInstance();
        $token = $request->string('token');

        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::view('auth/reset', [
                'request'   => $request,
                'pageTitle' => $i18n->t('auth_reset_title'),
                'token'     => $token,
                'error'     => $i18n->t('auth_err_csrf'),
            ], 'layouts/public', 403);
        }

        $result = AuthService::confirmPasswordReset($request);
        if (!$result['ok']) {
            Response::view('auth/reset', [
                'request'   => $request,
                'pageTitle' => $i18n->t('auth_reset_title'),
                'token'     => $token,
                'error'     => $result['error'],
            ], 'layouts/public', 422);
        }

        Security::flash('success', $result['message']);
        Response::redirect(App::getInstance()->url('/login', $request->lang()));
    }

    /**
     * Allow only safe internal relative paths (prevents Open Redirect attacks).
     */
    private function sanitizeNext(string $next): string
    {
        $next = trim($next);
        if ($next === '' || $next[0] !== '/' || str_starts_with($next, '//') || str_contains($next, "\r") || str_contains($next, "\n")) {
            return '';
        }
        return $next;
    }

    private function resolvePostAuthUrl(Request $request, string $next): string
    {
        $app = App::getInstance();
        $lang = $request->lang();
        $current = AuthService::currentUser();

        // Admins do not use a regular user account; route directly to /admin
        if ($current !== null && ($current['role'] ?? '') === 'admin') {
            unset($_SESSION['_pending_checkout']);
            if ($next !== '' && str_starts_with($next, '/admin')) {
                return $app->url($next, $lang);
            }
            return $app->url('/admin', $lang);
        }

        if ($next !== '') {
            return $app->url($next, $lang);
        }

        $pending = $_SESSION['_pending_checkout'] ?? null;
        if (is_array($pending) && !empty($pending['product']) && (time() - (int)($pending['ts'] ?? 0)) < 7200) {
            $qs = 'product=' . urlencode((string)$pending['product']);
            if (!empty($pending['result'])) {
                $qs .= '&result=' . urlencode((string)$pending['result']);
            }
            return $app->url('/checkout?' . $qs, $lang);
        }

        return $app->url('/account', $lang);
    }
}

