<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class App
{
    private static ?self $instance = null;
    private array $config = [];
    private string $rootPath;

    private function __construct(string $rootPath)
    {
        $this->rootPath = rtrim($rootPath, '/');
        $this->registerAutoloader();
        $this->loadConfig();
        date_default_timezone_set($this->config['app']['timezone'] ?? 'UTC');
        $this->configureErrorHandling();
    }

    public static function boot(string $rootPath): self
    {
        if (self::$instance === null) {
            self::$instance = new self($rootPath);
        }
        return self::$instance;
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            throw new \RuntimeException('Application has not been booted.');
        }
        return self::$instance;
    }

    private function registerAutoloader(): void
    {
        spl_autoload_register(function (string $class): void {
            $prefix = 'App\\';
            if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
                return;
            }
            $relative = substr($class, strlen($prefix));
            $file = $this->rootPath . '/src/' . str_replace('\\', '/', $relative) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
        });
    }

    private function loadConfig(): void
    {
        $configFile = $this->rootPath . '/config/config.php';
        if (is_file($configFile)) {
            $loaded = require $configFile;
            $this->config = is_array($loaded) ? $loaded : [];
        } else {
            $this->config = require $this->rootPath . '/config/config.example.php';
            $this->config['_not_installed'] = true;
        }
    }

    private function configureErrorHandling(): void
    {
        @ini_set('pcre.jit', '0');
        $debug = (bool)($this->config['app']['debug'] ?? false);
        ini_set('display_errors', $debug ? '1' : '0');
        ini_set('log_errors', '1');
        ini_set('error_log', $this->rootPath . '/storage/logs/app.log');
        error_reporting($debug ? E_ALL : (E_ALL & ~E_DEPRECATED & ~E_STRICT));

        set_exception_handler(function (Throwable $e) use ($debug): void {
            error_log(sprintf(
                '[%s] Uncaught %s: %s in %s:%d',
                gmdate('Y-m-d H:i:s'),
                get_class($e),
                $e->getMessage(),
                $e->getFile(),
                $e->getLine()
            ));

            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: text/html; charset=UTF-8');
            }

            if ($debug) {
                echo '<h1>Application Error</h1><pre>' . htmlspecialchars((string)$e, ENT_QUOTES, 'UTF-8') . '</pre>';
            } else {
                echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>500 Error</title></head><body style="font-family:system-ui,sans-serif;padding:2rem;text-align:center;"><h1>Something went wrong</h1><p>Please try again later.</p></body></html>';
            }
            exit;
        });
    }

    public function isInstalled(): bool
    {
        return empty($this->config['_not_installed']);
    }

    public function rootPath(string $sub = ''): string
    {
        return $sub === '' ? $this->rootPath : $this->rootPath . '/' . ltrim($sub, '/');
    }

    public function config(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value = $this->config;
        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    public function basePath(): string
    {
        $bp = trim((string)$this->config('app.base_path', ''));
        if ($bp === '' || $bp === '/') {
            return '';
        }
        return '/' . trim($bp, '/');
    }

    public function url(string $path = '', ?string $lang = null): string
    {
        $base = rtrim((string)$this->config('app.url', ''), '/');
        $cleanPath = '/' . ltrim($path, '/');
        if ($cleanPath === '//') {
            $cleanPath = '/';
        }

        $isSpecial = str_starts_with($cleanPath, '/assets/')
            || str_starts_with($cleanPath, '/public/')
            || str_starts_with($cleanPath, '/api/')
            || str_starts_with($cleanPath, '/admin');

        if (!$isSpecial && in_array($lang, ['en', 'es'], true)) {
            $defaultLang = (string)$this->config('app.default_lang', 'en');
            if ($lang !== $defaultLang && !preg_match('#^/(en|es)(/|$)#', $cleanPath)) {
                $cleanPath = '/' . $lang . ($cleanPath === '/' ? '/' : $cleanPath);
            }
        }

        return $base . $cleanPath;
    }

    public function asset(string $path): string
    {
        $base = rtrim((string)$this->config('app.url', ''), '/');
        $clean = ltrim($path, '/');
        $fullFile = $this->rootPath('public/assets/' . $clean);
        $version = is_file($fullFile) ? (string)filemtime($fullFile) : '1';

        $docRoot = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? '')) ?: '';
        $publicDir = realpath($this->rootPath('public')) ?: '';
        $prefix = ($docRoot !== '' && $publicDir !== '' && $docRoot === $publicDir)
            ? '/assets/'
            : '/public/assets/';

        return $base . $prefix . $clean . '?v=' . $version;
    }
}

