<?php
declare(strict_types=1);

use App\Commerce\PricingResolverService;
use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app  = App::getInstance();
$lang = I18n::getInstance()->lang();
$isEs = $lang === 'es';
$vid  = $version ? (int)$version['id'] : 0;
$isDraft = $version && ($version['status'] === 'draft');
$tabs = $isEs ? [
    'general'    => '1. General',
    'modalities' => '2. Modalidades y Planes',
    'questions'  => '3. Preguntas',
    'scoring'    => '4. Evaluación',
    'results'    => '5. Resultados',
    'pricing'    => '6. Precios y Promos',
    'seo'        => '7. SEO',
    'stats'      => '8. Estadísticas',
] : [
    'general'    => '1. General',
    'modalities' => '2. Modalities & Plans',
    'questions'  => '3. Questions',
    'scoring'    => '4. Scoring',
    'results'    => '5. Results',
    'pricing'    => '6. Pricing & Promos',
    'seo'        => '7. SEO',
    'stats'      => '8. Statistics',
];
?>
<div class="admin-page-head">
    <div>
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?php echo Security::e($app->url('/admin')); ?>">Admin</a>
            <span class="sep">/</span>
            <a href="<?php echo Security::e($app->url('/admin/tests')); ?>">Tests</a>
            <span class="sep">/</span>
            <span><?php echo Security::e((string)$test['slug']); ?></span>
        </nav>
        <h1><?php echo $isEs ? 'Evaluación:' : 'Test:'; ?> <code><?php echo Security::e((string)$test['slug']); ?></code></h1>
        <p class="body-sm text-secondary" style="margin:0;">
            <?php echo $isEs ? 'Versión:' : 'Version:'; ?> <span class="badge <?php echo $isDraft ? 'badge-warning' : 'badge-success'; ?>">v<?php echo $version ? (int)$version['version_number'] : 0; ?> &middot; <?php echo Security::e(strtoupper((string)($version['status'] ?? 'NONE'))); ?></span>
            &nbsp;<?php echo $isEs ? 'Disponibilidad:' : 'Availability:'; ?> <span class="badge badge-info"><?php echo Security::e(strtoupper((string)($test['availability_status'] ?? 'active'))); ?></span>
        </p>
    </div>
    <div style="display:flex; gap: var(--space-2); flex-wrap:wrap;">
        <?php if ($version && !$isDraft): ?>
            <form method="post" action="<?php echo Security::e($app->url('/admin/versions/' . $vid . '/clone', $lang)); ?>" class="inline-form">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <button type="submit" class="btn btn-outline btn-sm"><?php echo $isEs ? 'Clonar a Nuevo Borrador' : 'Clone to New Draft'; ?></button>
            </form>
        <?php elseif ($version && $isDraft): ?>
            <form method="post" action="<?php echo Security::e($app->url('/admin/versions/' . $vid . '/publish', $lang)); ?>" class="inline-form">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <button type="submit" class="btn btn-primary btn-sm" <?php echo !empty($validationErrors) ? 'disabled' : ''; ?>>
                    <?php echo Icons::svg('check-circle', 15); ?>
                    <span><?php echo $isEs ? 'Publicar Borrador' : 'Publish Draft'; ?></span>
                </button>
            </form>
        <?php endif; ?>
        <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/tests/' . $test['slug'], $lang)); ?>" target="_blank" rel="noopener">
            <span><?php echo $isEs ? 'Ver Landing' : 'View Landing'; ?></span>
            <?php echo Icons::svg('external-link', 14); ?>
        </a>
    </div>
</div>

<?php if ($isDraft && !empty($validationErrors)): ?>
    <div class="alert alert-error" style="margin-bottom: var(--space-4);" role="alert">
        <?php echo Icons::svg('alert-circle', 18); ?>
        <div>
            <strong><?php echo $isEs ? 'Requisitos pendientes para publicar este borrador:' : 'Requirements before publishing this draft:'; ?></strong>
            <ul style="margin:6px 0 0 18px;">
                <?php foreach ($validationErrors as $ve): ?>
                    <li><?php echo Security::e((string)$ve); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<!-- 8-Tab Navigation -->
<nav class="tabs-bar" aria-label="Test Configuration Tabs">
    <?php foreach ($tabs as $key => $label): ?>
        <a class="tab-link <?php echo $tab === $key ? 'active' : ''; ?>"
           href="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '?tab=' . $key . '&version_id=' . $vid, $lang)); ?>">
            <?php echo Security::e($label); ?>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($tab === 'general'): ?>
    <div class="card" style="max-width:680px;">
        <h2><?php echo $isEs ? '1. Información General y Disponibilidad' : '1. General Information & Availability'; ?></h2>
        <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/general', $lang)); ?>">
            <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
            <div class="form-field">
                <label class="form-label"><?php echo $isEs ? 'Estado de Disponibilidad' : 'Availability Status'; ?></label>
                <select class="form-input" name="availability_status">
                    <?php $statusLabels = $isEs
                        ? ['draft' => 'Borrador', 'active' => 'Activo', 'inactive' => 'Inactivo', 'scheduled' => 'Programado']
                        : ['draft' => 'Draft', 'active' => 'Active', 'inactive' => 'Inactive', 'scheduled' => 'Scheduled']; ?>
                    <?php foreach ($statusLabels as $st => $lbl): ?>
                        <option value="<?php echo $st; ?>" <?php echo ($test['availability_status'] ?? 'active') === $st ? 'selected' : ''; ?>><?php echo $lbl; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="admin-grid-2">
                <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Disponible desde (UTC)' : 'Available from (UTC)'; ?></label><input class="form-input" type="datetime-local" name="available_from" value="<?php echo !empty($test['available_from']) ? Security::e(str_replace(' ', 'T', substr((string)$test['available_from'], 0, 16))) : ''; ?>"></div>
                <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Disponible hasta (UTC)' : 'Available until (UTC)'; ?></label><input class="form-input" type="datetime-local" name="available_until" value="<?php echo !empty($test['available_until']) ? Security::e(str_replace(' ', 'T', substr((string)$test['available_until'], 0, 16))) : ''; ?>"></div>
            </div>
            <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Orden en Catálogo' : 'Catalog Sort Order'; ?></label><input class="form-input" type="number" name="sort_order" value="<?php echo (int)$test['sort_order']; ?>"></div>
            <div class="form-field"><label class="form-check"><input type="checkbox" name="is_featured" value="1" <?php echo (int)$test['is_featured'] === 1 ? 'checked' : ''; ?>> <span><?php echo $isEs ? 'Destacado en portada' : 'Featured on homepage'; ?></span></label></div>
            <div class="form-field"><label class="form-check"><input type="checkbox" name="supports_partner" value="1" <?php echo (int)$test['supports_partner'] === 1 ? 'checked' : ''; ?>> <span><?php echo $isEs ? 'Habilitar invitaciones de pareja' : 'Enable partner invitations'; ?></span></label></div>
            <button type="submit" class="btn btn-primary"><?php echo $isEs ? 'Guardar General' : 'Save General Settings'; ?></button>
        </form>
    </div>

