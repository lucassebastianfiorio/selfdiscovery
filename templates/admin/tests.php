<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\CatalogSeeder;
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
            <span><?php echo $isEs ? 'Tests y Versiones' : 'Tests & Versions'; ?></span>
        </nav>
        <h1><?php echo $isEs ? 'Catálogo de Tests' : 'Assessments Catalog'; ?> <span class="badge badge-muted" style="vertical-align:middle; margin-left:6px;"><?php echo (int)$total; ?></span></h1>
        <p class="body-sm text-secondary" style="margin:0;"><?php echo $isEs ? 'Gestiona categorías, versiones, modalidades SHORT/FULL, preguntas y publicación.' : 'Manage categories, versions, SHORT/FULL modalities, questions, and publication.'; ?></p>
    </div>
    <a class="btn btn-primary" href="<?php echo Security::e($app->url('/admin/tests/new', $lang)); ?>">
        <?php echo Icons::svg('plus', 16); ?>
        <span><?php echo $isEs ? 'Nuevo Test' : 'New Test'; ?></span>
    </a>
</div>

<div class="card" style="margin-bottom: var(--space-5);">
    <form method="get" action="<?php echo Security::e($app->url('/admin/tests', $lang)); ?>" style="display:flex; gap: var(--space-3); flex-wrap:wrap; align-items:flex-end;">
        <div style="flex:1; min-width:200px;">
            <label class="form-label" for="q"><?php echo $isEs ? 'Buscar' : 'Search'; ?></label>
            <input class="form-input" id="q" name="q" value="<?php echo Security::e((string)$q); ?>" placeholder="<?php echo $isEs ? 'Nombre o slug...' : 'Title or slug...'; ?>">
        </div>
        <div>
            <label class="form-label" for="category"><?php echo $isEs ? 'Categoría' : 'Category'; ?></label>
            <select class="form-input" id="category" name="category">
                <option value=""><?php echo $isEs ? 'Todas las categorías' : 'All categories'; ?></option>
                <?php foreach (CatalogSeeder::CATEGORIES as $ck => $cm): ?>
                    <option value="<?php echo Security::e($ck); ?>" <?php echo $category === $ck ? 'selected' : ''; ?>><?php echo Security::e($cm[$isEs ? 'es' : 'en']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label" for="status"><?php echo $isEs ? 'Estado' : 'Status'; ?></label>
            <select class="form-input" id="status" name="status">
                <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>><?php echo $isEs ? 'Todos' : 'All'; ?></option>
                <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>><?php echo $isEs ? 'Publicados' : 'Published'; ?></option>
                <option value="draft" <?php echo $status === 'draft' ? 'selected' : ''; ?>><?php echo $isEs ? 'Borradores' : 'Drafts'; ?></option>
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
    <form id="bulk-tests-form" method="post" action="<?php echo Security::e($app->url('/admin/tests/bulk', $lang)); ?>">
        <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
    </form>

    <?php if (empty($tests)): ?>
        <div class="empty-state"><p style="margin:0;"><?php echo $isEs ? 'No se encontraron tests con ese filtro.' : 'No tests match this filter.'; ?></p></div>
    <?php else: ?>
        <div class="bulk-bar" data-bulk-bar>
            <div class="body-sm">
                <strong data-bulk-count>0</strong> <?php echo $isEs ? 'seleccionados' : 'selected'; ?>
            </div>
            <div class="bulk-actions">
                <button type="submit" form="bulk-tests-form" name="bulk_action" value="publish" class="btn btn-primary btn-sm" data-bulk-submit disabled>
                    <?php echo Icons::svg('check-circle', 14); ?>
                    <span><?php echo $isEs ? 'Publicar seleccionados' : 'Publish selected'; ?></span>
                </button>
                <button type="submit" form="bulk-tests-form" name="bulk_action" value="unpublish" class="btn btn-outline btn-sm" data-bulk-submit disabled>
                    <?php echo Icons::svg('x', 14); ?>
                    <span><?php echo $isEs ? 'Desactivar seleccionados' : 'Unpublish selected'; ?></span>
                </button>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="col-check">
                            <input type="checkbox" data-select-all aria-label="<?php echo $isEs ? 'Seleccionar todos' : 'Select all'; ?>">
                        </th>
                        <th><?php echo $isEs ? 'Test' : 'Assessment'; ?></th>
                        <th><?php echo $isEs ? 'Categoría' : 'Category'; ?></th>
                        <th><?php echo $isEs ? 'Estado' : 'Status'; ?></th>
                        <th><?php echo $isEs ? 'Acciones' : 'Actions'; ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tests as $t): ?>
                        <?php
                        $isActive = (int)$t['is_active'] === 1;
                        $catCode  = (string)($t['category'] ?? 'personality');
                        ?>
                        <tr>
                            <td class="col-check">
                                <input type="checkbox" form="bulk-tests-form" name="ids[]" value="<?php echo (int)$t['id']; ?>" data-row-check aria-label="<?php echo Security::e((string)$t['slug']); ?>">
                            </td>
                            <td>
                                <div style="display:flex; align-items:center; gap: var(--space-2);">
                                    <span style="color: var(--brand-primary); display:inline-flex;"><?php echo Icons::svg((string)($t['icon_name'] ?? 'sparkles'), 17); ?></span>
                                    <div>
                                        <strong><?php echo Security::e((string)($t['display_title'] ?: $t['slug'])); ?></strong>
                                        <div class="caption text-muted">
                                            <code><?php echo Security::e((string)$t['slug']); ?></code>
                                            <?php if ((int)($t['requires_age_gate'] ?? 0) === 1): ?>&middot; <span class="badge badge-warning" style="margin:0; padding:1px 6px;">+18</span><?php endif; ?>
                                            <?php if ((int)($t['clinical_warning'] ?? 0) === 1): ?>&middot; <span class="badge badge-info" style="margin:0; padding:1px 6px;"><?php echo $isEs ? 'Aviso no clínico' : 'Non-clinical'; ?></span><?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge badge-muted" style="margin:0;"><?php echo Security::e(CatalogSeeder::categoryLabel($catCode, $lang)); ?></span></td>
                            <td>
                                <span class="badge <?php echo $isActive ? 'badge-success' : 'badge-warning'; ?>" style="margin:0;">
                                    <?php echo $isActive ? ($isEs ? 'Publicado' : 'Published') : ($isEs ? 'Borrador' : 'Draft'); ?>
                                </span>
                            </td>
                            <td>
                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                    <a class="btn btn-primary btn-sm" href="<?php echo Security::e($app->url('/admin/tests/' . $t['id'], $lang)); ?>"
                                       aria-label="<?php echo $isEs ? 'Gestionar' : 'Manage'; ?>" title="<?php echo $isEs ? 'Gestionar' : 'Manage'; ?>">
                                        <?php echo Icons::svg('edit', 14); ?>
                                    </a>
                                    <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $t['id'] . '/delete', $lang)); ?>" class="inline-form"
                                          data-confirm="<?php echo Security::e($isEs ? '¿Eliminar o desactivar este test?' : 'Delete or deactivate this test?'); ?>">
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
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <a class="btn btn-sm <?php echo $p === $page ? 'btn-primary' : 'btn-outline'; ?>"
                       href="<?php echo Security::e($app->url('/admin/tests?q=' . urlencode((string)$q) . '&category=' . urlencode((string)$category) . '&status=' . urlencode((string)$status) . '&per_page=' . $perPage . '&page=' . $p, $lang)); ?>">
                        <?php echo $p; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
