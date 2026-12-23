<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app   = App::getInstance();
$lang  = I18n::getInstance()->lang();
$isEs  = $lang === 'es';
$isAct = (int)$u['is_active'] === 1;
?>
<div class="admin-page-head">
    <div>
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?php echo Security::e($app->url('/admin', $lang)); ?>">Admin</a>
            <span class="sep">/</span>
            <a href="<?php echo Security::e($app->url('/admin/users', $lang)); ?>"><?php echo $isEs ? 'Usuarios' : 'Users'; ?></a>
            <span class="sep">/</span>
            <span>#<?php echo (int)$u['id']; ?></span>
        </nav>
        <h1>
            <?php echo Security::e(trim((string)$u['first_name'] . ' ' . (string)$u['last_name'])); ?>
            <span class="badge <?php echo $isAct ? 'badge-success' : 'badge-error'; ?>" style="vertical-align:middle; margin-left:8px;"><?php echo $isAct ? ($isEs ? 'Activo' : 'Active') : ($isEs ? 'Bloqueado' : 'Blocked'); ?></span>
        </h1>
        <p class="body-sm text-secondary" style="margin:0;"><?php echo Security::e((string)$u['email']); ?> &middot; <?php echo strtoupper((string)$u['role']); ?> &middot; <?php echo strtoupper((string)$u['lang']); ?></p>
    </div>
    <div style="display:flex; gap: var(--space-2); flex-wrap:wrap;">
        <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/admin/users/' . $u['id'] . '/edit', $lang)); ?>">
            <?php echo Icons::svg('edit', 14); ?>
            <span><?php echo $isEs ? 'Editar' : 'Edit'; ?></span>
        </a>
        <?php if ((int)$admin['id'] !== (int)$u['id']): ?>
            <form method="post" action="<?php echo Security::e($app->url('/admin/users/' . $u['id'] . '/toggle-status', $lang)); ?>" class="inline-form"
                  data-confirm="<?php echo Security::e($isAct ? ($isEs ? '¿Seguro que deseas bloquear esta cuenta?' : 'Are you sure you want to block this account?') : ($isEs ? '¿Desbloquear esta cuenta?' : 'Unblock this account?')); ?>">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <button type="submit" class="btn <?php echo $isAct ? 'btn-destructive' : 'btn-primary'; ?> btn-sm">
                    <?php echo Icons::svg($isAct ? 'user-x' : 'user-check', 14); ?>
                    <span><?php echo $isAct ? ($isEs ? 'Bloquear Cuenta' : 'Block Account') : ($isEs ? 'Desbloquear Cuenta' : 'Unblock Account'); ?></span>
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Registro' : 'Registered'; ?></div><div class="kpi-val" style="font-size:1.15rem;"><?php echo Security::e(substr((string)$u['created_at'], 0, 10)); ?></div></div>
    <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Último Acceso' : 'Last Login'; ?></div><div class="kpi-val" style="font-size:1.15rem;"><?php echo !empty($u['last_login_at']) ? Security::e(substr((string)$u['last_login_at'], 0, 16)) : '—'; ?></div></div>
    <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Tests / Resultados' : 'Attempts / Results'; ?></div><div class="kpi-val"><?php echo count($attempts); ?> / <?php echo count($results); ?></div></div>
    <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Compras' : 'Orders'; ?></div><div class="kpi-val"><?php echo count($orders); ?></div></div>
    <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Permisos' : 'Entitlements'; ?></div><div class="kpi-val"><?php echo count($entitlements); ?></div></div>
</div>