<?php elseif ($tab === 'modalities'): ?>
    <?php
    $selectedModId = (int)($request->query('mod_id', 0));
    $showCreateMod = (string)$request->query('new_mod', '0') === '1';
    $activeMod = null;
    foreach ($modalities as $mItem) {
        if ((int)$mItem['id'] === $selectedModId) {
            $activeMod = $mItem;
            break;
        }
    }
    if ($activeMod === null && !empty($modalities) && !$showCreateMod) {
        $activeMod = $modalities[0];
        $selectedModId = (int)$activeMod['id'];
    }
    ?>

    <!-- Modality Overview Cards & Switcher -->
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap: var(--space-3); margin-bottom: var(--space-4);">
        <div>
            <h2 style="margin:0 0 4px;"><?php echo $isEs ? 'Modalidades Configuradas' : 'Configured Modalities'; ?></h2>
            <p class="body-sm text-secondary" style="margin:0;"><?php echo $isEs ? 'Selecciona una modalidad para editar su configuración operativa y presentación comercial.' : 'Select a modality to edit its operational rules and commercial presentation.'; ?></p>
        </div>
        <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '?tab=modalities&version_id=' . $vid . '&new_mod=1', $lang)); ?>">
            <?php echo Icons::svg('plus', 15); ?>
            <span><?php echo $isEs ? 'Nueva Modalidad' : 'New Modality'; ?></span>
        </a>
    </div>

    <div class="modality-selector-grid" style="margin-bottom: var(--space-6);">
        <?php foreach ($modalities as $m): ?>
            <?php
            $isSelected = !$showCreateMod && (int)$m['id'] === $selectedModId;
            $isPaid = ($m['access_policy'] ?? 'free') === 'paid';
            $isDef  = (int)($m['is_default'] ?? 0) === 1;
            $avail  = (string)($m['availability_status'] ?? 'active');
            $availBadge = $avail === 'active' ? 'badge-success' : ($avail === 'draft' ? 'badge-warning' : 'badge-muted');
            $cLocal = $isEs
                ? (!empty($m['commercial_copy_json_es']) ? (json_decode((string)$m['commercial_copy_json_es'], true) ?: []) : [])
                : (!empty($m['commercial_copy_json_en']) ? (json_decode((string)$m['commercial_copy_json_en'], true) ?: []) : []);
            ?>
            <a href="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '?tab=modalities&version_id=' . $vid . '&mod_id=' . (int)$m['id'], $lang)); ?>"
               class="card card-interactive modality-pill-card <?php echo $isSelected ? 'is-selected' : ''; ?>"
               style="text-decoration:none; color:inherit; padding: var(--space-4);">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom: var(--space-2);">
                    <code><?php echo Security::e(strtoupper((string)$m['modality_code'])); ?></code>
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        <span class="badge <?php echo $isPaid ? 'badge-info' : 'badge-success'; ?>" style="margin:0;"><?php echo $isPaid ? ($isEs ? 'Pago' : 'Paid') : ($isEs ? 'Gratis' : 'Free'); ?></span>
                        <span class="badge <?php echo $availBadge; ?>" style="margin:0;"><?php echo Security::e(ucfirst($avail)); ?></span>
                        <?php if ($isDef): ?>
                            <span class="badge" style="margin:0;"><?php echo $isEs ? 'Predeterminada' : 'Default'; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <strong style="display:block; font-size:1rem; margin-bottom:4px;"><?php echo Security::e((string)($cLocal['name'] ?? $m['name'])); ?></strong>
                <div class="caption text-muted">
                    <?php echo (int)($m['active_q_count'] ?? 0); ?> <?php echo $isEs ? 'preguntas activas' : 'active questions'; ?> &middot;
                    ~<?php echo (int)$m['estimated_minutes_min']; ?>–<?php echo (int)$m['estimated_minutes_max']; ?> min
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($showCreateMod): ?>
        <div class="card" style="max-width: 620px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: var(--space-4);">
                <h2 style="margin:0;"><?php echo $isEs ? 'Crear Nueva Modalidad' : 'Create New Modality'; ?></h2>
                <a class="btn btn-ghost btn-sm" href="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '?tab=modalities&version_id=' . $vid, $lang)); ?>"><?php echo Icons::svg('x', 16); ?></a>
            </div>
            <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/modalities/create', $lang)); ?>">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <input type="hidden" name="version_id" value="<?php echo $vid; ?>">
                <div class="admin-grid-2">
                    <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Código único (ej. express, pro)' : 'Unique code (e.g. express, pro)'; ?></label><input class="form-input" name="modality_code" required></div>
                    <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Nombre visible' : 'Display name'; ?></label><input class="form-input" name="name" required></div>
                </div>
                <div class="admin-grid-2">
                    <div class="form-field">
                        <label class="form-label"><?php echo $isEs ? 'Política de Acceso' : 'Access Policy'; ?></label>
                        <select class="form-input" name="access_policy"><option value="free"><?php echo $isEs ? 'Gratis (Free)' : 'Free'; ?></option><option value="paid"><?php echo $isEs ? 'Pago (Paid)' : 'Paid'; ?></option></select>
                    </div>
                    <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Duración estimada (min)' : 'Estimated min'; ?></label><input class="form-input" type="number" name="estimated_minutes_min" value="5"></div>
                </div>
                <button type="submit" class="btn btn-primary"><?php echo Icons::svg('plus', 15); ?> <span><?php echo $isEs ? 'Crear Modalidad' : 'Create Modality'; ?></span></button>
            </form>
        </div>

    <?php elseif ($activeMod !== null): ?>
        <?php
        $m = $activeMod;
        $cEn = !empty($m['commercial_copy_json_en']) ? (json_decode((string)$m['commercial_copy_json_en'], true) ?: []) : [];
        $cEs = !empty($m['commercial_copy_json_es']) ? (json_decode((string)$m['commercial_copy_json_es'], true) ?: []) : [];
        $isDef = (int)($m['is_default'] ?? 0) === 1;
        ?>
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap: var(--space-3); padding-bottom: var(--space-4); margin-bottom: var(--space-5); border-bottom: 1px solid var(--border);">
                <div>
                    <h2 style="margin:0 0 4px;">
                        <?php echo $isEs ? 'Editando Modalidad:' : 'Editing Modality:'; ?>
                        <code><?php echo Security::e((string)$m['modality_code']); ?></code>
                    </h2>
                    <p class="caption text-muted" style="margin:0;">
                        <?php echo (int)($m['active_q_count'] ?? 0); ?> <?php echo $isEs ? 'preguntas activas' : 'active questions'; ?> &middot;
                        <?php echo $isEs ? 'Plantilla de resultado:' : 'Result template:'; ?> <code><?php echo Security::e((string)$m['result_template']); ?></code>
                    </p>
                </div>
                <?php if (!$isDef): ?>
                    <form method="post" action="<?php echo Security::e($app->url('/admin/versions/' . $vid . '/variants/default', $lang)); ?>" class="inline-form">
                        <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                        <input type="hidden" name="variant_id" value="<?php echo (int)$m['id']; ?>">
                        <button type="submit" class="btn btn-outline btn-sm"><?php echo Icons::svg('check-circle', 14); ?> <span><?php echo $isEs ? 'Marcar como Predeterminada' : 'Set as Default'; ?></span></button>
                    </form>
                <?php else: ?>
                    <span class="badge" style="margin:0;"><?php echo Icons::svg('check-circle', 13); ?> <span><?php echo $isEs ? 'Modalidad Predeterminada' : 'Default Modality'; ?></span></span>
                <?php endif; ?>
            </div>

            <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/modalities/save', $lang)); ?>">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <input type="hidden" name="modality_id" value="<?php echo (int)$m['id']; ?>">

                <!-- Section 1: Operational & Availability Rules -->
                <div class="modality-section">
                    <h3 class="modality-section-title"><?php echo $isEs ? '1. Acceso, Disponibilidad y Tiempos' : '1. Access, Availability & Timing'; ?></h3>
                    <div class="grid grid-3">
                        <div class="form-field">
                            <label class="form-label"><?php echo $isEs ? 'Política de Acceso' : 'Access Policy'; ?></label>
                            <select class="form-input" name="access_policy">
                                <option value="free" <?php echo $m['access_policy'] === 'free' ? 'selected' : ''; ?>><?php echo $isEs ? 'Gratis (Free)' : 'Free'; ?></option>
                                <option value="paid" <?php echo $m['access_policy'] === 'paid' ? 'selected' : ''; ?>><?php echo $isEs ? 'Pago (Paid)' : 'Paid'; ?></option>
                            </select>
                        </div>
                        <div class="form-field">
                            <label class="form-label"><?php echo $isEs ? 'Disponibilidad' : 'Availability'; ?></label>
                            <select class="form-input" name="availability_status">
                                <?php foreach (['draft', 'active', 'inactive', 'scheduled'] as $st): ?>
                                    <option value="<?php echo $st; ?>" <?php echo ($m['availability_status'] ?? 'active') === $st ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field">
                            <label class="form-label"><?php echo $isEs ? 'Orden visual' : 'Display order'; ?></label>
                            <input class="form-input" type="number" name="sort_order" value="<?php echo (int)$m['sort_order']; ?>">
                        </div>
                    </div>

                    <div class="grid grid-3">
                        <div class="form-field">
                            <label class="form-label"><?php echo $isEs ? 'Minutos estimados (mín.)' : 'Estimated minutes (min)'; ?></label>
                            <input class="form-input" type="number" name="estimated_minutes_min" value="<?php echo (int)$m['estimated_minutes_min']; ?>">
                        </div>
                        <div class="form-field">
                            <label class="form-label"><?php echo $isEs ? 'Minutos estimados (máx.)' : 'Estimated minutes (max)'; ?></label>
                            <input class="form-input" type="number" name="estimated_minutes_max" value="<?php echo (int)$m['estimated_minutes_max']; ?>">
                        </div>
                        <div class="form-field">
                            <label class="form-label"><?php echo $isEs ? 'Límite de preguntas (vacío = todas)' : 'Question limit (blank = all)'; ?></label>
                            <input class="form-input" type="number" name="question_limit" value="<?php echo $m['question_limit'] !== null ? (int)$m['question_limit'] : ''; ?>">
                        </div>
                    </div>
                </div>

                <!-- Section 2: Commercial Copy (ES & EN side-by-side) -->
                <div class="modality-section">
                    <h3 class="modality-section-title"><?php echo $isEs ? '2. Presentación Comercial (Español / Inglés)' : '2. Commercial Presentation (Spanish / English)'; ?></h3>
                    <div class="admin-grid-2">
                        <div style="background: var(--surface-secondary); border: 1px solid var(--border); border-radius: var(--radius-md); padding: var(--space-4);">
                            <div class="badge badge-muted" style="margin-bottom: var(--space-3);">Español (ES)</div>
                            <div class="form-field"><label class="form-label">Nombre comercial</label><input class="form-input" name="copy_name_es" value="<?php echo Security::e((string)($cEs['name'] ?? $m['name'])); ?>"></div>
                            <div class="admin-grid-2">
                                <div class="form-field"><label class="form-label">Etiqueta / Badge</label><input class="form-input" name="copy_badge_es" value="<?php echo Security::e((string)($cEs['badge'] ?? '')); ?>"></div>
                                <div class="form-field"><label class="form-label">Texto del Botón CTA</label><input class="form-input" name="copy_cta_es" value="<?php echo Security::e((string)($cEs['cta_label'] ?? '')); ?>"></div>
                            </div>
                            <div class="form-field"><label class="form-label">Descripción breve</label><textarea class="form-input" name="copy_desc_es"><?php echo Security::e((string)($cEs['description'] ?? '')); ?></textarea></div>
                            <div class="form-field" style="margin-bottom:0;"><label class="form-label">Características incluidas (1 por línea)</label><textarea class="form-input" name="copy_features_es"><?php echo Security::e(implode("\n", (array)($cEs['features'] ?? []))); ?></textarea></div>
                        </div>

                        <div style="background: var(--surface-secondary); border: 1px solid var(--border); border-radius: var(--radius-md); padding: var(--space-4);">
                            <div class="badge badge-muted" style="margin-bottom: var(--space-3);">English (EN)</div>
                            <div class="form-field"><label class="form-label">Commercial Name</label><input class="form-input" name="copy_name_en" value="<?php echo Security::e((string)($cEn['name'] ?? $m['name'])); ?>"></div>
                            <div class="admin-grid-2">
                                <div class="form-field"><label class="form-label">Badge Label</label><input class="form-input" name="copy_badge_en" value="<?php echo Security::e((string)($cEn['badge'] ?? '')); ?>"></div>
                                <div class="form-field"><label class="form-label">CTA Button Label</label><input class="form-input" name="copy_cta_en" value="<?php echo Security::e((string)($cEn['cta_label'] ?? '')); ?>"></div>
                            </div>
                            <div class="form-field"><label class="form-label">Short Description</label><textarea class="form-input" name="copy_desc_en"><?php echo Security::e((string)($cEn['description'] ?? '')); ?></textarea></div>
                            <div class="form-field" style="margin-bottom:0;"><label class="form-label">Included Features (1 per line)</label><textarea class="form-input" name="copy_features_en"><?php echo Security::e(implode("\n", (array)($cEn['features'] ?? []))); ?></textarea></div>
                        </div>
                    </div>
                </div>

                <div style="display:flex; justify-content:flex-end; gap: var(--space-3); padding-top: var(--space-4); border-top: 1px solid var(--border);">
                    <button type="submit" class="btn btn-primary">
                        <?php echo Icons::svg('check-circle', 16); ?>
                        <span><?php echo $isEs ? 'Guardar Configuración de Modalidad' : 'Save Modality Settings'; ?></span>
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>

