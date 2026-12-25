<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function sendSecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $csp = "default-src 'self'; object-src 'none'; worker-src 'none'; manifest-src 'self'; "
            . "script-src 'self' https://js.stripe.com https://sdk.mercadopago.com; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
            . "font-src 'self' https://fonts.gstatic.com; "
            . "img-src 'self' data: https:; "
            . "connect-src 'self' https://api.stripe.com https://api.mercadopago.com; "
            . "frame-src https://js.stripe.com https://hooks.stripe.com; "
            . "frame-ancestors 'none'; base-uri 'self'; "
            . "form-action 'self' https://checkout.stripe.com https://www.mercadopago.com.ar https://www.mercadopago.com;";
        if ($isHttps) {
            $csp .= ' upgrade-insecure-requests;';
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
        header('Content-Security-Policy: ' . $csp);
    }

    public static function sendNoCacheHeaders(bool $noindex = false): void
    {
        if (headers_sent()) {
            return;
        }
        header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        if ($noindex) {
            header('X-Robots-Tag: noindex, nofollow');
        }
    }

    public static function view(string $__template, array $__data = [], string $__layout = 'layouts/public', int $__httpStatus = 200): void
    {
        self::sendSecurityHeaders();
        $__isPrivate = $__layout === 'layouts/admin'
            || !empty($__data['noindex'])
            || !empty($__data['user'])
            || str_starts_with($__template, 'admin/')
            || str_starts_with($__template, 'portal/')
            || str_starts_with($__template, 'checkout/')
            || str_starts_with($__template, 'auth/')
            || str_starts_with($__template, 'results/');
        if ($__isPrivate) {
            $__noindex = $__layout === 'layouts/admin'
                || !empty($__data['noindex'])
                || str_starts_with($__template, 'admin/')
                || str_starts_with($__template, 'portal/')
                || str_starts_with($__template, 'checkout/')
                || str_starts_with($__template, 'results/');
            self::sendNoCacheHeaders($__noindex);
        }
        http_response_code($__httpStatus);
        header('Content-Type: text/html; charset=UTF-8');

        $__app = App::getInstance();
        $__templatePath = $__app->rootPath('templates/' . ltrim($__template, '/') . '.php');
        if (!is_file($__templatePath)) {
            throw new \RuntimeException("Template not found: {$__template}");
        }

        extract($__data, EXTR_SKIP);

        ob_start();
        require $__templatePath;
        $content = (string)ob_get_clean();

        if ($__layout !== '') {
            $__layoutPath = $__app->rootPath('templates/' . ltrim($__layout, '/') . '.php');
            if (!is_file($__layoutPath)) {
                throw new \RuntimeException("Layout not found: {$__layout}");
            }
            require $__layoutPath;
        } else {
            echo $content;
        }
        exit;
    }

    public static function json(array $payload, int $status = 200): void
    {
        self::sendSecurityHeaders();
        self::sendNoCacheHeaders(true);
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function redirect(string $url, int $status = 302): void
    {
        self::sendSecurityHeaders();
        http_response_code($status);
        header('Location: ' . $url);
        exit;
    }

    public static function abort(int $status, string $title = '', string $message = ''): void
    {
        $i18n = I18n::getInstance();
        $title = $title !== '' ? $title : ($status === 404 ? $i18n->t('error_404_title') : $i18n->t('error_generic_title'));
        $message = $message !== '' ? $message : ($status === 404 ? $i18n->t('error_404_desc') : $i18n->t('error_generic_desc'));

        self::view('public/error', [
            'pageTitle'    => $title,
            'errorCode'    => $status,
            'errorTitle'   => $title,
            'errorMessage' => $message,
        ], 'layouts/public', $status);
    }
}

