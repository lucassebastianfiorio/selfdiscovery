<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Lightweight zero-dependency CSS bundler & minifier for shared hosting.
 * Combines 5 public CSS files into 1 cached bundle.min.css, rebuilding only when a source file changes.
 */
final class AssetBundler
{
    private const PUBLIC_CSS = [
        'tokens.css',
        'base.css',
        'layout.css',
        'components.css',
        'evaluation.css',
        'home.css',
    ];

    private const ADMIN_CSS = [
        'tokens.css',
        'base.css',
        'components.css',
        'admin.css',
    ];

    public static function publicCssUrl(): string
    {
        return self::buildCssBundle(self::PUBLIC_CSS, 'bundle.min.css');
    }

    public static function adminCssUrl(): string
    {
        return self::buildCssBundle(self::ADMIN_CSS, 'admin.bundle.min.css');
    }

    /**
     * Serves a conservatively minified .min.js file, rebuilding only when the source file changes.
     */
    public static function jsUrl(string $filename): string
    {
        $safe = basename($filename);
        if (!str_ends_with($safe, '.js') || str_ends_with($safe, '.min.js')) {
            return App::getInstance()->asset('js/' . $safe);
        }

        $app = App::getInstance();
        $jsDir = $app->rootPath('public/assets/js');
        $srcFile = $jsDir . '/' . $safe;
        if (!is_file($srcFile)) {
            return $app->asset('js/' . $safe);
        }

        $minName = substr($safe, 0, -3) . '.min.js';
        $minFile = $jsDir . '/' . $minName;

        $srcMtime = (int)filemtime($srcFile);
        $minMtime = is_file($minFile) ? (int)filemtime($minFile) : 0;

        if ($minMtime < $srcMtime || $minMtime === 0) {
            $raw = (string)file_get_contents($srcFile);
            $minified = self::minifyJsSafe($raw);
            if (@file_put_contents($minFile, $minified, LOCK_EX) === false) {
                return $app->asset('js/' . $safe);
            }
        }

        return $app->asset('js/' . $minName);
    }

    private static function minifyJsSafe(string $js): string
    {
        // Strip block comments safely and trim per-line indentation/blank lines without touching strings/URLs
        $js = preg_replace('!/\*.*?\*/!s', '', $js) ?? $js;
        $lines = preg_split('/\R/', $js) ?: [];
        $out = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '//')) {
                continue;
            }
            $out[] = $trimmed;
        }
        return implode("\n", $out);
    }

    private static function buildCssBundle(array $files, string $targetName): string
    {
        $app = App::getInstance();
        $cssDir = $app->rootPath('public/assets/css');
        $bundleFile = $cssDir . '/' . $targetName;

        $latestMtime = 0;
        foreach ($files as $f) {
            $path = $cssDir . '/' . $f;
            if (is_file($path)) {
                $mt = (int)filemtime($path);
                if ($mt > $latestMtime) {
                    $latestMtime = $mt;
                }
            }
        }

        $bundleMtime = is_file($bundleFile) ? (int)filemtime($bundleFile) : 0;
        if ($bundleMtime < $latestMtime || $bundleMtime === 0) {
            $combined = '';
            foreach ($files as $f) {
                $path = $cssDir . '/' . $f;
                if (is_file($path)) {
                    $combined .= "\n" . (string)file_get_contents($path);
                }
            }
            $minified = self::minifyCss($combined);
            @file_put_contents($bundleFile, $minified, LOCK_EX);
        }

        return $app->asset('css/' . $targetName);
    }

    private static function minifyCss(string $css): string
    {
        $css = preg_replace('!/\*.*?\*/!s', '', $css) ?? $css;
        $css = preg_replace('/\s+/', ' ', $css) ?? $css;
        $css = preg_replace('/\s*([\{\}\:\;\,\>])\s*/', '$1', $css) ?? $css;
        $css = str_replace(';}', '}', $css);
        return trim($css);
    }
}

