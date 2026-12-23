<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Database;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;
use App\Services\AuthService;

$app       = App::getInstance();
$lang      = I18n::getInstance()->lang();
$isEs      = $lang === 'es';
$flashes   = Security::pullFlashes();
$path      = isset($request) ? $request->path() : '/admin';
$qs        = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
$enUrl     = $app->url('/en' . $path) . $qs;
$esUrl     = $app->url('/es' . $path) . $qs;
$site      = (string)$app->config('app.name', 'SelfDiscovery');
$adminUser = AuthService::currentUser();
$initial   = strtoupper(substr((string)($adminUser['first_name'] ?? 'A'), 0, 1));

$pendingTransfers = 0;
try {
    $pendingTransfers = (int)Database::fetchValue("SELECT COUNT(*) FROM bank_transfer_requests WHERE status = 'pending'");
} catch (\Throwable $e) {
    $pendingTransfers = 0;
}

$navGroups = [
    ($isEs ? 'Resumen' : 'Overview') => [
        ['href' => '/admin', 'label' => $isEs ? 'Panel Principal' : 'Dashboard', 'icon' => 'home', 'exact' => true],
        ['href' => '/admin/users', 'label' => $isEs ? 'Usuarios' : 'Users', 'icon' => 'users'],
    ],
    ($isEs ? 'Catálogo' : 'Catalog') => [
        ['href' => '/admin/tests', 'label' => $isEs ? 'Tests y Versiones' : 'Tests & Versions', 'icon' => 'clipboard'],
        ['href' => '/admin/products', 'label' => $isEs ? 'Productos y Bundles' : 'Products & Bundles', 'icon' => 'package'],
    ],
    ($isEs ? 'Comercio' : 'Commerce') => [
        ['href' => '/admin/orders', 'label' => $isEs ? 'Órdenes' : 'Orders', 'icon' => 'credit-card'],
        ['href' => '/admin/bank-transfers', 'label' => $isEs ? 'Transferencias' : 'Bank Transfers', 'icon' => 'building', 'badge' => $pendingTransfers],
        ['href' => '/admin/entitlements', 'label' => $isEs ? 'Permisos de Acceso' : 'Entitlements', 'icon' => 'shield'],
    ],
    ($isEs ? 'Métricas y Sistema' : 'Insights & System') => [
        ['href' => '/admin/analytics', 'label' => $isEs ? 'Analítica' : 'Analytics', 'icon' => 'bar-chart'],
        ['href' => '/admin/settings', 'label' => $isEs ? 'Configuración' : 'Settings', 'icon' => 'settings'],
    ],
];
?>
<!DOCTYPE html>
<html lang="<?php echo Security::e($lang); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <title><?php echo Security::e(($pageTitle ?? 'Admin') . ' — Admin · ' . $site); ?></title>
    <script src="<?php echo Security::e($app->asset('js/theme-init.js')); ?>"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo Security::e($app->asset('css/tokens.css')); ?>">
    <link rel="stylesheet" href="<?php echo Security::e($app->asset('css/base.css')); ?>">
    <link rel="stylesheet" href="<?php echo Security::e($app->asset('css/components.css')); ?>">
    <link rel="stylesheet" href="<?php echo Security::e($app->asset('css/admin.css')); ?>">
