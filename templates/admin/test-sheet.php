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
        <h1>Test: <code><?php echo Security::e((string)$test['slug']); ?></code></h1>
        <p class="body-sm text-secondary" style="margin:0;">
            Version: <span class="badge <?php echo $isDraft ? 'badge-warning' : 'badge-success'; ?>">v<?php echo $version ? (int)$version['version_number'] : 0; ?> &middot; <?php echo Security::e(strtoupper((string)($version['status'] ?? 'NONE'))); ?></span>
            &nbsp;Availability: <span class="badge badge-info"><?php echo Security::e(strtoupper((string)($test['availability_status'] ?? 'active'))); ?></span>
        </p>
    </div>
    <div style="display:flex; gap: var(--space-2); flex-wrap:wrap;">
        <?php if ($version && !$isDraft): ?>
            <form method="post" action="<?php echo Security::e($app->url('/admin/versions/' . $vid . '/clone')); ?>" class="inline-form">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <button type="submit" class="btn btn-outline btn-sm">Clone to New Draft</button>
            </form>
        <?php elseif ($version && $isDraft): ?>
            <form method="post" action="<?php echo Security::e($app->url('/admin/versions/' . $vid . '/publish')); ?>" class="inline-form">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <button type="submit" class="btn btn-primary btn-sm" <?php echo !empty($validationErrors) ? 'disabled' : ''; ?>>
                    <?php echo Icons::svg('check-circle', 15); ?>
                    <span>Publish Draft</span>
                </button>
            </form>
        <?php endif; ?>
        <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/tests/' . $test['slug'])); ?>" target="_blank" rel="noopener">
            <span>View Landing</span>
            <?php echo Icons::svg('external-link', 14); ?>
        </a>
    </div>
</div>

<!-- 8-Tab Navigation -->
<nav class="tabs-bar" aria-label="Test Configuration Tabs">
    <?php foreach ($tabs as $key => $label): ?>
        <a class="tab-link <?php echo $tab === $key ? 'active' : ''; ?>"
           href="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '?tab=' . $key . '&version_id=' . $vid)); ?>">
            <?php echo Security::e($label); ?>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($tab === 'general'): ?>
    <div class="card" style="max-width:680px;">
        <h2>1. Información General y Disponibilidad</h2>
        <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/general')); ?>">
            <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
            <div class="form-field">
                <label class="form-label">Estado de Disponibilidad</label>
                <select class="form-input" name="availability_status">
                    <?php foreach (['draft' => 'Borrador', 'active' => 'Activo', 'inactive' => 'Inactivo', 'scheduled' => 'Programado'] as $st => $lbl): ?>
                        <option value="<?php echo $st; ?>" <?php echo ($test['availability_status'] ?? 'active') === $st ? 'selected' : ''; ?>><?php echo $lbl; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="admin-grid-2">
                <div class="form-field"><label class="form-label">Disponible desde (UTC)</label><input class="form-input" type="datetime-local" name="available_from" value="<?php echo !empty($test['available_from']) ? Security::e(str_replace(' ', 'T', substr((string)$test['available_from'], 0, 16))) : ''; ?>"></div>
                <div class="form-field"><label class="form-label">Disponible hasta (UTC)</label><input class="form-input" type="datetime-local" name="available_until" value="<?php echo !empty($test['available_until']) ? Security::e(str_replace(' ', 'T', substr((string)$test['available_until'], 0, 16))) : ''; ?>"></div>
            </div>
            <div class="form-field"><label class="form-label">Orden en Catálogo</label><input class="form-input" type="number" name="sort_order" value="<?php echo (int)$test['sort_order']; ?>"></div>
            <div class="form-field"><label class="form-check"><input type="checkbox" name="is_featured" value="1" <?php echo (int)$test['is_featured'] === 1 ? 'checked' : ''; ?>> <span>Destacado en portada</span></label></div>
            <div class="form-field"><label class="form-check"><input type="checkbox" name="supports_partner" value="1" <?php echo (int)$test['supports_partner'] === 1 ? 'checked' : ''; ?>> <span>Habilitar invitaciones de pareja</span></label></div>
            <button type="submit" class="btn btn-primary">Guardar General</button>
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
        <h2>3. Preguntas por Modalidad <?php echo $isDraft ? '(Borrador editable)' : '(Versión publicada — Clona a borrador para editar)'; ?></h2>
        <?php foreach ($modalities as $m): ?>
            <h3><code><?php echo Security::e((string)$m['modality_code']); ?></code> — <?php echo count($questionsByModality[(int)$m['id']] ?? []); ?> preguntas</h3>
            <div style="overflow-x:auto; margin-bottom:20px;">
                <table class="data-table">
                    <thead><tr><th>#</th><th>Tipo</th><th>Texto ES</th><th>Opciones</th><th>Estado</th></tr></thead>
                    <tbody>
                        <?php foreach (($questionsByModality[(int)$m['id']] ?? []) as $q): ?>
                            <tr>
                                <td><?php echo (int)$q['external_id']; ?></td>
                                <td><code><?php echo Security::e((string)$q['question_type']); ?></code></td>
                                <td><?php echo Security::e(mb_substr((string)($q['text_es'] ?: '[Usa enunciado de modalidad]'), 0, 80)); ?></td>
                                <td><?php echo (int)$q['option_count']; ?></td>
                                <td>
                                    <?php if ($isDraft): ?>
                                        <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/questions/toggle')); ?>" class="inline-form">
                                            <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                                            <input type="hidden" name="version_id" value="<?php echo $vid; ?>">
                                            <input type="hidden" name="question_id" value="<?php echo (int)$q['id']; ?>">
                                            <button type="submit" class="btn btn-outline btn-sm"><?php echo (int)$q['is_enabled'] === 1 ? 'Activa (Desactivar)' : 'Inactiva (Activar)'; ?></button>
                                        </form>
                                    <?php else: ?>
                                        <?php echo (int)$q['is_enabled'] === 1 ? 'Activa' : 'Inactiva'; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
        <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/admin/versions/' . $vid)); ?>">Abrir Constructor de Preguntas y Dimensiones &rarr;</a>
    </div>

