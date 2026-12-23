<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app     = App::getInstance();
$lang    = I18n::getInstance()->lang();
$isEs    = $lang === 'es';
$perPage = (int)($perPage ?? 15);
?>
<div class="admin-page-head">
    <div>
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?php echo Security::e($app->url('/admin', $lang)); ?>">Admin</a>
            <span class="sep">/</span>
            <span><?php echo $isEs ? 'Productos y Bundles' : 'Products & Bundles'; ?></span>
        </nav>
        <h1><?php echo $isEs ? 'Productos y Bundles' : 'Products & Bundles'; ?> <span class="badge badge-muted" style="vertical-align:middle; margin-left:6px;"><?php echo (int)$total; ?></span></h1>
        <p class="body-sm text-secondary" style="margin:0;"><?php echo $isEs ? 'Ofertas de pago único con descuento automático por entitlements ya adquiridos.' : 'One-time commercial offers with automatic credit deduction for previously owned entitlements.'; ?></p>
    </div>
    <a class="btn btn-primary" href="<?php echo Security::e($app->url('/admin/products/new', $lang)); ?>">
        <?php echo Icons::svg('plus', 16); ?>
        <span><?php echo $isEs ? 'Nuevo Producto' : 'New Product'; ?></span>
    </a>
</div>

<div class="card" style="margin-bottom: var(--space-5);">
    <form method="get" action="<?php echo Security::e($app->url('/admin/products', $lang)); ?>" style="display:flex; gap: var(--space-3); flex-wrap:wrap; align-items:flex-end;">
        <div style="flex:1; min-width:200px;">
            <label class="form-label" for="q"><?php echo $isEs ? 'Buscar' : 'Search'; ?></label>
            <input class="form-input" id="q" name="q" value="<?php echo Security::e((string)$q); ?>" placeholder="<?php echo $isEs ? 'Nombre o slug...' : 'Name or slug...'; ?>">
        </div>
        <div>
            <label class="form-label" for="type"><?php echo $isEs ? 'Tipo' : 'Type'; ?></label>
            <select class="form-input" id="type" name="type">
                <option value=""><?php echo $isEs ? 'Todos' : 'All'; ?></option>
                <?php foreach (['single_test', 'bundle', 'all_access', 'couple_report', 'guide', 'program'] as $pt): ?>
                    <option value="<?php echo $pt; ?>" <?php echo $type === $pt ? 'selected' : ''; ?>><?php echo $pt; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label" for="status"><?php echo $isEs ? 'Estado' : 'Status'; ?></label>
            <select class="form-input" id="status" name="status">
                <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>><?php echo $isEs ? 'Todos' : 'All'; ?></option>
                <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>><?php echo $isEs ? 'Activos' : 'Active'; ?></option>
                <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>><?php echo $isEs ? 'Inactivos' : 'Inactive'; ?></option>
            </select>
        </div>
        <div>
            <label class="form-label" for="per_page"><?php echo $isEs ? 'Por página' : 'Per page'; ?></label>
            <select class="form-input" id="per_page" name="per_page" data-auto-submit>
                <?php foreach ([10, 15, 25, 50, 100] as $pp): ?>
                    <option value="<?php echo $pp; ?>" <?php echo $perPage === $pp ? 'selected' : ''; ?>><?php echo $pp; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm"><?php echo $isEs ? 'Filtrar' : 'Filter'; ?></button>
    </form>
</div>

