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