<?php elseif ($tab === 'scoring' || $tab === 'results'): ?>
    <div class="card">
        <h2><?php echo $tab === 'scoring' ? '4. Evaluación y Puntuación' : '5. Resultados y Dimensiones'; ?></h2>
        <p class="text-muted">Algoritmo de versión: <code><?php echo Security::e((string)($version['scoring_algorithm'] ?? '')); ?></code>. Las modificaciones metodológicas requieren una versión borrador para preservar la inmutabilidad histórica.</p>
        <table class="data-table">
            <thead><tr><th>Código</th><th>Nombre ES</th><th>Nombre EN</th><th>Resumen (SHORT)</th></tr></thead>
            <tbody>
                <?php foreach ($dimensions as $d): ?>
                    <tr>
                        <td><code><?php echo Security::e((string)$d['code']); ?></code></td>
                        <td><?php echo Security::e((string)$d['name_es']); ?></td>
                        <td><?php echo Security::e((string)$d['name_en']); ?></td>
                        <td><?php echo Security::e(mb_substr((string)$d['teaser_es'], 0, 90)); ?>…</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($tab === 'pricing'): ?>
    <div class="admin-grid-2">
        <?php foreach ($products as $p): ?>
            <?php $resUsd = PricingResolverService::resolve($p, 'USD'); ?>
            <div class="card">
                <h2>Producto: <code><?php echo Security::e((string)$p['slug']); ?></code></h2>
                <p class="text-muted">Precio activo actual: <strong>$<?php echo number_format((float)$resUsd['active_price'], 2); ?> USD</strong> <?php echo $resUsd['is_promo'] ? '(PROMO ACTIVA)' : '(Base)'; ?></p>
                <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/pricing/save')); ?>">
                    <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                    <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                    <div class="admin-grid-2">
                        <div class="form-field"><label class="form-label">Precio Base USD</label><input class="form-input" type="number" step="0.01" name="price_usd" value="<?php echo Security::e((string)$p['price_usd']); ?>" required></div>
                        <div class="form-field"><label class="form-label">Moneda Local (ISO)</label><input class="form-input" name="local_currency" value="<?php echo Security::e((string)$p['local_currency']); ?>"></div>
                    </div>
                    <div class="form-field"><label class="form-label">Precio Base Moneda Local</label><input class="form-input" type="number" step="0.01" name="price_local" value="<?php echo Security::e((string)($p['price_local'] ?? '')); ?>"></div>

                    <h3>Promoción Temporal (Vence automáticamente en UTC)</h3>
                    <div class="form-field"><label class="form-check"><input type="checkbox" name="promo_active" value="1" <?php echo (int)($p['promo_active'] ?? 0) === 1 ? 'checked' : ''; ?>> <span>Activar promoción</span></label></div>
                    <div class="admin-grid-2">
                        <div class="form-field"><label class="form-label">Precio Promo USD</label><input class="form-input" type="number" step="0.01" name="promo_price_usd" value="<?php echo Security::e((string)($p['promo_price_usd'] ?? '')); ?>"></div>
                        <div class="form-field"><label class="form-label">Precio Promo Local</label><input class="form-input" type="number" step="0.01" name="promo_price_local" value="<?php echo Security::e((string)($p['promo_price_local'] ?? '')); ?>"></div>
                    </div>
                    <div class="admin-grid-2">
                        <div class="form-field"><label class="form-label">Inicio Promo (UTC)</label><input class="form-input" type="datetime-local" name="promo_starts_at" value="<?php echo !empty($p['promo_starts_at']) ? Security::e(str_replace(' ', 'T', substr((string)$p['promo_starts_at'], 0, 16))) : ''; ?>"></div>
                        <div class="form-field"><label class="form-label">Fin Promo (UTC)</label><input class="form-input" type="datetime-local" name="promo_ends_at" value="<?php echo !empty($p['promo_ends_at']) ? Security::e(str_replace(' ', 'T', substr((string)$p['promo_ends_at'], 0, 16))) : ''; ?>"></div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Guardar Precios y Promoción</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card" style="margin-top:20px;">
        <h2>Historial de Precios y Promociones</h2>
        <?php if (empty($priceHistory)): ?>
            <p class="text-muted">Sin cambios registrados aún.</p>
        <?php else: ?>
            <table class="data-table">
                <thead><tr><th>Producto</th><th>Tipo</th><th>USD (Ant → Nuevo)</th><th>Local (Ant → Nuevo)</th><th>Admin</th><th>Fecha UTC</th></tr></thead>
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
        <h2>7. SEO y Presentación (EN / ES)</h2>
        <form method="post" action="<?php echo Security::e($app->url('/admin/tests/' . $test['id'] . '/seo/save')); ?>">
            <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
            <input type="hidden" name="version_id" value="<?php echo $vid; ?>">
            <div class="admin-grid-2">
                <?php foreach (['es' => 'Español (ES)', 'en' => 'English (EN)'] as $l => $lbl): ?>
                    <?php $tr = $translations[$l] ?? []; ?>
                    <div>
                        <h3><?php echo $lbl; ?></h3>
                        <div class="form-field"><label class="form-label">Título</label><input class="form-input" name="title_<?php echo $l; ?>" value="<?php echo Security::e((string)($tr['title'] ?? '')); ?>"></div>
                        <div class="form-field"><label class="form-label">Subtítulo</label><input class="form-input" name="subtitle_<?php echo $l; ?>" value="<?php echo Security::e((string)($tr['subtitle'] ?? '')); ?>"></div>
                        <div class="form-field"><label class="form-label">H1</label><input class="form-input" name="h1_<?php echo $l; ?>" value="<?php echo Security::e((string)($tr['h1'] ?? '')); ?>"></div>
                        <div class="form-field"><label class="form-label">SEO Title</label><input class="form-input" name="seo_title_<?php echo $l; ?>" value="<?php echo Security::e((string)($tr['seo_title'] ?? '')); ?>"></div>
                        <div class="form-field"><label class="form-label">Meta Description</label><textarea class="form-input" name="seo_desc_<?php echo $l; ?>"><?php echo Security::e((string)($tr['seo_description'] ?? '')); ?></textarea></div>
                        <div class="form-field"><label class="form-label">Aviso No Clínico</label><textarea class="form-input" name="disclaimer_<?php echo $l; ?>"><?php echo Security::e((string)($tr['disclaimer_text'] ?? '')); ?></textarea></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="submit" class="btn btn-primary">Guardar SEO</button>
        </form>
    </div>