<div class="card" data-bulk-scope>
    <form id="bulk-products-form" method="post" action="<?php echo Security::e($app->url('/admin/products/bulk', $lang)); ?>">
        <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
    </form>

    <?php if (empty($products)): ?>
        <div class="empty-state"><p style="margin:0;"><?php echo $isEs ? 'No se encontraron productos.' : 'No products found.'; ?></p></div>
    <?php else: ?>
        <div class="bulk-bar" data-bulk-bar>
            <div class="body-sm"><strong data-bulk-count>0</strong> <?php echo $isEs ? 'seleccionados' : 'selected'; ?></div>
            <div class="bulk-actions">
                <button type="submit" form="bulk-products-form" name="bulk_action" value="activate" class="btn btn-primary btn-sm" data-bulk-submit disabled>
                    <?php echo Icons::svg('check-circle', 14); ?>
                    <span><?php echo $isEs ? 'Activar seleccionados' : 'Activate selected'; ?></span>
                </button>
                <button type="submit" form="bulk-products-form" name="bulk_action" value="deactivate" class="btn btn-outline btn-sm" data-bulk-submit disabled>
                    <?php echo Icons::svg('x', 14); ?>
                    <span><?php echo $isEs ? 'Desactivar seleccionados' : 'Deactivate selected'; ?></span>
                </button>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="col-check"><input type="checkbox" data-select-all aria-label="<?php echo $isEs ? 'Seleccionar todos' : 'Select all'; ?>"></th>
                        <th><?php echo $isEs ? 'Producto' : 'Product'; ?></th>
                        <th><?php echo $isEs ? 'Tipo' : 'Type'; ?></th>
                        <th>USD</th>
                        <th><?php echo $isEs ? 'Local' : 'Local'; ?></th>
                        <th><?php echo $isEs ? 'Estado' : 'Status'; ?></th>
                        <th><?php echo $isEs ? 'Acciones' : 'Actions'; ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                        <?php $isAct = (int)$p['is_active'] === 1; ?>
                        <tr>
                            <td class="col-check"><input type="checkbox" form="bulk-products-form" name="ids[]" value="<?php echo (int)$p['id']; ?>" data-row-check aria-label="<?php echo Security::e((string)$p['slug']); ?>"></td>
                            <td>
                                <strong><?php echo Security::e((string)($isEs ? ($p['name_es'] ?: $p['name_en']) : $p['name_en'])); ?></strong>
                                <div class="caption text-muted"><code><?php echo Security::e((string)$p['slug']); ?></code></div>
                            </td>
                            <td><span class="badge badge-muted" style="margin:0;"><?php echo Security::e((string)$p['product_type']); ?></span></td>
                            <td><strong>$<?php echo number_format((float)$p['price_usd'], 2); ?></strong></td>
                            <td><?php echo $p['price_local'] !== null ? number_format((float)$p['price_local'], 2) . ' ' . Security::e((string)$p['local_currency']) : '—'; ?></td>
                            <td><span class="badge <?php echo $isAct ? 'badge-success' : 'badge-error'; ?>" style="margin:0;"><?php echo $isAct ? ($isEs ? 'Activo' : 'Active') : ($isEs ? 'Inactivo' : 'Inactive'); ?></span></td>
                            <td>
                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                    <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/admin/products/' . $p['id'] . '/edit', $lang)); ?>">
                                        <?php echo Icons::svg('edit', 14); ?>
                                        <span><?php echo $isEs ? 'Editar' : 'Edit'; ?></span>
                                    </a>
                                    <form method="post" action="<?php echo Security::e($app->url('/admin/products/' . $p['id'] . '/delete', $lang)); ?>" class="inline-form"
                                          data-confirm="<?php echo Security::e($isEs ? '¿Eliminar o desactivar este producto?' : 'Delete or deactivate this product?'); ?>">
                                        <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                                        <button type="submit" class="btn btn-destructive btn-sm" aria-label="<?php echo $isEs ? 'Eliminar' : 'Delete'; ?>">
                                            <?php echo Icons::svg('trash', 14); ?>
                                        </button>
                                    </form>
                                </div>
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
                       href="<?php echo Security::e($app->url('/admin/products?q=' . urlencode((string)$q) . '&type=' . urlencode((string)$type) . '&status=' . urlencode((string)$status) . '&per_page=' . $perPage . '&page=' . $pg, $lang)); ?>">
                        <?php echo $pg; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
