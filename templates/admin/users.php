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
            <span><?php echo $isEs ? 'Usuarios' : 'Users'; ?></span>
        </nav>
        <h1><?php echo $isEs ? 'Gestión de Usuarios' : 'User Management'; ?> <span class="badge badge-muted" style="vertical-align:middle; margin-left:6px;"><?php echo (int)$total; ?></span></h1>
        <p class="body-sm text-secondary" style="margin:0;"><?php echo $isEs ? 'Consulta perfiles, compras, resultados, permisos activos y estado de cada cuenta.' : 'Inspect user profiles, purchases, results, active entitlements, and account status.'; ?></p>
    </div>
    <a class="btn btn-primary btn-sm" href="<?php echo Security::e($app->url('/admin/users/new', $lang)); ?>">
        <?php echo Icons::svg('plus', 15); ?>
        <span><?php echo $isEs ? 'Nuevo Usuario' : 'New User'; ?></span>
    </a>
</div>

<div class="card" style="margin-bottom: var(--space-5);">
    <form method="get" action="<?php echo Security::e($app->url('/admin/users', $lang)); ?>" style="display:flex; gap: var(--space-3); flex-wrap:wrap; align-items:flex-end;">
        <div style="flex:1; min-width:200px;">
            <label class="form-label" for="q"><?php echo $isEs ? 'Buscar (nombre, email o ID)' : 'Search (name, email or ID)'; ?></label>
            <input class="form-input" id="q" name="q" value="<?php echo Security::e((string)$q); ?>" placeholder="Ej. #42, ana@...">
        </div>
        <div>
            <label class="form-label" for="status"><?php echo $isEs ? 'Estado' : 'Status'; ?></label>
            <select class="form-input" id="status" name="status">
                <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>><?php echo $isEs ? 'Todos' : 'All'; ?></option>
                <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>><?php echo $isEs ? 'Activos' : 'Active'; ?></option>
                <option value="blocked" <?php echo $status === 'blocked' ? 'selected' : ''; ?>><?php echo $isEs ? 'Bloqueados' : 'Blocked'; ?></option>
            </select>
        </div>
        <div>
            <label class="form-label" for="activity"><?php echo $isEs ? 'Actividad' : 'Activity'; ?></label>
            <select class="form-input" id="activity" name="activity">
                <option value="all" <?php echo $activity === 'all' ? 'selected' : ''; ?>><?php echo $isEs ? 'Cualquiera' : 'Any'; ?></option>
                <option value="with_attempts" <?php echo $activity === 'with_attempts' ? 'selected' : ''; ?>><?php echo $isEs ? 'Con tests realizados' : 'With test attempts'; ?></option>
                <option value="with_orders" <?php echo $activity === 'with_orders' ? 'selected' : ''; ?>><?php echo $isEs ? 'Con compras pagas' : 'With paid orders'; ?></option>
                <option value="recent_30d" <?php echo $activity === 'recent_30d' ? 'selected' : ''; ?>><?php echo $isEs ? 'Acceso últimos 30 días' : 'Active last 30 days'; ?></option>
            </select>
        </div>
        <div>
            <label class="form-label" for="from"><?php echo $isEs ? 'Desde' : 'From'; ?></label>
            <input class="form-input" id="from" name="from" type="date" value="<?php echo Security::e((string)$dateFrom); ?>">
        </div>
        <div>
            <label class="form-label" for="to"><?php echo $isEs ? 'Hasta' : 'To'; ?></label>
            <input class="form-input" id="to" name="to" type="date" value="<?php echo Security::e((string)$dateTo); ?>">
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
    <form id="bulk-users-form" method="post" action="<?php echo Security::e($app->url('/admin/users/bulk', $lang)); ?>"
          data-confirm="<?php echo Security::e($isEs ? '¿Aplicar esta acción a los usuarios seleccionados?' : 'Apply this action to the selected users?'); ?>">
        <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
    </form>

    <?php if (empty($users)): ?>
        <div class="empty-state"><p style="margin:0;"><?php echo $isEs ? 'No se encontraron usuarios.' : 'No users found.'; ?></p></div>
    <?php else: ?>
        <div class="bulk-bar" data-bulk-bar>
            <div class="body-sm"><strong data-bulk-count>0</strong> <?php echo $isEs ? 'seleccionados' : 'selected'; ?></div>
            <div class="bulk-actions">
                <button type="submit" form="bulk-users-form" name="bulk_action" value="activate" class="btn btn-primary btn-sm" data-bulk-submit disabled>
                    <?php echo Icons::svg('user-check', 14); ?>
                    <span><?php echo $isEs ? 'Activar seleccionados' : 'Activate selected'; ?></span>
                </button>
                <button type="submit" form="bulk-users-form" name="bulk_action" value="block" class="btn btn-destructive btn-sm" data-bulk-submit disabled>
                    <?php echo Icons::svg('user-x', 14); ?>
                    <span><?php echo $isEs ? 'Bloquear seleccionados' : 'Block selected'; ?></span>
                </button>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="col-check"><input type="checkbox" data-select-all aria-label="<?php echo $isEs ? 'Seleccionar todos' : 'Select all'; ?>"></th>
                        <th>ID</th>
                        <th><?php echo $isEs ? 'Usuario' : 'User'; ?></th>
                        <th><?php echo $isEs ? 'Rol / Estado' : 'Role / Status'; ?></th>
                        <th><?php echo $isEs ? 'Tests' : 'Attempts'; ?></th>
                        <th><?php echo $isEs ? 'Compras' : 'Orders'; ?></th>
                        <th><?php echo $isEs ? 'Registro / Último acceso' : 'Registered / Last Login'; ?></th>
                        <th><?php echo $isEs ? 'Acciones' : 'Actions'; ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <?php $isAct = (int)$u['is_active'] === 1; ?>
                        <tr>
                            <td class="col-check">
                                <?php if ((int)$admin['id'] !== (int)$u['id']): ?>
                                    <input type="checkbox" form="bulk-users-form" name="ids[]" value="<?php echo (int)$u['id']; ?>" data-row-check aria-label="#<?php echo (int)$u['id']; ?>">
                                <?php endif; ?>
                            </td>
                            <td><code>#<?php echo (int)$u['id']; ?></code></td>
                            <td>
                                <strong><?php echo Security::e(trim((string)$u['first_name'] . ' ' . (string)$u['last_name'])); ?></strong>
                                <div class="caption text-muted"><?php echo Security::e((string)$u['email']); ?></div>
                            </td>
                            <td>
                                <span class="badge <?php echo $u['role'] === 'admin' ? 'badge-info' : 'badge-muted'; ?>" style="margin:0;"><?php echo Security::e(strtoupper((string)$u['role'])); ?></span>
                                <span class="badge <?php echo $isAct ? 'badge-success' : 'badge-error'; ?>" style="margin:0;"><?php echo $isAct ? ($isEs ? 'Activo' : 'Active') : ($isEs ? 'Bloqueado' : 'Blocked'); ?></span>
                            </td>
                            <td><?php echo (int)$u['attempts_count']; ?></td>
                            <td><?php echo (int)$u['paid_orders_count']; ?></td>
                            <td class="caption text-muted">
                                <div><?php echo Security::e(substr((string)$u['created_at'], 0, 10)); ?></div>
                                <div><?php echo !empty($u['last_login_at']) ? Security::e(substr((string)$u['last_login_at'], 0, 16)) : '—'; ?></div>
                            </td>
                            <td>
                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                    <a class="btn btn-primary btn-sm" href="<?php echo Security::e($app->url('/admin/users/' . $u['id'], $lang)); ?>">
                                        <?php echo Icons::svg('user', 14); ?>
                                        <span><?php echo $isEs ? 'Perfil' : 'Profile'; ?></span>
                                    </a>
                                    <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/admin/users/' . $u['id'] . '/edit', $lang)); ?>">
                                        <?php echo Icons::svg('edit', 14); ?>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="pagination-bar">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <a class="btn btn-sm <?php echo $p === $page ? 'btn-primary' : 'btn-outline'; ?>"
                       href="<?php echo Security::e($app->url('/admin/users?q=' . urlencode((string)$q) . '&status=' . urlencode((string)$status) . '&activity=' . urlencode((string)$activity) . '&from=' . urlencode((string)$dateFrom) . '&to=' . urlencode((string)$dateTo) . '&per_page=' . $perPage . '&page=' . $p, $lang)); ?>">
                        <?php echo $p; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