<?php elseif ($tab === 'stats' && $commercial !== null): ?>
    <div class="kpi-grid">
        <div class="kpi-card"><div class="kpi-label">SHORT Inicios</div><div class="kpi-val"><?php echo (int)$commercial['short_started']; ?></div></div>
        <div class="kpi-card"><div class="kpi-label">SHORT Completados</div><div class="kpi-val"><?php echo (int)$commercial['short_completed']; ?></div></div>
        <div class="kpi-card"><div class="kpi-label">FULL Inicios</div><div class="kpi-val"><?php echo (int)$commercial['full_started']; ?></div></div>
        <div class="kpi-card"><div class="kpi-label">Conversión SHORT → FULL</div><div class="kpi-val"><?php echo number_format((float)$commercial['short_to_full_rate'], 1); ?>%</div></div>
        <div class="kpi-card"><div class="kpi-label">Ventas Totales</div><div class="kpi-val"><?php echo (int)$commercial['total_sales']; ?></div></div>
        <div class="kpi-card"><div class="kpi-label">Ventas con Promo</div><div class="kpi-val"><?php echo (int)$commercial['promo_sales']; ?></div></div>
    </div>

    <div class="card">
        <h2>Ingresos Separados por Moneda (Sin Conversiones Automáticas)</h2>
        <?php if (empty($commercial['by_currency'])): ?>
            <p class="text-muted">Sin transacciones en este período.</p>
        <?php else: ?>
            <table class="data-table">
                <thead><tr><th>Moneda</th><th>Ventas</th><th>Ingresos Brutos</th><th>Reembolsos</th><th>Ingresos Netos</th><th>Ingresos / 100 Inicios</th></tr></thead>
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