<?php elseif ($tab === 'questions'): ?>
    <div class="card">
        <h2><?php echo $isEs
            ? '3. Preguntas por Modalidad ' . ($isDraft ? '(Borrador editable)' : '(Versión publicada — Clona a borrador para editar)')
            : '3. Questions by Modality ' . ($isDraft ? '(Editable Draft)' : '(Published Version — Clone to draft to edit)'); ?></h2>
        <?php foreach ($modalities as $m): ?>
            <h3><code><?php echo Security::e((string)$m['modality_code']); ?></code> — <?php echo count($questionsByModality[(int)$m['id']] ?? []); ?> <?php echo $isEs ? 'preguntas' : 'questions'; ?></h3>
            <div style="overflow-x:auto; margin-bottom:20px;">
                <table class="data-table">
                    <thead><tr><th>#</th><th><?php echo $isEs ? 'Tipo' : 'Type'; ?></th><th><?php echo $isEs ? 'Texto' : 'Text'; ?></th><th><?php echo $isEs ? 'Opciones' : 'Options'; ?></th><th><?php echo $isEs ? 'Estado' : 'Status'; ?></th></tr></thead>
                    <tbody>
                        <?php foreach (($questionsByModality[(int)$m['id']] ?? []) as $q): ?>
                            <?php
                            $qOpts = $optionsByQuestion[(int)$q['id']] ?? [];
                            $qCfg = !empty($q['config_json']) ? (json_decode((string)$q['config_json'], true) ?: []) : [];
                            $qTextPreview = $isEs
                                ? ($q['text_es'] ?: '[Usa enunciado de modalidad]')
                                : ($q['text_en'] ?: '[Uses modality stem]');
                            ?>
                            <tr>
                                <td><?php echo (int)$q['external_id']; ?></td>
                                <td><code><?php echo Security::e((string)$q['question_type']); ?></code><?php if (!empty($qCfg['reverse'])): ?> <span class="badge badge-warning">REV</span><?php endif; ?></td>
                                <td>
                                    <div><?php echo Security::e(mb_substr((string)$qTextPreview, 0, 90)); ?></div>
                                    <?php if ($isDraft): ?>
                                        <details style="margin-top:8px;">
                                            <summary class="caption" style="cursor:pointer; color:var(--brand-primary);"><?php echo $isEs ? 'Editar pregunta y opciones' : 'Edit question & options'; ?></summary>
                                            <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/questions/save', $lang)); ?>" style="margin-top:10px; padding:12px; background:var(--surface-secondary); border:1px solid var(--border); border-radius:var(--radius-md);">
                                                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                                                <input type="hidden" name="version_id" value="<?php echo $vid; ?>">
                                                <input type="hidden" name="question_id" value="<?php echo (int)$q['id']; ?>">
                                                <div class="admin-grid-2">
                                                    <div class="form-field"><label class="form-label">ES</label><input class="form-input" name="text_es" value="<?php echo Security::e((string)$q['text_es']); ?>"></div>
                                                    <div class="form-field"><label class="form-label">EN</label><input class="form-input" name="text_en" value="<?php echo Security::e((string)$q['text_en']); ?>"></div>
                                                </div>
                                                <div class="form-field">
                                                    <label class="form-check">
                                                        <input type="checkbox" name="is_reverse" value="1" <?php echo !empty($qCfg['reverse']) ? 'checked' : ''; ?>>
                                                        <span><?php echo $isEs ? 'Ítem de puntuación invertida (reverse)' : 'Reverse-scored item'; ?></span>
                                                    </label>
                                                </div>
                                                <?php if (!empty($qOpts)): ?>
                                                    <div class="caption text-muted" style="margin-bottom:6px;"><?php echo $isEs ? 'Opciones (ES / EN / Dimensión / Peso):' : 'Options (ES / EN / Dimension / Weight):'; ?></div>
                                                    <?php foreach ($qOpts as $opt): ?>
                                                        <input type="hidden" name="opt_id[]" value="<?php echo (int)$opt['id']; ?>">
                                                        <div style="display:grid; grid-template-columns: 1fr 1fr 90px 80px; gap:6px; margin-bottom:6px;">
                                                            <input class="form-input" name="opt_text_es[]" value="<?php echo Security::e((string)$opt['text_es']); ?>" placeholder="ES">
                                                            <input class="form-input" name="opt_text_en[]" value="<?php echo Security::e((string)$opt['text_en']); ?>" placeholder="EN">
                                                            <input class="form-input" name="opt_dim[]" value="<?php echo Security::e((string)($opt['dimension_code'] ?? '')); ?>" placeholder="DIM">
                                                            <input class="form-input" type="number" step="0.01" name="opt_weight[]" value="<?php echo Security::e((string)$opt['weight']); ?>">
                                                        </div>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                                <button type="submit" class="btn btn-primary btn-sm" style="margin-top:6px;"><?php echo $isEs ? 'Guardar Pregunta' : 'Save Question'; ?></button>
                                            </form>
                                        </details>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo (int)$q['option_count']; ?></td>
                                <td>
                                    <?php if ($isDraft): ?>
                                        <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/questions/toggle', $lang)); ?>" class="inline-form">
                                            <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                                            <input type="hidden" name="version_id" value="<?php echo $vid; ?>">
                                            <input type="hidden" name="question_id" value="<?php echo (int)$q['id']; ?>">
                                            <button type="submit" class="btn btn-outline btn-sm"><?php echo (int)$q['is_enabled'] === 1 ? ($isEs ? 'Activa (Desactivar)' : 'Active (Disable)') : ($isEs ? 'Inactiva (Activar)' : 'Inactive (Enable)'); ?></button>
                                        </form>
                                    <?php else: ?>
                                        <?php echo (int)$q['is_enabled'] === 1 ? ($isEs ? 'Activa' : 'Active') : ($isEs ? 'Inactiva' : 'Inactive'); ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
        <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/admin/versions/' . $vid, $lang)); ?>"><?php echo $isEs ? 'Abrir Constructor de Preguntas y Dimensiones →' : 'Open Question & Dimension Builder →'; ?></a>
    </div>

