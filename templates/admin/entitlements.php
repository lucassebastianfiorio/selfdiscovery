<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app     = App::getInstance();
$lang    = I18n::getInstance()->lang();
$isEs    = $lang === 'es';
$perPage = (int)($perPage ?? 20);
?>
<div class="admin-page-head">
    <div>
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?php echo Security::e($app->url('/admin', $lang)); ?>">Admin</a>
            <span class="sep">/</span>
            <span><?php echo $isEs ? 'Permisos de Acceso' : 'Entitlements'; ?></span>
        </nav>
        <h1><?php echo $isEs ? 'Permisos de Acceso (Entitlements)' : 'User Entitlements'; ?> <span class="badge badge-muted" style="vertical-align:middle; margin-left:6px;"><?php echo (int)$total; ?></span></h1>
        <p class="body-sm text-secondary" style="margin:0;"><?php echo $isEs ? 'Derechos de acceso desacoplados del historial de pagos.' : 'Decoupled access rights managed independently from payment records.'; ?></p>
    </div>
    <a class="btn btn-primary" href="<?php echo Security::e($app->url('/admin/entitlements/new', $lang)); ?>">
        <?php echo Icons::svg('plus', 16); ?>
        <span><?php echo $isEs ? 'Otorgar Permiso' : 'Grant Entitlement'; ?></span>
    </a>
</div>

<div class="card" style="margin-bottom: var(--space-5);">
    <form method="get" action="<?php echo Security::e($app->url('/admin/entitlements', $lang)); ?>" style="display:flex; gap: var(--space-3); flex-wrap:wrap; align-items:flex-end;">
        <div style="flex:1; min-width:200px;">
            <label class="form-label" for="q"><?php echo $isEs ? 'Buscar (email o test)' : 'Search (email or test)'; ?></label>
            <input class="form-input" id="q" name="q" value="<?php echo Security::e((string)$q); ?>" placeholder="user@example.com">
        </div>
        <div>
            <label class="form-label" for="type"><?php echo $isEs ? 'Tipo' : 'Type'; ?></label>
            <select class="form-input" id="type" name="type">
                <option value=""><?php echo $isEs ? 'Todos' : 'All'; ?></option>
                <?php foreach (['test_full_access', 'test_full_report', 'all_tests', 'couple_report', 'guide', 'program'] as $et): ?>
                    <option value="<?php echo $et; ?>" <?php echo $type === $et ? 'selected' : ''; ?>><?php echo $et; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label" for="status"><?php echo $isEs ? 'Estado' : 'Status'; ?></label>
            <select class="form-input" id="status" name="status">
                <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>><?php echo $isEs ? 'Todos' : 'All'; ?></option>
                <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>><?php echo $isEs ? 'Activos' : 'Active'; ?></option>
                <option value="revoked" <?php echo $status === 'revoked' ? 'selected' : ''; ?>><?php echo $isEs ? 'Revocados' : 'Revoked'; ?></option>
                <option value="expired" <?php echo $status === 'expired' ? 'selected' : ''; ?>><?php echo $isEs ? 'Expirados' : 'Expired'; ?></option>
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

<div class="card" data-bulk-scope>
    <form id="bulk-entitlements-form" method="post" action="<?php echo Security::e($app->url('/admin/entitlements/bulk', $lang)); ?>"
          data-confirm="<?php echo Security::e($isEs ? '¿Revocar todos los permisos seleccionados?' : 'Revoke all selected entitlements?'); ?>">
        <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
    </form>

    <?php if (empty($entitlements)): ?>
        <div class="empty-state"><p style="margin:0;"><?php echo $isEs ? 'No se encontraron permisos.' : 'No entitlements found.'; ?></p></div>
    <?php else: ?>
        <div class="bulk-bar" data-bulk-bar>
            <div class="body-sm"><strong data-bulk-count>0</strong> <?php echo $isEs ? 'seleccionados' : 'selected'; ?></div>
            <div class="bulk-actions">
                <button type="submit" form="bulk-entitlements-form" name="bulk_action" value="revoke" class="btn btn-destructive btn-sm" data-bulk-submit disabled>
                    <?php echo Icons::svg('x', 14); ?>
                    <span><?php echo $isEs ? 'Revocar seleccionados' : 'Revoke selected'; ?></span>
                </button>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="col-check"><input type="checkbox" data-select-all aria-label="<?php echo $isEs ? 'Seleccionar todos' : 'Select all'; ?>"></th>
                        <th><?php echo $isEs ? 'Usuario' : 'User'; ?></th>
                        <th><?php echo $isEs ? 'Tipo' : 'Type'; ?></th>
                        <th><?php echo $isEs ? 'Objetivo' : 'Target'; ?></th>
                        <th><?php echo $isEs ? 'Estado' : 'Status'; ?></th>
                        <th><?php echo $isEs ? 'Vence' : 'Expires'; ?></th>
                        <th><?php echo $isEs ? 'Acciones' : 'Actions'; ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entitlements as $e): ?>
                        <?php $isAct = (string)$e['status'] === 'active'; ?>
                        <tr>
                            <td class="col-check"><input type="checkbox" form="bulk-entitlements-form" name="ids[]" value="<?php echo (int)$e['id']; ?>" data-row-check aria-label="#<?php echo (int)$e['id']; ?>"></td>
                            <td><a href="<?php echo Security::e($app->url('/admin/users/' . $e['user_id'], $lang)); ?>"><?php echo Security::e((string)$e['email']); ?></a></td>
                            <td><code><?php echo Security::e((string)$e['entitlement_type']); ?></code></td>
                            <td><?php echo Security::e((string)($e['test_slug'] ?: ($e['target_id'] ?? 'ALL'))); ?></td>
                            <td><span class="badge <?php echo $isAct ? 'badge-success' : 'badge-error'; ?>" style="margin:0;"><?php echo Security::e((string)$e['status']); ?></span></td>
                            <td class="text-muted"><?php echo $e['expires_at'] !== null ? Security::e((string)$e['expires_at']) : ($isEs ? 'Permanente' : 'Permanent'); ?></td>
                            <td>
                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                    <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/admin/entitlements/' . $e['id'] . '/edit', $lang)); ?>">
                                        <?php echo Icons::svg('edit', 14); ?>
                                    </a>
                                    <?php if ($isAct): ?>
                                        <form method="post" action="<?php echo Security::e($app->url('/admin/entitlements/' . $e['id'] . '/revoke', $lang)); ?>" class="inline-form"
                                              data-confirm="<?php echo Security::e($isEs ? '¿Revocar este derecho de acceso?' : 'Revoke this entitlement?'); ?>">
                                            <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                                            <button type="submit" class="btn btn-destructive btn-sm"><?php echo $isEs ? 'Revocar' : 'Revoke'; ?></button>
                                        </form>
                                    <?php endif; ?>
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
                       href="<?php echo Security::e($app->url('/admin/entitlements?q=' . urlencode((string)$q) . '&type=' . urlencode((string)$type) . '&status=' . urlencode((string)$status) . '&per_page=' . $perPage . '&page=' . $pg, $lang)); ?>">
                        <?php echo $pg; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
