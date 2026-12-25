<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\AssetBundler;
use App\Core\CatalogSeeder;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;
use App\Services\AuthService;

$app   = App::getInstance();
$i18n  = I18n::getInstance();
$lang  = $i18n->lang();
$isEs  = $lang === 'es';
$site  = (string)$app->config('app.name', 'SelfDiscovery');
$user  = $user ?? AuthService::currentUser();
$flashes = Security::pullFlashes();
$currentPath = isset($request) ? $request->path() : '/';
$suffix = $currentPath === '/' ? '/' : $currentPath;
$enUrl = $app->url('/en' . $suffix);
$esUrl = $app->url('/es' . $suffix);
$canonicalUrl = $lang === 'es' ? $esUrl : $enUrl;
$fullTitle = ($pageTitle ?? $site) . ' — ' . $site;
$metaDesc = !empty($metaDescription) ? (string)$metaDescription : (string)$i18n->t('footer_desc');
?>
<!DOCTYPE html>
<html lang="<?php echo Security::e($lang); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <title><?php echo Security::e($fullTitle); ?></title>
    <script src="<?php echo Security::e($app->asset('js/theme-init.js')); ?>"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo Security::e(AssetBundler::publicCssUrl()); ?>">
    <meta name="description" content="<?php echo Security::e($metaDesc); ?>">
    <?php if (!empty($noindex)): ?>
        <meta name="robots" content="noindex, nofollow">
    <?php else: ?>
        <link rel="canonical" href="<?php echo Security::e($canonicalUrl); ?>">
    <?php endif; ?>
    <link rel="alternate" hreflang="en" href="<?php echo Security::e($enUrl); ?>">
    <link rel="alternate" hreflang="es" href="<?php echo Security::e($esUrl); ?>">
    <link rel="alternate" hreflang="x-default" href="<?php echo Security::e($enUrl); ?>">
    <meta property="og:type" content="<?php echo Security::e((string)($ogType ?? 'website')); ?>">
    <meta property="og:site_name" content="<?php echo Security::e($site); ?>">
    <meta property="og:title" content="<?php echo Security::e($fullTitle); ?>">
    <meta property="og:description" content="<?php echo Security::e($metaDesc); ?>">
    <meta property="og:url" content="<?php echo Security::e($canonicalUrl); ?>">
    <meta property="og:locale" content="<?php echo $isEs ? 'es_ES' : 'en_US'; ?>">
    <meta property="og:locale:alternate" content="<?php echo $isEs ? 'en_US' : 'es_ES'; ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo Security::e($fullTitle); ?>">
    <meta name="twitter:description" content="<?php echo Security::e($metaDesc); ?>">
    <?php if (!empty($jsonLd) && is_array($jsonLd)): ?>
        <?php foreach ($jsonLd as $schemaBlock): ?>
            <script type="application/ld+json"><?php echo json_encode($schemaBlock, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand-link" href="<?php echo Security::e($app->url('/', $lang)); ?>">
                <span class="brand-mark" aria-hidden="true">
                    <?php echo Icons::svg('sparkles', 18); ?>
                </span>
                <span><?php echo Security::e($site); ?></span>
            </a>

            <div class="header-actions">
                <div class="segmented-control" role="group" aria-label="<?php echo $isEs ? 'Tema visual' : 'Color theme'; ?>">
                    <button type="button" data-theme-set="light" aria-pressed="false" aria-label="<?php echo $isEs ? 'Modo claro' : 'Light mode'; ?>" title="<?php echo $isEs ? 'Modo claro' : 'Light mode'; ?>">
                        <?php echo Icons::svg('sun', 14); ?>
                    </button>
                    <button type="button" data-theme-set="dark" aria-pressed="false" aria-label="<?php echo $isEs ? 'Modo oscuro' : 'Dark mode'; ?>" title="<?php echo $isEs ? 'Modo oscuro' : 'Dark mode'; ?>">
                        <?php echo Icons::svg('moon', 14); ?>
                    </button>
                    <button type="button" data-theme-set="system" aria-pressed="false" aria-label="<?php echo $isEs ? 'Tema del sistema' : 'System theme'; ?>" title="<?php echo $isEs ? 'Tema del sistema' : 'System theme'; ?>">
                        <?php echo Icons::svg('monitor', 14); ?>
                    </button>
                </div>

                <div class="segmented-control" aria-label="Language">
                    <a href="<?php echo Security::e($enUrl); ?>" class="<?php echo $lang === 'en' ? 'active' : ''; ?>">EN</a>
                    <a href="<?php echo Security::e($esUrl); ?>" class="<?php echo $lang === 'es' ? 'active' : ''; ?>">ES</a>
                </div>

                <?php if ($user !== null): ?>
                    <?php if (($user['role'] ?? '') === 'admin'): ?>
                        <a class="btn btn-sm btn-primary" href="<?php echo Security::e($app->url('/admin', $lang)); ?>">
                            <?php echo Icons::svg('settings', 15); ?>
                            <span><?php echo $isEs ? 'Panel Admin' : 'Admin Panel'; ?></span>
                        </a>
                    <?php else: ?>
                        <a class="btn btn-sm btn-outline" href="<?php echo Security::e($app->url('/account', $lang)); ?>">
                            <?php echo Icons::svg('user', 15); ?>
                            <span><?php echo Security::e($i18n->t('nav_account')); ?></span>
                        </a>
                    <?php endif; ?>
                    <form class="inline-form" method="post" action="<?php echo Security::e($app->url('/logout', $lang)); ?>">
                        <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                        <button type="submit" class="btn btn-sm btn-ghost" aria-label="<?php echo Security::e($i18n->t('nav_logout')); ?>" title="<?php echo Security::e($i18n->t('nav_logout')); ?>">
                            <?php echo Icons::svg('log-out', 16); ?>
                            <span class="logout-label"><?php echo Security::e($i18n->t('nav_logout')); ?></span>
                        </button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-sm btn-ghost" href="<?php echo Security::e($app->url('/login', $lang)); ?>">
                        <?php echo Security::e($i18n->t('nav_login')); ?>
                    </a>
                    <a class="btn btn-sm btn-primary" href="<?php echo Security::e($app->url('/register', $lang)); ?>">
                        <?php echo Security::e($i18n->t('nav_register')); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="site-main">
        <?php if (!empty($flashes)): ?>
            <div class="container" style="padding-top: var(--space-4);">
                <?php foreach ($flashes as $flash): ?>
                    <?php $isOk = ($flash['type'] ?? '') === 'success'; ?>
                    <div class="alert alert-<?php echo $isOk ? 'success' : 'error'; ?>" role="status">
                        <?php echo Icons::svg($isOk ? 'check-circle' : 'alert-circle', 18); ?>
                        <span><?php echo Security::e((string)$flash['message']); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php echo $content; ?>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="sd-footer-grid">
                <div class="sd-footer-brand">
                    <a class="brand-link" href="<?php echo Security::e($app->url('/', $lang)); ?>">
                        <span class="brand-mark" aria-hidden="true">
                            <?php echo Icons::svg('sparkles', 18); ?>
                        </span>
                        <span><?php echo Security::e($site); ?></span>
                    </a>
                    <p class="body-sm text-secondary sd-footer-desc"><?php echo Security::e($i18n->t('footer_desc')); ?></p>
                </div>

                <div class="sd-footer-col">
                    <h5><?php echo Security::e($i18n->t('footer_col_nav')); ?></h5>
                    <ul>
                        <li><a href="<?php echo Security::e($app->url('/', $lang)); ?>"><?php echo Security::e($i18n->t('nav_home')); ?></a></li>
                        <li><a href="<?php echo Security::e($app->url('/tests', $lang)); ?>"><?php echo Security::e($i18n->t('nav_tests')); ?></a></li>
                        <?php if ($user === null): ?>
                            <li><a href="<?php echo Security::e($app->url('/login', $lang)); ?>"><?php echo Security::e($i18n->t('nav_login')); ?></a></li>
                            <li><a href="<?php echo Security::e($app->url('/register', $lang)); ?>"><?php echo Security::e($i18n->t('nav_register')); ?></a></li>
                        <?php elseif (($user['role'] ?? '') === 'admin'): ?>
                            <li><a href="<?php echo Security::e($app->url('/admin', $lang)); ?>"><?php echo $isEs ? 'Panel Admin' : 'Admin Panel'; ?></a></li>
                        <?php else: ?>
                            <li><a href="<?php echo Security::e($app->url('/account', $lang)); ?>"><?php echo Security::e($i18n->t('nav_account')); ?></a></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <div class="sd-footer-col">
                    <h5><?php echo Security::e($i18n->t('footer_col_cats')); ?></h5>
                    <ul>
                        <?php foreach (CatalogSeeder::CATEGORIES as $catKey => $catMeta): ?>
                            <li>
                                <a href="<?php echo Security::e($app->url('/tests?category=' . urlencode($catKey), $lang)); ?>">
                                    <?php echo Security::e($catMeta[$isEs ? 'es' : 'en']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="sd-footer-col">
                    <h5><?php echo Security::e($i18n->t('footer_col_legal')); ?></h5>
                    <ul>
                        <li><a href="<?php echo Security::e($app->url('/terms', $lang)); ?>"><?php echo Security::e($i18n->t('footer_terms')); ?></a></li>
                        <li><a href="<?php echo Security::e($app->url('/privacy', $lang)); ?>"><?php echo Security::e($i18n->t('footer_privacy')); ?></a></li>
                    </ul>
                    <div class="segmented-control" style="margin-top: var(--space-3);" aria-label="Language">
                        <a href="<?php echo Security::e($enUrl); ?>" class="<?php echo $lang === 'en' ? 'active' : ''; ?>">EN</a>
                        <a href="<?php echo Security::e($esUrl); ?>" class="<?php echo $lang === 'es' ? 'active' : ''; ?>">ES</a>
                    </div>
                </div>
            </div>

            <div class="disclaimer-bar sd-footer-disclaimer">
                <?php echo Icons::svg('info', 16); ?>
                <span><?php echo Security::e($i18n->t('disclaimer_non_clinical')); ?></span>
            </div>

            <div class="sd-footer-bottom">
                <div>&copy; <?php echo gmdate('Y'); ?> <?php echo Security::e($site); ?>. <?php echo Security::e($i18n->t('footer_rights')); ?></div>
            </div>
        </div>
    </footer>

    <script src="<?php echo Security::e(AssetBundler::jsUrl('core.js')); ?>" defer></script>
</body>
</html>
