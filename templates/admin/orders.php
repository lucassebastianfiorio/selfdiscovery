<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Security;

$app     = App::getInstance();
$lang    = I18n::getInstance()->lang();
$isEs    = $lang === 'es';
$perPage = (int)($perPage ?? 20);
$q       = (string)($q ?? '');
$status  = (string)($status ?? 'all');
$page    = (int)($page ?? 1);
$totalPages = (int)($totalPages ?? 1);
?>
<div class="admin-page-head">
    <div>
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?php echo Security::e($app->url('/admin', $lang)); ?>">Admin</a>
            <span class="sep">/</span>
            <span><?php echo $isEs ? 'Órdenes' : 'Orders'; ?></span>
        </nav>
        <h1><?php echo $isEs ? 'Órdenes y Pagos' : 'Orders & Payments'; ?> <span class="badge badge-muted" style="vertical-align:middle; margin-left:6px;"><?php echo (int)($total ?? count($orders)); ?></span></h1>
        <p class="body-sm text-secondary" style="margin:0;"><?php echo $isEs ? 'Fotografías inmutables de cada compra preservando precio, moneda y condiciones comerciales.' : 'Immutable purchase snapshots preserving price, currency, and commercial conditions at checkout.'; ?></p>
    </div>
</div>

<div class="card" style="margin-bottom: var(--space-5);">
    <form method="get" action="<?php echo Security::e($app->url('/admin/orders', $lang)); ?>" style="display:flex; gap: var(--space-3); flex-wrap:wrap; align-items:flex-end;">
        <div style="flex:1; min-width:200px;">
            <label class="form-label" for="q"><?php echo $isEs ? 'Buscar (orden o email)' : 'Search (order or email)'; ?></label>
            <input class="form-input" id="q" name="q" value="<?php echo Security::e($q); ?>" placeholder="ORD-... / user@...">
        </div>
        <div>
            <label class="form-label" for="status"><?php echo $isEs ? 'Estado' : 'Status'; ?></label>
            <select class="form-input" id="status" name="status">
                <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>><?php echo $isEs ? 'Todos' : 'All'; ?></option>
                <?php foreach (['pending', 'paid', 'failed', 'cancelled', 'refunded'] as $st): ?>
                    <option value="<?php echo $st; ?>" <?php echo $status === $st ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label" for="per_page"><?php echo $isEs ? 'Por página' : 'Per page'; ?></label>
            <select class="form-input" id="per_page" name="per_page" data-auto-submit>
                <?php foreach ([10, 20, 25, 50, 100] as $pp): ?>
                    <option value="<?php echo $pp; ?>" <?php echo $perPage === $pp ? 'selected' : ''; ?>><?php echo $pp; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm"><?php echo $isEs ? 'Filtrar' : 'Filter'; ?></button>
    </form>
</div>

<div class="card">
    <?php if (empty($orders)): ?>
        <div class="empty-state"><p style="margin:0;"><?php echo $isEs ? 'No se encontraron órdenes.' : 'No orders found.'; ?></p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?php echo $isEs ? 'Orden' : 'Order'; ?></th>
                        <th><?php echo $isEs ? 'Usuario' : 'User'; ?></th>
                        <th>Total</th>
                        <th><?php echo $isEs ? 'Crédito' : 'Credit'; ?></th>
                        <th><?php echo $isEs ? 'Pasarela' : 'Gateway'; ?></th>
                        <th><?php echo $isEs ? 'Estado' : 'Status'; ?></th>
                        <th><?php echo $isEs ? 'Fecha' : 'Date'; ?></th>
                        <th><?php echo $isEs ? 'Acción' : 'Action'; ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <?php
                        $st = (string)$o['status'];
                        $stClass = $st === 'paid' ? 'badge-success' : ($st === 'refunded' || $st === 'failed' ? 'badge-error' : 'badge-warning');
                        ?>
                        <tr>
                            <td><strong><?php echo Security::e((string)$o['order_number']); ?></strong></td>
                            <td><a href="<?php echo Security::e($app->url('/admin/users/' . $o['user_id'], $lang)); ?>"><?php echo Security::e((string)$o['email']); ?></a></td>
                            <td><strong><?php echo number_format((float)$o['total_amount'], 2); ?></strong> <?php echo Security::e((string)$o['currency']); ?></td>
                            <td class="text-muted"><?php echo number_format((float)$o['owned_credit_deduction'], 2); ?></td>
                            <td><span class="badge badge-muted" style="margin:0;"><?php echo Security::e(strtoupper((string)$o['gateway'])); ?></span></td>
                            <td><span class="badge <?php echo $stClass; ?>" style="margin:0;"><?php echo Security::e($st); ?></span></td>
                            <td class="text-muted"><?php echo Security::e((string)$o['created_at']); ?></td>
                            <td>
                                <?php if ($o['status'] === 'paid'): ?>
                                    <form method="post" action="<?php echo Security::e($app->url('/admin/orders/' . $o['id'] . '/refund', $lang)); ?>" data-confirm="<?php echo Security::e($isEs ? '¿Marcar como reembolsada y revocar permisos?' : 'Mark order refunded and revoke entitlements?'); ?>">
                                        <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"><?php echo $isEs ? 'Reembolsar' : 'Refund'; ?></button>
                                    </form>
                                <?php else: ?>
                                    &mdash;
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="pagination-bar">
                <?php for ($pg = 1; $pg <= $totalPages; $pg++): ?>
                    <a class="btn btn-sm <?php echo $pg === $page ? 'btn-primary' : 'btn-outline'; ?>"
                       href="<?php echo Security::e($app->url('/admin/orders?q=' . urlencode($q) . '&status=' . urlencode($status) . '&per_page=' . $perPage . '&page=' . $pg, $lang)); ?>">
                        <?php echo $pg; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
