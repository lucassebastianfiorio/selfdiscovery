<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\CatalogSeeder;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app  = App::getInstance();
$lang = I18n::getInstance()->lang();
$isEs = $lang === 'es';
$icons = ['sparkles', 'brain', 'heart', 'briefcase', 'activity', 'smile', 'compass', 'award', 'flame', 'users', 'shield', 'message-circle', 'bar-chart', 'clipboard'];
?>
<div class="admin-page-head">
    <div>
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?php echo Security::e($app->url('/admin', $lang)); ?>">Admin</a>
            <span class="sep">/</span>
            <a href="<?php echo Security::e($app->url('/admin/tests', $lang)); ?>"><?php echo $isEs ? 'Tests' : 'Tests'; ?></a>
            <span class="sep">/</span>
            <span><?php echo $isEs ? 'Nuevo Test' : 'New Test'; ?></span>
        </nav>
        <h1><?php echo $isEs ? 'Crear Nuevo Test (Borrador)' : 'Create New Test (Draft)'; ?></h1>
        <p class="body-sm text-secondary" style="margin:0;"><?php echo $isEs ? 'Se creará en estado borrador con modalidades SHORT y FULL listas para configurar.' : 'Created as a draft with SHORT and FULL modalities ready to configure.'; ?></p>
    </div>
    <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/admin/tests', $lang)); ?>">
        <?php echo Icons::svg('arrow-left', 14); ?>
        <span><?php echo $isEs ? 'Volver al listado' : 'Back to list'; ?></span>
    </a>
</div>

<div class="card" style="max-width: 820px;">
    <form method="post" action="<?php echo Security::e($app->url('/admin/tests/create', $lang)); ?>">
        <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">

        <div class="admin-grid-2">
            <div class="form-field">
                <label class="form-label" for="slug">Slug (URL) *</label>
                <input class="form-input" id="slug" name="slug" required placeholder="attachment-style">
            </div>
            <div class="form-field">
                <label class="form-label" for="category"><?php echo $isEs ? 'Categoría' : 'Category'; ?></label>
                <select class="form-input" id="category" name="category">
                    <?php foreach (CatalogSeeder::CATEGORIES as $ck => $cm): ?>
                        <option value="<?php echo Security::e($ck); ?>"><?php echo Security::e($cm[$isEs ? 'es' : 'en']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="admin-grid-2">
            <div class="form-field">
                <label class="form-label" for="title_es"><?php echo $isEs ? 'Nombre (ES) *' : 'Title (ES) *'; ?></label>
                <input class="form-input" id="title_es" name="title_es" required placeholder="Test de Estilo de Apego">
            </div>
            <div class="form-field">
                <label class="form-label" for="title_en"><?php echo $isEs ? 'Nombre (EN) *' : 'Title (EN) *'; ?></label>
                <input class="form-input" id="title_en" name="title_en" required placeholder="Attachment Style Assessment">
            </div>
        </div>

        <div class="admin-grid-2">
            <div class="form-field">
                <label class="form-label" for="subtitle_es"><?php echo $isEs ? 'Descripción breve (ES)' : 'Short description (ES)'; ?></label>
                <input class="form-input" id="subtitle_es" name="subtitle_es">
            </div>
            <div class="form-field">
                <label class="form-label" for="subtitle_en"><?php echo $isEs ? 'Descripción breve (EN)' : 'Short description (EN)'; ?></label>
                <input class="form-input" id="subtitle_en" name="subtitle_en">
            </div>
        </div>

        <div class="admin-grid-2">
            <div class="form-field">
                <label class="form-label" for="objective_es"><?php echo $isEs ? 'Objetivo del test (ES)' : 'Objective (ES)'; ?></label>
                <textarea class="form-input" id="objective_es" name="objective_es"></textarea>
            </div>
            <div class="form-field">
                <label class="form-label" for="objective_en"><?php echo $isEs ? 'Objetivo del test (EN)' : 'Objective (EN)'; ?></label>
                <textarea class="form-input" id="objective_en" name="objective_en"></textarea>
            </div>
        </div>

        <div class="admin-grid-2">
            <div class="form-field">
                <label class="form-label" for="instructions_es"><?php echo $isEs ? 'Instrucciones (ES)' : 'Instructions (ES)'; ?></label>
                <textarea class="form-input" id="instructions_es" name="instructions_es"></textarea>
            </div>
            <div class="form-field">
                <label class="form-label" for="instructions_en"><?php echo $isEs ? 'Instrucciones (EN)' : 'Instructions (EN)'; ?></label>
                <textarea class="form-input" id="instructions_en" name="instructions_en"></textarea>
            </div>
        </div>

        <div class="admin-grid-2">
            <div class="form-field">
                <label class="form-label" for="scoring_algorithm"><?php echo $isEs ? 'Algoritmo de Puntuación' : 'Scoring Algorithm'; ?></label>
                <select class="form-input" id="scoring_algorithm" name="scoring_algorithm">
                    <option value="dimension_percentage">dimension_percentage (<?php echo $isEs ? 'Porcentaje por dimensiones' : 'Dimensions %'; ?>)</option>
                    <option value="weighted_trait">weighted_trait (Likert / Traits)</option>
                    <option value="archetype_rule">archetype_rule (<?php echo $isEs ? 'Arquetipos por umbral' : 'Threshold Archetypes'; ?>)</option>
                </select>
            </div>
            <div class="form-field">
                <label class="form-label" for="icon_name"><?php echo $isEs ? 'Icono representativo' : 'Representative icon'; ?></label>
                <select class="form-input" id="icon_name" name="icon_name">
                    <?php foreach ($icons as $ic): ?>
                        <option value="<?php echo Security::e($ic); ?>"><?php echo Security::e($ic); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div style="display:flex; flex-direction:column; gap: var(--space-2); margin-bottom: var(--space-5);">
            <label class="form-check"><input type="checkbox" name="supports_partner" value="1"> <span><?php echo $isEs ? 'Habilitar invitaciones de compatibilidad de pareja' : 'Enable partner compatibility invitations'; ?></span></label>
            <label class="form-check"><input type="checkbox" name="clinical_warning" value="1"> <span><?php echo $isEs ? 'Mostrar advertencia destacada de evaluación no clínica' : 'Show prominent non-clinical disclaimer'; ?></span></label>
            <label class="form-check"><input type="checkbox" name="requires_age_gate" value="1"> <span><?php echo $isEs ? 'Requiere verificación de mayoría de edad (+18)' : 'Requires 18+ age verification gate'; ?></span></label>
        </div>

        <div style="display:flex; gap: var(--space-3);">
            <button type="submit" class="btn btn-primary">
                <?php echo Icons::svg('plus', 15); ?>
                <span><?php echo $isEs ? 'Crear Borrador' : 'Create Draft Test'; ?></span>
            </button>
            <a class="btn btn-outline" href="<?php echo Security::e($app->url('/admin/tests', $lang)); ?>"><?php echo $isEs ? 'Cancelar' : 'Cancel'; ?></a>
        </div>
    </form>
</div>