</head>
<body class="admin-body"
      data-admin-notify-url="<?php echo Security::e($app->url('/api/v1/admin/notifications')); ?>"
      data-admin-bt-url="<?php echo Security::e($app->url('/admin/bank-transfers?status=pending', $lang)); ?>"
      data-admin-notify-title="<?php echo $isEs ? 'Nueva transferencia pendiente' : 'New pending bank transfer'; ?>"
      data-admin-notify-cta="<?php echo $isEs ? 'Revisar ahora' : 'Review now'; ?>"
      data-admin-initial-pending="<?php echo (int)$pendingTransfers; ?>">
    <div class="admin-shell" data-admin-shell>
        <div class="drawer-overlay" data-drawer-overlay aria-hidden="true"></div>

        <aside class="admin-sidebar" aria-label="<?php echo $isEs ? 'Navegación Administrativa' : 'Admin Navigation'; ?>">
            <div class="sidebar-brand">
                <a href="<?php echo Security::e($app->url('/admin', $lang)); ?>" class="sidebar-brand-link">
                    <span class="sidebar-brand-mark" aria-hidden="true"><?php echo Icons::svg('sparkles', 16); ?></span>
                    <span class="sidebar-brand-text"><?php echo Security::e($site); ?></span>
                </a>
                <button type="button" class="btn btn-ghost btn-sm mobile-only-btn" data-drawer-toggle aria-label="<?php echo $isEs ? 'Cerrar menú' : 'Close menu'; ?>">
                    <?php echo Icons::svg('x', 18); ?>
                </button>
            </div>

            <nav class="sidebar-nav">
                <?php foreach ($navGroups as $groupName => $items): ?>
                    <div>
                        <div class="sidebar-group-label"><?php echo Security::e($groupName); ?></div>
                        <ul class="sidebar-list">
                            <?php foreach ($items as $item): ?>
                                <?php
                                $isActive = !empty($item['exact'])
                                    ? ($path === $item['href'])
                                    : ($path === $item['href'] || str_starts_with($path, $item['href'] . '/'));
                                $badgeNum = (int)($item['badge'] ?? 0);
                                ?>
                                <li>
                                    <a href="<?php echo Security::e($app->url($item['href'], $lang)); ?>"
                                       class="sidebar-link <?php echo $isActive ? 'active' : ''; ?>"
                                       title="<?php echo Security::e($item['label']); ?>">
                                        <?php echo Icons::svg($item['icon'], 18); ?>
                                        <span style="flex:1;"><?php echo Security::e($item['label']); ?></span>
                                        <?php if ($item['href'] === '/admin/bank-transfers'): ?>
                                            <span class="badge badge-warning" data-sidebar-bt-badge style="margin:0; padding:1px 7px; font-size:0.7rem; <?php echo $badgeNum > 0 ? '' : 'display:none;'; ?>"><?php echo $badgeNum; ?></span>
                                        <?php elseif ($badgeNum > 0): ?>
                                            <span class="badge badge-warning" style="margin:0; padding:1px 7px; font-size:0.7rem;"><?php echo $badgeNum; ?></span>
                                        <?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </nav>

            <div class="sidebar-footer" style="display:flex; flex-direction:column; gap:4px;">
                <a href="<?php echo Security::e($app->url('/', $lang)); ?>" class="sidebar-link" target="_blank" rel="noopener">
                    <?php echo Icons::svg('external-link', 17); ?>
                    <span><?php echo $isEs ? 'Ver Sitio Público' : 'View Public Site'; ?></span>
                </a>
                <form method="post" action="<?php echo Security::e($app->url('/logout', $lang)); ?>" style="margin:0;">
                    <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                    <button type="submit" class="sidebar-link" style="width:100%; border:0; background:transparent; cursor:pointer; text-align:left;">
                        <?php echo Icons::svg('log-out', 17); ?>
                        <span><?php echo $isEs ? 'Cerrar Sesión' : 'Log Out'; ?></span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="admin-workspace">
            <header class="admin-header">
                <div class="admin-header-left">
                    <button type="button" class="btn btn-ghost btn-sm mobile-only-btn" data-drawer-toggle aria-label="<?php echo $isEs ? 'Abrir menú' : 'Open menu'; ?>">
                        <?php echo Icons::svg('menu', 18); ?>
                    </button>
                    <button type="button" class="btn btn-ghost btn-sm desktop-only-btn" data-sidebar-toggle aria-label="<?php echo $isEs ? 'Contraer menú' : 'Collapse sidebar'; ?>" title="<?php echo $isEs ? 'Contraer menú' : 'Collapse sidebar'; ?>">
                        <?php echo Icons::svg('panel-left', 18); ?>
                    </button>

                    <form class="admin-search" method="get" action="<?php echo Security::e($app->url('/admin/tests', $lang)); ?>">
                        <?php echo Icons::svg('search', 15); ?>
                        <input type="search" name="q" placeholder="<?php echo $isEs ? 'Buscar tests...' : 'Search tests...'; ?>" aria-label="<?php echo $isEs ? 'Buscar tests' : 'Search tests'; ?>">
                    </form>
                </div>

                <div class="admin-header-right">
                    <a class="btn btn-sm btn-outline" data-admin-bell
                       href="<?php echo Security::e($app->url('/admin/bank-transfers?status=pending', $lang)); ?>"
                       title="<?php echo $isEs ? 'Transferencias pendientes de revisión' : 'Pending bank transfers'; ?>"
                       style="position:relative; <?php echo $pendingTransfers > 0 ? 'border-color: var(--warning-border); color: var(--warning-text); background: var(--warning-bg);' : 'display:none;'; ?>">
                        <?php echo Icons::svg('bell', 15); ?>
                        <span data-admin-bell-count><?php echo $pendingTransfers; ?></span>
                    </a>

                    <div class="segmented-control" role="group" aria-label="<?php echo $isEs ? 'Idioma' : 'Language'; ?>">
                        <a href="<?php echo Security::e($enUrl); ?>" class="<?php echo $lang === 'en' ? 'active' : ''; ?>">EN</a>
                        <a href="<?php echo Security::e($esUrl); ?>" class="<?php echo $lang === 'es' ? 'active' : ''; ?>">ES</a>
                    </div>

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

                    <div class="admin-user-chip">
                        <span class="admin-avatar" aria-hidden="true"><?php echo Security::e($initial); ?></span>
                        <span><?php echo Security::e((string)($adminUser['first_name'] ?? 'Admin')); ?></span>
                    </div>
                </div>
            </header>

            <main class="admin-main">
                <?php foreach ($flashes as $f): ?>
                    <?php $isOk = ($f['type'] ?? '') === 'success'; ?>
                    <div class="alert alert-<?php echo $isOk ? 'success' : 'error'; ?>" role="status">
                        <?php echo Icons::svg($isOk ? 'check-circle' : 'alert-circle', 18); ?>
                        <span><?php echo Security::e((string)$f['message']); ?></span>
                    </div>
                <?php endforeach; ?>

                <?php echo $content; ?>
            </main>
        </div>
    </div>

    <script src="<?php echo Security::e($app->asset('js/core.js')); ?>" defer></script>
</body>
</html>