<div class="admin-grid-2" style="margin-bottom: var(--space-5);">
    <div class="card">
        <h2><?php echo $isEs ? 'Resultados Obtenidos' : 'Obtained Results'; ?></h2>
        <?php if (empty($results)): ?>
            <p class="body-sm text-secondary" style="margin:0;"><?php echo $isEs ? 'Sin resultados registrados.' : 'No results recorded.'; ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Test</th><th><?php echo $isEs ? 'Modalidad' : 'Modality'; ?></th><th><?php echo $isEs ? 'Perfil' : 'Primary'; ?></th><th><?php echo $isEs ? 'Fecha' : 'Date'; ?></th></tr></thead>
                    <tbody>
                        <?php foreach ($results as $r): ?>
                            <tr>
                                <td><code><?php echo Security::e((string)$r['test_slug']); ?></code></td>
                                <td><span class="badge badge-muted" style="margin:0;"><?php echo $r['modality_code'] === 'full' ? ($isEs ? 'Completo' : 'Complete') : ($r['modality_code'] === 'short' ? ($isEs ? 'Gratuito' : 'Free') : Security::e(ucfirst((string)$r['modality_code']))); ?></span></td>
                                <td><strong><?php echo Security::e((string)$r['primary_code']); ?></strong></td>
                                <td class="caption text-muted"><?php echo Security::e(substr((string)$r['created_at'], 0, 16)); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: var(--space-3);">
            <h2 style="margin:0;"><?php echo $isEs ? 'Derechos de Acceso' : 'Access Entitlements'; ?></h2>
            <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/admin/entitlements/new?email=' . urlencode((string)$u['email']), $lang)); ?>">+ <?php echo $isEs ? 'Otorgar' : 'Grant'; ?></a>
        </div>
        <?php if (empty($entitlements)): ?>
            <p class="body-sm text-secondary" style="margin:0;"><?php echo $isEs ? 'Sin derechos de acceso.' : 'No entitlements.'; ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th><?php echo $isEs ? 'Tipo' : 'Type'; ?></th><th><?php echo $isEs ? 'Objetivo' : 'Target'; ?></th><th><?php echo $isEs ? 'Estado' : 'Status'; ?></th><th><?php echo $isEs ? 'Vence' : 'Expires'; ?></th></tr></thead>
                    <tbody>
                        <?php foreach ($entitlements as $e): ?>
                            <tr>
                                <td><code><?php echo Security::e((string)$e['entitlement_type']); ?></code></td>
                                <td><?php echo Security::e((string)($e['test_slug'] ?: 'ALL')); ?></td>
                                <td><span class="badge <?php echo $e['status'] === 'active' ? 'badge-success' : 'badge-error'; ?>" style="margin:0;"><?php echo Security::e((string)$e['status']); ?></span></td>
                                <td class="caption text-muted"><?php echo $e['expires_at'] ? Security::e(substr((string)$e['expires_at'], 0, 10)) : ($isEs ? 'Permanente' : 'Permanent'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card" style="margin-bottom: var(--space-5);">
    <h2><?php echo $isEs ? 'Compras y Transacciones' : 'Orders & Payment History'; ?></h2>
    <?php if (empty($orders)): ?>
        <p class="body-sm text-secondary" style="margin:0;"><?php echo $isEs ? 'No registra compras.' : 'No orders recorded.'; ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th><?php echo $isEs ? 'Orden' : 'Order'; ?></th><th>Total</th><th><?php echo $isEs ? 'Método' : 'Method'; ?></th><th><?php echo $isEs ? 'Estado' : 'Status'; ?></th><th><?php echo $isEs ? 'Fecha' : 'Date'; ?></th></tr></thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <?php $st = (string)$o['status']; $cls = $st === 'paid' ? 'badge-success' : ($st === 'refunded' || $st === 'failed' ? 'badge-error' : 'badge-warning'); ?>
                        <tr>
                            <td><strong><?php echo Security::e((string)$o['order_number']); ?></strong></td>
                            <td><strong><?php echo number_format((float)$o['total_amount'], 2); ?></strong> <?php echo Security::e((string)$o['currency']); ?></td>
                            <td><span class="badge badge-muted" style="margin:0;"><?php echo Security::e(strtoupper((string)$o['gateway'])); ?></span></td>
                            <td><span class="badge <?php echo $cls; ?>" style="margin:0;"><?php echo Security::e($st); ?></span></td>
                            <td class="caption text-muted"><?php echo Security::e((string)$o['created_at']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2><?php echo $isEs ? 'Historial de Actividad' : 'Activity History'; ?></h2>
    <?php if (empty($activityLogs)): ?>
        <p class="body-sm text-secondary" style="margin:0;"><?php echo $isEs ? 'Sin eventos recientes.' : 'No recent events.'; ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th><?php echo $isEs ? 'Acción' : 'Action'; ?></th><th><?php echo $isEs ? 'Entidad' : 'Entity'; ?></th><th><?php echo $isEs ? 'Fecha (UTC)' : 'Date (UTC)'; ?></th></tr></thead>
                <tbody>
                    <?php foreach ($activityLogs as $log): ?>
                        <tr>
                            <td><code><?php echo Security::e((string)$log['action']); ?></code></td>
                            <td><?php echo Security::e((string)$log['entity_type']); ?> #<?php echo Security::e((string)($log['entity_id'] ?? '-')); ?></td>
                            <td class="caption text-muted"><?php echo Security::e((string)$log['created_at']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

