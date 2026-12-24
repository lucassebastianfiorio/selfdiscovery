<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\CatalogSeeder;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Illustrations;
use App\Core\Security;

$app  = App::getInstance();
$i18n = I18n::getInstance();
$lang = $i18n->lang();
$isEs = $lang === 'es';
$selectedCategory = isset($request) ? (string)$request->query('category', '') : '';

if ($selectedCategory !== '' && !isset(CatalogSeeder::CATEGORIES[$selectedCategory])) {
    $selectedCategory = '';
}

$filteredTests = $tests;
if ($selectedCategory !== '') {
    $filteredTests = array_values(array_filter(
        $tests,
        static fn(array $t): bool => ($t['category'] ?? 'personality') === $selectedCategory
    ));
}
$activeCatLabel = $selectedCategory !== '' ? CatalogSeeder::categoryLabel($selectedCategory, $lang) : '';
?>
<section class="sd-page-hero">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?php echo Security::e($app->url('/', $lang)); ?>"><?php echo $isEs ? 'Inicio' : 'Home'; ?></a>
            <span class="sep">/</span>
            <span><?php echo $isEs ? 'Evaluaciones' : 'Assessments'; ?></span>
            <?php if ($activeCatLabel !== ''): ?>
                <span class="sep">/</span>
                <span><?php echo Security::e($activeCatLabel); ?></span>
            <?php endif; ?>
        </nav>

        <div class="sd-page-hero-inner">
            <div>
                <span class="sd-kicker">
                    <?php echo Icons::svg('sparkles', 13); ?>
                    <span><?php echo $isEs ? 'Catálogo completo' : 'Full catalog'; ?> &middot; <?php echo count($filteredTests); ?></span>
                </span>
                <h1 class="sd-page-title">
                    <?php echo $activeCatLabel !== '' ? Security::e($activeCatLabel) : ($isEs ? 'Explora todas las evaluaciones' : 'Explore all assessments'); ?>
                </h1>
                <p class="body-lg text-secondary" style="margin:0; max-width: 640px;"><?php echo $isEs
                    ? 'Comienza cualquier evaluación gratis, obtén tu perfil principal al instante y decide si deseas desbloquear el análisis completo permanente.'
                    : 'Start any assessment for free, get your primary insight immediately, and unlock the permanent complete analysis whenever you want.'; ?></p>
            </div>
            <?php if ($selectedCategory !== ''): ?>
                <div class="sd-page-hero-art" data-cat-tone="<?php echo Security::e($selectedCategory); ?>">
                    <?php echo Illustrations::category($selectedCategory); ?>
                </div>
            <?php endif; ?>
        </div>

        <nav class="tabs-bar sd-filter-bar" style="margin-top: var(--space-6); margin-bottom: 0;" aria-label="<?php echo $isEs ? 'Categorías' : 'Categories'; ?>">
            <a class="tab-link <?php echo $selectedCategory === '' ? 'active' : ''; ?>" href="<?php echo Security::e($app->url('/tests', $lang)); ?>">
                <?php echo $isEs ? 'Todas' : 'All'; ?>
            </a>
            <?php foreach (CatalogSeeder::CATEGORIES as $catKey => $catMeta): ?>
                <a class="tab-link <?php echo $selectedCategory === $catKey ? 'active' : ''; ?>" href="<?php echo Security::e($app->url('/tests?category=' . urlencode($catKey), $lang)); ?>">
                    <?php echo Icons::svg($catMeta['icon'], 14); ?>
                    <span><?php echo Security::e($catMeta[$isEs ? 'es' : 'en']); ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
</section>

<section class="section" style="padding-top: var(--space-6);">
    <div class="container">
        <?php if (empty($filteredTests)): ?>
            <div class="card empty-state">
                <p style="margin: 0;"><?php echo $isEs ? 'No hay evaluaciones publicadas en esta categoría por el momento.' : 'No published assessments in this category yet.'; ?></p>
            </div>
        <?php else: ?>
            <div class="sd-catalog-grid-3">
                <?php foreach ($filteredTests as $t): ?>
                    <?php
                    $catCode  = (string)($t['category'] ?? 'personality');
                    $icon     = (string)($t['icon_name'] ?? 'sparkles');
                    $doneInfo = ($completedMap ?? [])[(int)$t['id']] ?? null;
                    $estMin   = !empty($t['est_minutes']) ? (int)$t['est_minutes'] : 0;
                    ?>
                    <article class="sd-test-card reveal-item" data-cat-tone="<?php echo Security::e($catCode); ?>">
                        <div class="sd-test-visual">
                            <?php echo Illustrations::category($catCode, 'sd-test-art'); ?>
                            <div class="sd-test-visual-tags">
                                <?php if ($estMin > 0): ?>
                                    <span class="sd-pill-glass">
                                        <?php echo Icons::svg('clock', 12); ?>
                                        <span><?php echo Security::e($i18n->t('home_est_min', ['min' => $estMin])); ?></span>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="sd-test-content">
                            <div class="sd-test-badges">
                                <span class="badge" style="margin:0;">
                                    <?php echo Icons::svg($icon, 12); ?>
                                    <span><?php echo Security::e(CatalogSeeder::categoryLabel($catCode, $lang)); ?></span>
                                </span>
                                <span class="badge badge-success" style="margin:0;">
                                    <span><?php echo Security::e($i18n->t('home_free_result_tag')); ?></span>
                                </span>
                                <?php if ($doneInfo !== null): ?>
                                    <span class="badge badge-info" style="margin:0;">
                                        <?php echo Icons::svg('check-circle', 12); ?>
                                        <span><?php echo $isEs ? 'Realizado' : 'Completed'; ?></span>
                                    </span>
                                <?php endif; ?>
                                <?php if ((int)($t['requires_age_gate'] ?? 0) === 1): ?>
                                    <span class="badge badge-warning" style="margin:0;">+18</span>
                                <?php endif; ?>
                            </div>

                            <h3><?php echo Security::e((string)$t['title']); ?></h3>
                            <p class="body-sm text-secondary sd-test-desc"><?php echo Security::e((string)$t['subtitle']); ?></p>

                            <div class="sd-test-actions">
                                <?php if ($doneInfo !== null): ?>
                                    <a class="btn btn-primary btn-sm" href="<?php echo Security::e($app->url('/results/' . $doneInfo['result_token'], $lang)); ?>">
                                        <?php echo Icons::svg('check-circle', 14); ?>
                                        <span><?php echo $isEs ? 'Ver resultado' : 'View result'; ?></span>
                                    </a>
                                    <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/tests/' . $t['slug'] . '/start?new=1', $lang)); ?>">
                                        <?php echo $isEs ? 'Repetir' : 'Retake'; ?>
                                    </a>
                                <?php else: ?>
                                    <a class="btn btn-primary btn-sm" href="<?php echo Security::e($app->url('/tests/' . $t['slug'] . '/start', $lang)); ?>">
                                        <span><?php echo Security::e((string)($t['cta_label'] ?: ($isEs ? 'Comenzar' : 'Start Now'))); ?></span>
                                        <?php echo Icons::svg('arrow-right', 14); ?>
                                    </a>
                                    <a class="btn btn-ghost btn-sm" href="<?php echo Security::e($app->url('/tests/' . $t['slug'], $lang)); ?>">
                                        <?php echo $isEs ? 'Ver detalles' : 'Details'; ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
