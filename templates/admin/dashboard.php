<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app  = App::getInstance();
$lang = I18n::getInstance()->lang();
$isEs = $lang === 'es';
?>
<div class="admin-page-head">
    <div>
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <span>Admin</span>
            <span class="sep">/</span>
            <span><?php echo $isEs ? 'Panel Principal' : 'Dashboard'; ?></span>
        </nav>
        <h1><?php echo $isEs ? 'Panel de Administración' : 'Admin Dashboard'; ?></h1>
        <p class="body-sm text-secondary" style="margin:0;"><?php echo $isEs ? 'Actividad de la plataforma, evaluaciones completadas e ingresos netos por moneda.' : 'Platform activity, completed assessments, and multi-currency net revenue.'; ?></p>
    </div>
    <div style="display:flex; gap: var(--space-2); flex-wrap:wrap;">
        <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/admin/analytics', $lang)); ?>">
            <?php echo Icons::svg('bar-chart', 15); ?>
            <span><?php echo $isEs ? 'Analítica' : 'Analytics'; ?></span>
        </a>
        <a class="btn btn-primary btn-sm" href="<?php echo Security::e($app->url('/admin/tests', $lang)); ?>">
            <?php echo Icons::svg('plus', 15); ?>
            <span><?php echo $isEs ? 'Gestionar Tests' : 'Manage Tests'; ?></span>
        </a>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Usuarios' : 'Users'; ?></div><div class="kpi-val"><?php echo (int)$kpis['users']; ?></div></div>
    <div class="kpi-card"><div class="kpi-label">Tests</div><div class="kpi-val"><?php echo (int)$kpis['tests']; ?></div></div>
    <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Intentos' : 'Attempts'; ?></div><div class="kpi-val"><?php echo (int)$kpis['attempts']; ?></div></div>
    <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Completados' : 'Completed'; ?></div><div class="kpi-val"><?php echo (int)$kpis['completed']; ?></div></div>
    <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Órdenes Pagas' : 'Paid Orders'; ?></div><div class="kpi-val"><?php echo (int)$kpis['orders']; ?></div></div>
    <?php foreach (($kpis['by_currency'] ?? []) as $curr => $row): ?>
        <div class="kpi-card">
            <div class="kpi-label"><?php echo $isEs ? 'Ingresos Netos' : 'Net Revenue'; ?> (<?php echo Security::e((string)$curr); ?> · 30d)</div>
            <div class="kpi-val" style="color: var(--brand-primary);"><?php echo number_format((float)$row['net_revenue'], 2); ?></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; gap: var(--space-3); margin-bottom: var(--space-4);">
        <h2 style="margin:0;"><?php echo $isEs ? 'Órdenes Recientes' : 'Recent Orders'; ?></h2>
        <a class="btn btn-ghost btn-sm" href="<?php echo Security::e($app->url('/admin/orders', $lang)); ?>">
            <span><?php echo $isEs ? 'Ver todas' : 'View all'; ?></span>
            <?php echo Icons::svg('arrow-right', 14); ?>
        </a>
    </div>
    <?php if (empty($recentOrders)): ?>
        <div class="empty-state">
            <p style="margin:0;"><?php echo $isEs ? 'Aún no hay órdenes registradas.' : 'No orders yet.'; ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?php echo $isEs ? 'Orden' : 'Order'; ?></th>
                        <th><?php echo $isEs ? 'Usuario' : 'User'; ?></th>
                        <th>Total</th>
                        <th><?php echo $isEs ? 'Pasarela' : 'Gateway'; ?></th>
                        <th><?php echo $isEs ? 'Estado' : 'Status'; ?></th>
                        <th><?php echo $isEs ? 'Fecha' : 'Date'; ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $o): ?>
                        <?php
                        $st = (string)$o['status'];
                        $stClass = $st === 'paid' ? 'badge-success' : ($st === 'refunded' ? 'badge-error' : 'badge-warning');
                        ?>
                        <tr>
                            <td><strong><?php echo Security::e((string)$o['order_number']); ?></strong></td>
                            <td><?php echo Security::e((string)$o['email']); ?></td>
                            <td><strong><?php echo number_format((float)$o['total_amount'], 2); ?></strong> <?php echo Security::e((string)$o['currency']); ?></td>
                            <td><span class="badge badge-muted"><?php echo Security::e(strtoupper((string)$o['gateway'])); ?></span></td>
                            <td><span class="badge <?php echo $stClass; ?>"><?php echo Security::e($st); ?></span></td>
                            <td class="text-muted"><?php echo Security::e((string)$o['created_at']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