<?php elseif ($tab === 'scoring'): ?>
    <div class="card">
        <h2><?php echo $isEs ? '4. Evaluación y Puntuación' : '4. Scoring & Methodology'; ?></h2>
        <p class="text-muted"><?php echo $isEs
            ? 'Algoritmo de versión:'
            : 'Version algorithm:'; ?> <code><?php echo Security::e((string)($version['scoring_algorithm'] ?? '')); ?></code>. <?php echo $isEs
            ? 'Las modificaciones metodológicas requieren una versión borrador para preservar la inmutabilidad histórica.'
            : 'Methodological changes require a draft version to preserve historical immutability.'; ?></p>

        <?php if ($isDraft): ?>
            <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/scoring/save', $lang)); ?>" style="max-width:680px; margin-bottom: var(--space-5);">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <input type="hidden" name="version_id" value="<?php echo $vid; ?>">
                <div class="form-field">
                    <label class="form-label"><?php echo $isEs ? 'Estrategia de Puntuación' : 'Scoring Strategy'; ?></label>
                    <select class="form-input" name="scoring_algorithm">
                        <?php foreach ($algorithms as $alg): ?>
                            <option value="<?php echo Security::e((string)$alg); ?>" <?php echo ($version['scoring_algorithm'] ?? '') === $alg ? 'selected' : ''; ?>><?php echo Security::e((string)$alg); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label class="form-label"><?php echo $isEs ? 'Configuración JSON (ej. min_scale, max_scale, axes, rules)' : 'Scoring Config JSON (e.g. min_scale, max_scale, axes, rules)'; ?></label>
                    <textarea class="form-input" name="scoring_config_json" rows="4" style="font-family:monospace;"><?php echo Security::e((string)($version['scoring_config_json'] ?? '{}')); ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-sm"><?php echo $isEs ? 'Guardar Metodología' : 'Save Scoring Methodology'; ?></button>
            </form>
        <?php endif; ?>

        <table class="data-table">
            <thead><tr><th><?php echo $isEs ? 'Código' : 'Code'; ?></th><th><?php echo $isEs ? 'Nombre ES' : 'Name ES'; ?></th><th><?php echo $isEs ? 'Nombre EN' : 'Name EN'; ?></th><th><?php echo $isEs ? 'Resumen' : 'Teaser'; ?></th></tr></thead>
            <tbody>
                <?php foreach ($dimensions as $d): ?>
                    <tr>
                        <td><code><?php echo Security::e((string)$d['code']); ?></code></td>
                        <td><?php echo Security::e((string)$d['name_es']); ?></td>
                        <td><?php echo Security::e((string)$d['name_en']); ?></td>
                        <td><?php echo Security::e(mb_substr((string)($isEs ? $d['teaser_es'] : $d['teaser_en']), 0, 90)); ?>…</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($tab === 'results'): ?>
    <div class="card">
        <h2><?php echo $isEs
            ? '5. Resultados, Dimensiones e Informe Completo ' . ($isDraft ? '(Borrador editable)' : '(Solo lectura — Clona a borrador para editar)')
            : '5. Results, Dimensions & Full Report ' . ($isDraft ? '(Editable Draft)' : '(Read-only — Clone to draft to edit)'); ?></h2>
        <div style="display:flex; flex-direction:column; gap: var(--space-3);">
            <?php foreach ($dimensions as $d): ?>
                <?php
                $fEs = !empty($d['full_report_json_es']) ? (json_decode((string)$d['full_report_json_es'], true) ?: []) : [];
                $fEn = !empty($d['full_report_json_en']) ? (json_decode((string)$d['full_report_json_en'], true) ?: []) : [];
                ?>
                <div class="card" style="background:var(--surface-secondary); padding: var(--space-4);">
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
                        <div>
                            <span style="display:inline-block; width:12px; height:12px; border-radius:99px; background:<?php echo Security::e((string)$d['color_hex']); ?>; margin-right:6px;"></span>
                            <code><?php echo Security::e((string)$d['code']); ?></code>
                            <strong><?php echo Security::e((string)($isEs ? $d['name_es'] : $d['name_en'])); ?></strong>
                        </div>
                        <span class="caption text-muted"><?php echo Security::e(mb_substr((string)($isEs ? $d['teaser_es'] : $d['teaser_en']), 0, 90)); ?></span>
                    </div>
                    <?php if ($isDraft): ?>
                        <details style="margin-top:10px;">
                            <summary class="caption" style="cursor:pointer; color:var(--brand-primary);"><?php echo $isEs ? 'Editar bloques del informe (ES / EN)' : 'Edit report blocks (ES / EN)'; ?></summary>
                            <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/dimensions/save', $lang)); ?>" style="margin-top:12px;">
                                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                                <input type="hidden" name="version_id" value="<?php echo $vid; ?>">
                                <input type="hidden" name="dimension_id" value="<?php echo (int)$d['id']; ?>">
                                <div class="form-field" style="max-width:180px;">
                                    <label class="form-label"><?php echo $isEs ? 'Color (Hex)' : 'Color (Hex)'; ?></label>
                                    <input class="form-input" name="color_hex" value="<?php echo Security::e((string)$d['color_hex']); ?>">
                                </div>
                                <div class="admin-grid-2">
                                    <div>
                                        <div class="badge badge-muted" style="margin-bottom:8px;">Español (ES)</div>
                                        <div class="form-field"><label class="form-label">Nombre ES</label><input class="form-input" name="name_es" value="<?php echo Security::e((string)$d['name_es']); ?>"></div>
                                        <div class="form-field"><label class="form-label">Resumen Gratuito (Teaser ES)</label><textarea class="form-input" name="teaser_es" rows="2"><?php echo Security::e((string)$d['teaser_es']); ?></textarea></div>
                                        <div class="form-field"><label class="form-label">Informe Completo: Resumen General</label><textarea class="form-input" name="full_overview_es" rows="3"><?php echo Security::e((string)($fEs['overview'] ?? '')); ?></textarea></div>
                                        <div class="form-field"><label class="form-label">Fortalezas (1 por línea)</label><textarea class="form-input" name="full_strengths_es" rows="3"><?php echo Security::e(implode("\n", (array)($fEs['strengths'] ?? []))); ?></textarea></div>
                                        <div class="form-field"><label class="form-label">Áreas de Mejora (1 por línea)</label><textarea class="form-input" name="full_growth_es" rows="3"><?php echo Security::e(implode("\n", (array)($fEs['growth_areas'] ?? []))); ?></textarea></div>
                                        <div class="form-field"><label class="form-label">Recomendaciones (1 por línea)</label><textarea class="form-input" name="full_recs_es" rows="3"><?php echo Security::e(implode("\n", (array)($fEs['recommendations'] ?? []))); ?></textarea></div>
                                    </div>
                                    <div>
                                        <div class="badge badge-muted" style="margin-bottom:8px;">English (EN)</div>
                                        <div class="form-field"><label class="form-label">Name EN</label><input class="form-input" name="name_en" value="<?php echo Security::e((string)$d['name_en']); ?>"></div>
                                        <div class="form-field"><label class="form-label">Free Teaser (EN)</label><textarea class="form-input" name="teaser_en" rows="2"><?php echo Security::e((string)$d['teaser_en']); ?></textarea></div>
                                        <div class="form-field"><label class="form-label">Full Report: Overview</label><textarea class="form-input" name="full_overview_en" rows="3"><?php echo Security::e((string)($fEn['overview'] ?? '')); ?></textarea></div>
                                        <div class="form-field"><label class="form-label">Strengths (1 per line)</label><textarea class="form-input" name="full_strengths_en" rows="3"><?php echo Security::e(implode("\n", (array)($fEn['strengths'] ?? []))); ?></textarea></div>
                                        <div class="form-field"><label class="form-label">Growth Areas (1 per line)</label><textarea class="form-input" name="full_growth_en" rows="3"><?php echo Security::e(implode("\n", (array)($fEn['growth_areas'] ?? []))); ?></textarea></div>
                                        <div class="form-field"><label class="form-label">Recommendations (1 per line)</label><textarea class="form-input" name="full_recs_en" rows="3"><?php echo Security::e(implode("\n", (array)($fEn['recommendations'] ?? []))); ?></textarea></div>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm"><?php echo $isEs ? 'Guardar Dimensión' : 'Save Dimension'; ?></button>
                            </form>
                        </details>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Dynamic Interpretation Engine Rules (Bands, Combinations, 7-Day Actions) -->
    <?php
    $bands  = $interpRules['bands'] ?? [];
    $combos = $interpRules['combinations'] ?? [];
    $acts   = $interpRules['actions'] ?? [];
    ?>
    <div class="card" style="margin-top: var(--space-5);">
        <h2><?php echo $isEs ? 'Motor Dinámico: Rangos por Dimensión' : 'Dynamic Engine: Dimension Ranges'; ?> (<?php echo count($bands); ?>)</h2>
        <?php if (!empty($bands)): ?>
            <table class="data-table" style="margin-bottom: var(--space-4);">
                <thead><tr><th><?php echo $isEs ? 'Dimensión' : 'Dimension'; ?></th><th><?php echo $isEs ? 'Rango' : 'Range'; ?></th><th><?php echo $isEs ? 'Nivel' : 'Level'; ?></th><th><?php echo $isEs ? 'Título' : 'Title'; ?></th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($bands as $b): ?>
                        <tr>
                            <td><code><?php echo Security::e((string)$b['dimension_code']); ?></code></td>
                            <td><?php echo (int)$b['min_pct']; ?>%–<?php echo (int)$b['max_pct']; ?>%</td>
                            <td><span class="badge badge-muted"><?php echo Security::e((string)$b['level_code']); ?></span></td>
                            <td><?php echo Security::e((string)($isEs ? $b['title_es'] : $b['title_en'])); ?></td>
                            <td>
                                <?php if ($isDraft): ?>
                                    <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/rules/delete', $lang)); ?>" class="inline-form">
                                        <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                                        <input type="hidden" name="version_id" value="<?php echo $vid; ?>">
                                        <input type="hidden" name="rule_type" value="band">
                                        <input type="hidden" name="rule_id" value="<?php echo (int)$b['id']; ?>">
                                        <button type="submit" class="btn btn-ghost btn-sm" style="color:var(--error-text);"><?php echo Icons::svg('trash', 14); ?></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if ($isDraft): ?>
            <details>
                <summary class="btn btn-outline btn-sm" style="display:inline-flex; cursor:pointer;"><?php echo $isEs ? '+ Agregar Rango Interpretativo' : '+ Add Dimension Band'; ?></summary>
                <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/bands/save', $lang)); ?>" style="margin-top: var(--space-4); padding: var(--space-4); background: var(--surface-secondary); border-radius: var(--radius-md);">
                    <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                    <input type="hidden" name="version_id" value="<?php echo $vid; ?>">
                    <div class="grid grid-4">
                        <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Dimensión' : 'Dimension'; ?></label><select class="form-input" name="dimension_code"><?php foreach ($dimensions as $d): ?><option value="<?php echo Security::e((string)$d['code']); ?>"><?php echo Security::e((string)$d['code'] . ' — ' . ($isEs ? $d['name_es'] : $d['name_en'])); ?></option><?php endforeach; ?></select></div>
                        <div class="form-field"><label class="form-label">Min %</label><input class="form-input" type="number" min="0" max="100" name="min_pct" value="0"></div>
                        <div class="form-field"><label class="form-label">Max %</label><input class="form-input" type="number" min="0" max="100" name="max_pct" value="33"></div>
                        <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Nivel' : 'Level'; ?></label><select class="form-input" name="level_code"><option value="low">Low</option><option value="moderate">Moderate</option><option value="high">High</option></select></div>
                    </div>
                    <div class="admin-grid-2">
                        <div class="form-field"><label class="form-label">Título ES</label><input class="form-input" name="title_es" required></div>
                        <div class="form-field"><label class="form-label">Title EN</label><input class="form-input" name="title_en" required></div>
                    </div>
                    <div class="admin-grid-2">
                        <div class="form-field"><label class="form-label">Interpretación ES</label><textarea class="form-input" name="summary_es" rows="2"></textarea></div>
                        <div class="form-field"><label class="form-label">Interpretation EN</label><textarea class="form-input" name="summary_en" rows="2"></textarea></div>
                    </div>
                    <div class="admin-grid-2">
                        <div class="form-field"><label class="form-label">Fortalezas ES (1/línea)</label><textarea class="form-input" name="strengths_es" rows="2"></textarea></div>
                        <div class="form-field"><label class="form-label">Strengths EN (1/line)</label><textarea class="form-input" name="strengths_en" rows="2"></textarea></div>
                    </div>
                    <div class="admin-grid-2">
                        <div class="form-field"><label class="form-label">Fricciones ES (1/línea)</label><textarea class="form-input" name="frictions_es" rows="2"></textarea></div>
                        <div class="form-field"><label class="form-label">Frictions EN (1/line)</label><textarea class="form-input" name="frictions_en" rows="2"></textarea></div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm"><?php echo $isEs ? 'Guardar Rango' : 'Save Band'; ?></button>
                </form>
            </details>
        <?php endif; ?>
    </div>

    <div class="card" style="margin-top: var(--space-5);">
        <h2><?php echo $isEs ? 'Motor Dinámico: Combinaciones entre Dimensiones' : 'Dynamic Engine: Dimension Combinations'; ?> (<?php echo count($combos); ?>)</h2>
        <?php if (!empty($combos)): ?>
            <table class="data-table" style="margin-bottom: var(--space-4);">
                <thead><tr><th>Dim A</th><th>Dim B</th><th><?php echo $isEs ? 'Título' : 'Title'; ?></th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($combos as $c): ?>
                        <tr>
                            <td><code><?php echo Security::e((string)$c['dim_a_code']); ?></code> (<?php echo (int)$c['min_a']; ?>–<?php echo (int)$c['max_a']; ?>%)</td>
                            <td><code><?php echo Security::e((string)$c['dim_b_code']); ?></code> (<?php echo (int)$c['min_b']; ?>–<?php echo (int)$c['max_b']; ?>%)</td>
                            <td><?php echo Security::e((string)($isEs ? $c['title_es'] : $c['title_en'])); ?></td>
                            <td>
                                <?php if ($isDraft): ?>
                                    <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/rules/delete', $lang)); ?>" class="inline-form">
                                        <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                                        <input type="hidden" name="version_id" value="<?php echo $vid; ?>">
                                        <input type="hidden" name="rule_type" value="combination">
                                        <input type="hidden" name="rule_id" value="<?php echo (int)$c['id']; ?>">
                                        <button type="submit" class="btn btn-ghost btn-sm" style="color:var(--error-text);"><?php echo Icons::svg('trash', 14); ?></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if ($isDraft): ?>
            <details>
                <summary class="btn btn-outline btn-sm" style="display:inline-flex; cursor:pointer;"><?php echo $isEs ? '+ Agregar Combinación' : '+ Add Combination Rule'; ?></summary>
                <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/combinations/save', $lang)); ?>" style="margin-top: var(--space-4); padding: var(--space-4); background: var(--surface-secondary); border-radius: var(--radius-md);">
                    <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                    <input type="hidden" name="version_id" value="<?php echo $vid; ?>">
                    <div class="grid grid-3">
                        <div class="form-field"><label class="form-label">Dim A</label><select class="form-input" name="dim_a_code"><?php foreach ($dimensions as $d): ?><option value="<?php echo Security::e((string)$d['code']); ?>"><?php echo Security::e((string)$d['code']); ?></option><?php endforeach; ?></select></div>
                        <div class="form-field"><label class="form-label">Min A %</label><input class="form-input" type="number" name="min_a" value="65"></div>
                        <div class="form-field"><label class="form-label">Max A %</label><input class="form-input" type="number" name="max_a" value="100"></div>
                    </div>
                    <div class="grid grid-3">
                        <div class="form-field"><label class="form-label">Dim B</label><select class="form-input" name="dim_b_code"><?php foreach ($dimensions as $d): ?><option value="<?php echo Security::e((string)$d['code']); ?>"><?php echo Security::e((string)$d['code']); ?></option><?php endforeach; ?></select></div>
                        <div class="form-field"><label class="form-label">Min B %</label><input class="form-input" type="number" name="min_b" value="65"></div>
                        <div class="form-field"><label class="form-label">Max B %</label><input class="form-input" type="number" name="max_b" value="100"></div>
                    </div>
                    <div class="admin-grid-2">
                        <div class="form-field"><label class="form-label">Título ES</label><input class="form-input" name="title_es" required></div>
                        <div class="form-field"><label class="form-label">Title EN</label><input class="form-input" name="title_en" required></div>
                    </div>
                    <div class="admin-grid-2">
                        <div class="form-field"><label class="form-label">Interpretación ES</label><textarea class="form-input" name="interpretation_es" rows="2"></textarea></div>
                        <div class="form-field"><label class="form-label">Interpretation EN</label><textarea class="form-input" name="interpretation_en" rows="2"></textarea></div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm"><?php echo $isEs ? 'Guardar Combinación' : 'Save Combination'; ?></button>
                </form>
            </details>
        <?php endif; ?>
    </div>

    <div class="card" style="margin-top: var(--space-5);">
        <h2><?php echo $isEs ? 'Motor Dinámico: Actividades Plan de 7 Días' : 'Dynamic Engine: 7-Day Action Plan Items'; ?> (<?php echo count($acts); ?>)</h2>
        <?php if (!empty($acts)): ?>
            <table class="data-table" style="margin-bottom: var(--space-4);">
                <thead><tr><th><?php echo $isEs ? 'Dimensión' : 'Dimension'; ?></th><th><?php echo $isEs ? 'Nivel' : 'Level'; ?></th><th><?php echo $isEs ? 'Objetivo' : 'Goal'; ?></th><th>Min</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($acts as $a): ?>
                        <tr>
                            <td><code><?php echo Security::e((string)($a['dimension_code'] ?: 'ALL')); ?></code></td>
                            <td><span class="badge badge-muted"><?php echo Security::e((string)$a['trigger_level']); ?></span></td>
                            <td><?php echo Security::e((string)($isEs ? $a['goal_es'] : $a['goal_en'])); ?></td>
                            <td><?php echo (int)$a['est_minutes']; ?></td>
                            <td>
                                <?php if ($isDraft): ?>
                                    <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/rules/delete', $lang)); ?>" class="inline-form">
                                        <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                                        <input type="hidden" name="version_id" value="<?php echo $vid; ?>">
                                        <input type="hidden" name="rule_type" value="action">
                                        <input type="hidden" name="rule_id" value="<?php echo (int)$a['id']; ?>">
                                        <button type="submit" class="btn btn-ghost btn-sm" style="color:var(--error-text);"><?php echo Icons::svg('trash', 14); ?></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if ($isDraft): ?>
            <details>
                <summary class="btn btn-outline btn-sm" style="display:inline-flex; cursor:pointer;"><?php echo $isEs ? '+ Agregar Actividad 7 Días' : '+ Add 7-Day Action Item'; ?></summary>
                <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/actions/save', $lang)); ?>" style="margin-top: var(--space-4); padding: var(--space-4); background: var(--surface-secondary); border-radius: var(--radius-md);">
                    <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                    <input type="hidden" name="version_id" value="<?php echo $vid; ?>">
                    <div class="grid grid-3">
                        <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Dimensión (opcional)' : 'Dimension (optional)'; ?></label><select class="form-input" name="dimension_code"><option value="">ALL</option><?php foreach ($dimensions as $d): ?><option value="<?php echo Security::e((string)$d['code']); ?>"><?php echo Security::e((string)$d['code']); ?></option><?php endforeach; ?></select></div>
                        <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Nivel disparador' : 'Trigger Level'; ?></label><select class="form-input" name="trigger_level"><option value="any">Any</option><option value="low">Low</option><option value="moderate">Moderate</option><option value="high">High</option></select></div>
                        <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Minutos' : 'Est. Minutes'; ?></label><input class="form-input" type="number" name="est_minutes" value="10"></div>
                    </div>
                    <div class="admin-grid-2">
                        <div class="form-field"><label class="form-label">Objetivo ES</label><input class="form-input" name="goal_es" required></div>
                        <div class="form-field"><label class="form-label">Goal EN</label><input class="form-input" name="goal_en" required></div>
                    </div>
                    <div class="admin-grid-2">
                        <div class="form-field"><label class="form-label">Actividad ES</label><textarea class="form-input" name="activity_es" rows="2"></textarea></div>
                        <div class="form-field"><label class="form-label">Activity EN</label><textarea class="form-input" name="activity_en" rows="2"></textarea></div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm"><?php echo $isEs ? 'Guardar Actividad' : 'Save Action Item'; ?></button>
                </form>
            </details>
        <?php endif; ?>
    </div>

