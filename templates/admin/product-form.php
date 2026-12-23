<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app  = App::getInstance();
$lang = I18n::getInstance()->lang();
$isEs = $lang === 'es';
$p    = $product ?? null;
$isEdit = $p !== null;
?>
<div class="admin-page-head">
    <div>
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?php echo Security::e($app->url('/admin', $lang)); ?>">Admin</a>
            <span class="sep">/</span>
            <a href="<?php echo Security::e($app->url('/admin/products', $lang)); ?>"><?php echo $isEs ? 'Productos' : 'Products'; ?></a>
            <span class="sep">/</span>
            <span><?php echo $isEdit ? ($isEs ? 'Editar' : 'Edit') : ($isEs ? 'Nuevo' : 'New'); ?></span>
        </nav>
        <h1><?php echo $isEdit ? ($isEs ? 'Editar Producto' : 'Edit Product') : ($isEs ? 'Nuevo Producto / Bundle' : 'New Product / Bundle'); ?></h1>
    </div>
    <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/admin/products', $lang)); ?>">
        <?php echo Icons::svg('arrow-left', 14); ?>
        <span><?php echo $isEs ? 'Volver al listado' : 'Back to list'; ?></span>
    </a>
</div>

<div class="card" style="max-width: 820px;">
    <form method="post" action="<?php echo Security::e($app->url('/admin/products/save', $lang)); ?>">
        <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
        <input type="hidden" name="product_id" value="<?php echo $isEdit ? (int)$p['id'] : 0; ?>">

        <div class="admin-grid-2">
            <div class="form-field">
                <label class="form-label" for="slug">Slug *</label>
                <input class="form-input" id="slug" name="slug" required placeholder="self-discovery-bundle" value="<?php echo Security::e((string)($p['slug'] ?? '')); ?>">
            </div>
            <div class="form-field">
                <label class="form-label" for="product_type"><?php echo $isEs ? 'Tipo de Producto' : 'Product Type'; ?></label>
                <select class="form-input" id="product_type" name="product_type">
                    <?php
                    $types = [
                        'single_test'   => $isEs ? 'Informe Completo Individual' : 'Single Test Full Report',
                        'bundle'        => $isEs ? 'Bundle Multi-Test' : 'Multi-Test Bundle',
                        'all_access'    => $isEs ? 'Pase Acceso Completo' : 'All-Access Pass',
                        'couple_report' => $isEs ? 'Informe de Pareja' : 'Couple Compatibility Report',
                        'guide'         => $isEs ? 'Guía Complementaria' : 'Complementary Guide',
                        'program'       => $isEs ? 'Programa de Ejercicios (30/60/90d)' : 'Timed Exercise Program (30/60/90d)',
                    ];
                    foreach ($types as $tk => $tl): ?>
                        <option value="<?php echo $tk; ?>" <?php echo ($p['product_type'] ?? 'single_test') === $tk ? 'selected' : ''; ?>><?php echo Security::e($tl); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="admin-grid-2">
            <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Nombre (ES) *' : 'Name (ES) *'; ?></label><input class="form-input" name="name_es" required value="<?php echo Security::e((string)($p['name_es'] ?? '')); ?>"></div>
            <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Nombre (EN) *' : 'Name (EN) *'; ?></label><input class="form-input" name="name_en" required value="<?php echo Security::e((string)($p['name_en'] ?? '')); ?>"></div>
        </div>

        <div class="admin-grid-2">
            <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Descripción (ES)' : 'Description (ES)'; ?></label><textarea class="form-input" name="description_es"><?php echo Security::e((string)($p['description_es'] ?? '')); ?></textarea></div>
            <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Descripción (EN)' : 'Description (EN)'; ?></label><textarea class="form-input" name="description_en"><?php echo Security::e((string)($p['description_en'] ?? '')); ?></textarea></div>
        </div>

        <div class="admin-grid-2">
            <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Precio USD *' : 'Price USD *'; ?></label><input class="form-input" name="price_usd" type="number" step="0.01" required value="<?php echo Security::e((string)($p['price_usd'] ?? '')); ?>"></div>
            <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Duración en días (vacío = Permanente)' : 'Duration Days (blank = Permanent)'; ?></label><input class="form-input" name="duration_days" type="number" value="<?php echo Security::e((string)($p['duration_days'] ?? '')); ?>"></div>
        </div>

        <div class="admin-grid-2">
            <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Moneda Local (ISO)' : 'Local Currency (ISO)'; ?></label><input class="form-input" name="local_currency" value="<?php echo Security::e((string)($p['local_currency'] ?? 'ARS')); ?>"></div>
            <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Precio Local (MercadoPago / Transferencia)' : 'Local Price (MercadoPago / Transfer)'; ?></label><input class="form-input" name="price_local" type="number" step="0.01" value="<?php echo Security::e((string)($p['price_local'] ?? '')); ?>"></div>
        </div>

        <div class="form-field">
            <label class="form-label"><?php echo $isEs ? 'Estado' : 'Status'; ?></label>
            <select class="form-input" name="is_active">
                <option value="1" <?php echo (int)($p['is_active'] ?? 1) === 1 ? 'selected' : ''; ?>><?php echo $isEs ? 'Activo' : 'Active'; ?></option>
                <option value="0" <?php echo (int)($p['is_active'] ?? 1) === 0 ? 'selected' : ''; ?>><?php echo $isEs ? 'Inactivo' : 'Inactive'; ?></option>
            </select>
        </div>

        <div class="form-field">
            <label class="form-label"><?php echo $isEs ? 'Tests Incluidos' : 'Included Tests'; ?></label>
            <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 8px; max-height: 220px; overflow-y: auto; padding: var(--space-3); background: var(--surface-secondary); border-radius: var(--radius-md); border: 1px solid var(--border);">
                <?php foreach ($tests as $t): ?>
                    <label class="form-check">
                        <input type="checkbox" name="test_ids[]" value="<?php echo (int)$t['id']; ?>" <?php echo in_array((int)$t['id'], $selectedTestIds ?? [], true) ? 'checked' : ''; ?>>
                        <span><code><?php echo Security::e((string)$t['slug']); ?></code></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div style="display:flex; gap: var(--space-3); margin-top: var(--space-4);">
            <button type="submit" class="btn btn-primary">
                <?php echo Icons::svg('check-circle', 15); ?>
                <span><?php echo $isEs ? 'Guardar Producto' : 'Save Product'; ?></span>
            </button>
            <a class="btn btn-outline" href="<?php echo Security::e($app->url('/admin/products', $lang)); ?>"><?php echo $isEs ? 'Cancelar' : 'Cancel'; ?></a>
        </div>
    </form>
</div>

