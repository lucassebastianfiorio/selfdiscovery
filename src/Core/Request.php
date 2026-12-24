<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    private string $method;
    private string $rawPath;
    private string $normalizedPath;
    private string $lang;
    private array $query;
    private array $post;
    private array $json;
    private array $routeParams = [];

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->query = $_GET;
        $this->post = $_POST;
        $this->json = $this->parseJsonBody();

        $uriPath = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $basePath = App::getInstance()->basePath();

        // Auto-detect subdirectory base path from SCRIPT_NAME if config base_path is empty
        $scriptDir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
        if ($scriptDir === '' || $scriptDir === '.' || $scriptDir === '/') {
            $scriptDir = '';
        }
        if ($basePath === '' && $scriptDir !== '') {
            $basePath = $scriptDir;
        }

        if ($basePath !== '' && str_starts_with($uriPath, $basePath)) {
            $uriPath = substr($uriPath, strlen($basePath));
        }

        // Handle direct /public/ prefix if Apache forwarded it
        if (str_starts_with($uriPath, '/public/')) {
            $uriPath = substr($uriPath, strlen('/public'));
        } elseif ($uriPath === '/public') {
            $uriPath = '/';
        }

        $this->rawPath = '/' . ltrim($uriPath, '/');
        if ($this->rawPath !== '/') {
            $this->rawPath = rtrim($this->rawPath, '/');
        }

        $this->lang = $this->detectLanguage();
        $this->normalizedPath = $this->stripLanguagePrefix($this->rawPath);
    }

    private function parseJsonBody(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') === false) {
            return [];
        }
        $raw = file_get_contents('php://input');
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function detectLanguage(): string
    {
        if (preg_match('#^/es(/|$)#', $this->rawPath)) {
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['user_lang'] = 'es';
            }
            return 'es';
        }
        if (preg_match('#^/en(/|$)#', $this->rawPath)) {
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['user_lang'] = 'en';
            }
            return 'en';
        }
        if (isset($this->query['lang']) && in_array($this->query['lang'], ['en', 'es'], true)) {
            $qLang = (string)$this->query['lang'];
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['user_lang'] = $qLang;
            }
            return $qLang;
        }
        if (!empty($_SESSION['user_lang']) && in_array($_SESSION['user_lang'], ['en', 'es'], true)) {
            return (string)$_SESSION['user_lang'];
        }
        $default = (string)App::getInstance()->config('app.default_lang', 'en');
        return in_array($default, ['en', 'es'], true) ? $default : 'en';
    }

    private function stripLanguagePrefix(string $path): string
    {
        if ($path === '/es' || $path === '/en') {
            return '/';
        }
        if (str_starts_with($path, '/es/')) {
            return substr($path, 3);
        }
        if (str_starts_with($path, '/en/')) {
            return substr($path, 3);
        }
        return $path;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->normalizedPath;
    }

    public function rawPath(): string
    {
        return $this->rawPath;
    }

    public function lang(): string
    {
        return $this->lang;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function isJson(): bool
    {
        return stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false
            || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->post)) {
            return $this->post[$key];
        }
        if (array_key_exists($key, $this->json)) {
            return $this->json[$key];
        }
        return $default;
    }

    public function string(string $key, string $default = ''): string
    {
        $val = $this->input($key, $default);
        return is_scalar($val) ? trim((string)$val) : $default;
    }

    public function setRouteParams(array $params): void
    {
        $this->routeParams = $params;
    }

    public function param(string $key, ?string $default = null): ?string
    {
        return $this->routeParams[$key] ?? $default;
    }

    public function ip(): string
    {
        $remoteAddr = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $trusted = App::getInstance()->config('app.trusted_proxies', ['127.0.0.1', '::1']);
        if (is_array($trusted) && in_array($remoteAddr, $trusted, true)) {
            $cfIp = trim((string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''));
            if ($cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP) !== false) {
                return $cfIp;
            }
            $xff = trim((string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
            if ($xff !== '') {
                $first = trim(explode(',', $xff)[0]);
                if ($first !== '' && filter_var($first, FILTER_VALIDATE_IP) !== false) {
                    return $first;
                }
            }
        }
        return $remoteAddr;
    }

    public function ipHash(): string
    {
        return Security::hmac($this->ip());
    }
}