<?php elseif ($tab === 'pricing'): ?>
    <div class="admin-grid-2">
        <?php foreach ($products as $p): ?>
            <?php $resUsd = PricingResolverService::resolve($p, 'USD'); ?>
            <div class="card">
                <h2><?php echo $isEs ? 'Producto:' : 'Product:'; ?> <code><?php echo Security::e((string)$p['slug']); ?></code></h2>
                <p class="text-muted"><?php echo $isEs ? 'Precio activo actual:' : 'Current active price:'; ?> <strong>$<?php echo number_format((float)$resUsd['active_price'], 2); ?> USD</strong> <?php echo $resUsd['is_promo'] ? ($isEs ? '(PROMO ACTIVA)' : '(PROMO ACTIVE)') : ($isEs ? '(Base)' : '(Base)'); ?></p>
                <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/pricing/save', $lang)); ?>">
                    <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                    <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                    <div class="admin-grid-2">
                        <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Precio Base USD' : 'Base Price USD'; ?></label><input class="form-input" type="number" step="0.01" name="price_usd" value="<?php echo Security::e((string)$p['price_usd']); ?>" required></div>
                        <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Moneda Local (ISO)' : 'Local Currency (ISO)'; ?></label><input class="form-input" name="local_currency" value="<?php echo Security::e((string)$p['local_currency']); ?>"></div>
                    </div>
                    <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Precio Base Moneda Local' : 'Local Base Price'; ?></label><input class="form-input" type="number" step="0.01" name="price_local" value="<?php echo Security::e((string)($p['price_local'] ?? '')); ?>"></div>

                    <h3><?php echo $isEs ? 'Promoción Temporal (Vence automáticamente en UTC)' : 'Temporary Promotion (Auto-expires in UTC)'; ?></h3>
                    <div class="form-field"><label class="form-check"><input type="checkbox" name="promo_active" value="1" <?php echo (int)($p['promo_active'] ?? 0) === 1 ? 'checked' : ''; ?>> <span><?php echo $isEs ? 'Activar promoción' : 'Enable promotion'; ?></span></label></div>
                    <div class="admin-grid-2">
                        <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Precio Promo USD' : 'Promo Price USD'; ?></label><input class="form-input" type="number" step="0.01" name="promo_price_usd" value="<?php echo Security::e((string)($p['promo_price_usd'] ?? '')); ?>"></div>
                        <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Precio Promo Local' : 'Promo Price Local'; ?></label><input class="form-input" type="number" step="0.01" name="promo_price_local" value="<?php echo Security::e((string)($p['promo_price_local'] ?? '')); ?>"></div>
                    </div>
                    <div class="admin-grid-2">
                        <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Inicio Promo (UTC)' : 'Promo Starts (UTC)'; ?></label><input class="form-input" type="datetime-local" name="promo_starts_at" value="<?php echo !empty($p['promo_starts_at']) ? Security::e(str_replace(' ', 'T', substr((string)$p['promo_starts_at'], 0, 16))) : ''; ?>"></div>
                        <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Fin Promo (UTC)' : 'Promo Ends (UTC)'; ?></label><input class="form-input" type="datetime-local" name="promo_ends_at" value="<?php echo !empty($p['promo_ends_at']) ? Security::e(str_replace(' ', 'T', substr((string)$p['promo_ends_at'], 0, 16))) : ''; ?>"></div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><?php echo $isEs ? 'Guardar Precios y Promoción' : 'Save Pricing & Promotion'; ?></button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card" style="margin-top:20px;">
        <h2><?php echo $isEs ? 'Historial de Precios y Promociones' : 'Pricing & Promotion History'; ?></h2>
        <?php if (empty($priceHistory)): ?>
            <p class="text-muted"><?php echo $isEs ? 'Sin cambios registrados aún.' : 'No changes recorded yet.'; ?></p>
        <?php else: ?>
            <table class="data-table">
                <thead><tr><th><?php echo $isEs ? 'Producto' : 'Product'; ?></th><th><?php echo $isEs ? 'Tipo' : 'Type'; ?></th><th><?php echo $isEs ? 'USD (Ant → Nuevo)' : 'USD (Old → New)'; ?></th><th><?php echo $isEs ? 'Local (Ant → Nuevo)' : 'Local (Old → New)'; ?></th><th>Admin</th><th><?php echo $isEs ? 'Fecha UTC' : 'UTC Date'; ?></th></tr></thead>
                <tbody>
                    <?php foreach ($priceHistory as $ph): ?>
                        <tr>
                            <td><code><?php echo Security::e((string)$ph['product_slug']); ?></code></td>
                            <td><?php echo Security::e((string)$ph['change_type']); ?></td>
                            <td><?php echo Security::e((string)$ph['old_price_usd']); ?> → <?php echo Security::e((string)$ph['new_price_usd']); ?></td>
                            <td><?php echo Security::e((string)($ph['old_price_local'] ?? '—')); ?> → <?php echo Security::e((string)($ph['new_price_local'] ?? '—')); ?></td>
                            <td><?php echo Security::e((string)($ph['actor_email'] ?? 'system')); ?></td>
                            <td><?php echo Security::e((string)$ph['created_at']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

<?php elseif ($tab === 'seo'): ?>
    <div class="card">
        <h2><?php echo $isEs ? '7. SEO y Presentación (EN / ES)' : '7. SEO & Presentation (EN / ES)'; ?></h2>
        <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/seo/save', $lang)); ?>">
            <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
            <input type="hidden" name="version_id" value="<?php echo $vid; ?>">
            <div class="admin-grid-2">
                <?php foreach (['es' => 'Español (ES)', 'en' => 'English (EN)'] as $l => $lbl): ?>
                    <?php $tr = $translations[$l] ?? []; ?>
                    <div>
                        <h3><?php echo $lbl; ?></h3>
                        <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Título' : 'Title'; ?></label><input class="form-input" name="title_<?php echo $l; ?>" value="<?php echo Security::e((string)($tr['title'] ?? '')); ?>"></div>
                        <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Subtítulo' : 'Subtitle'; ?></label><input class="form-input" name="subtitle_<?php echo $l; ?>" value="<?php echo Security::e((string)($tr['subtitle'] ?? '')); ?>"></div>
                        <div class="form-field"><label class="form-label">H1</label><input class="form-input" name="h1_<?php echo $l; ?>" value="<?php echo Security::e((string)($tr['h1'] ?? '')); ?>"></div>
                        <div class="form-field"><label class="form-label">SEO Title</label><input class="form-input" name="seo_title_<?php echo $l; ?>" value="<?php echo Security::e((string)($tr['seo_title'] ?? '')); ?>"></div>
                        <div class="form-field"><label class="form-label">Meta Description</label><textarea class="form-input" name="seo_desc_<?php echo $l; ?>"><?php echo Security::e((string)($tr['seo_description'] ?? '')); ?></textarea></div>
                        <div class="form-field"><label class="form-label"><?php echo $isEs ? 'Aviso No Clínico' : 'Non-Clinical Disclaimer'; ?></label><textarea class="form-input" name="disclaimer_<?php echo $l; ?>"><?php echo Security::e((string)($tr['disclaimer_text'] ?? '')); ?></textarea></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="submit" class="btn btn-primary"><?php echo $isEs ? 'Guardar SEO' : 'Save SEO'; ?></button>
        </form>
    </div>

<?php elseif ($tab === 'stats' && $commercial !== null): ?>
    <div class="kpi-grid">
        <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Inicios Gratuitos' : 'Free Starts'; ?></div><div class="kpi-val"><?php echo (int)$commercial['short_started']; ?></div></div>
        <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Completados Gratuitos' : 'Free Completions'; ?></div><div class="kpi-val"><?php echo (int)$commercial['short_completed']; ?></div></div>
        <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Inicios Completos' : 'Full Starts'; ?></div><div class="kpi-val"><?php echo (int)$commercial['full_started']; ?></div></div>
        <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Conversión Gratis → Completo' : 'Free → Full Conversion'; ?></div><div class="kpi-val"><?php echo number_format((float)$commercial['short_to_full_rate'], 1); ?>%</div></div>
        <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Ventas Totales' : 'Total Sales'; ?></div><div class="kpi-val"><?php echo (int)$commercial['total_sales']; ?></div></div>
        <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Ventas con Promo' : 'Promo Sales'; ?></div><div class="kpi-val"><?php echo (int)$commercial['promo_sales']; ?></div></div>
    </div>

    <div class="card">
        <h2><?php echo $isEs ? 'Ingresos Separados por Moneda (Sin Conversiones Automáticas)' : 'Revenue by Currency (No Automatic Conversions)'; ?></h2>
        <?php if (empty($commercial['by_currency'])): ?>
            <p class="text-muted"><?php echo $isEs ? 'Sin transacciones en este período.' : 'No transactions in this period.'; ?></p>
        <?php else: ?>
            <table class="data-table">
                <thead><tr><th><?php echo $isEs ? 'Moneda' : 'Currency'; ?></th><th><?php echo $isEs ? 'Ventas' : 'Sales'; ?></th><th><?php echo $isEs ? 'Ingresos Brutos' : 'Gross Revenue'; ?></th><th><?php echo $isEs ? 'Reembolsos' : 'Refunds'; ?></th><th><?php echo $isEs ? 'Ingresos Netos' : 'Net Revenue'; ?></th><th><?php echo $isEs ? 'Ingresos / 100 Inicios' : 'Revenue / 100 Starts'; ?></th></tr></thead>
                <tbody>
                    <?php foreach ($commercial['by_currency'] as $c): ?>
                        <tr>
                            <td><strong><?php echo Security::e((string)$c['currency']); ?></strong></td>
                            <td><?php echo (int)$c['sales_count']; ?></td>
                            <td><?php echo number_format((float)$c['gross_revenue'], 2); ?></td>
                            <td><?php echo number_format((float)$c['refunded_total'], 2); ?></td>
                            <td><strong><?php echo number_format((float)$c['net_revenue'], 2); ?></strong></td>
                            <td><?php echo number_format((float)$c['rev_per_100'], 2); ?> <?php echo Security::e((string)$c['currency']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php endif; ?>

