<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\CatalogSeeder;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app   = App::getInstance();
$i18n  = I18n::getInstance();
$lang  = $i18n->lang();
$isEs  = $lang === 'es';
$tests = $tests ?? [];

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
$viewMoreUrl  = $selectedCategory !== ''
    ? $app->url('/tests?category=' . urlencode($selectedCategory), $lang)
    : $app->url('/tests', $lang);
?>
<section class="hero">
    <div class="container hero-inner">
        <span class="badge">
            <?php echo Icons::svg('sparkles', 13); ?>
            <span><?php echo Security::e($i18n->t('home_badge')); ?></span>
        </span>
        <h1 class="display-title"><?php echo Security::e($i18n->t('home_h1')); ?></h1>
        <p class="body-lg text-secondary"><?php echo Security::e($i18n->t('home_subtitle')); ?></p>

        <div class="btn-group">
            <a class="btn btn-primary" href="<?php echo Security::e($app->url('/tests', $lang)); ?>">
                <span><?php echo Security::e($i18n->t('nav_tests')); ?></span>
                <?php echo Icons::svg('arrow-right', 16); ?>
            </a>
            <?php if ($user === null): ?>
                <a class="btn btn-outline" href="<?php echo Security::e($app->url('/register', $lang)); ?>">
                    <?php echo Security::e($i18n->t('home_cta_primary')); ?>
                </a>
            <?php else: ?>
                <a class="btn btn-outline" href="<?php echo Security::e($app->url('/account', $lang)); ?>">
                    <?php echo Security::e($i18n->t('nav_account')); ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section" id="catalog" data-home-catalog data-tests-base-url="<?php echo Security::e($app->url('/tests', $lang)); ?>">
    <div class="container">
        <div class="text-center" style="max-width: 680px; margin: 0 auto var(--space-6);">
            <h2><?php echo Security::e($i18n->t('home_featured_title')); ?></h2>
            <p class="text-secondary"><?php echo Security::e($i18n->t('home_featured_sub')); ?></p>
        </div>

        <nav class="tabs-bar" style="justify-content: center;" aria-label="<?php echo $isEs ? 'Categorías' : 'Categories'; ?>">
            <a class="tab-link <?php echo $selectedCategory === '' ? 'active' : ''; ?>"
               href="<?php echo Security::e($app->url('/', $lang)); ?>"
               data-home-filter="">
                <?php echo $isEs ? 'Todas' : 'All'; ?>
            </a>
            <?php foreach (CatalogSeeder::CATEGORIES as $catKey => $catMeta): ?>
                <a class="tab-link <?php echo $selectedCategory === $catKey ? 'active' : ''; ?>"
                   href="<?php echo Security::e($app->url('/?category=' . urlencode($catKey), $lang)); ?>"
                   data-home-filter="<?php echo Security::e($catKey); ?>">
                    <?php echo Icons::svg($catMeta['icon'], 14); ?>
                    <span><?php echo Security::e($catMeta[$isEs ? 'es' : 'en']); ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="card empty-state" data-home-empty style="<?php echo !empty($filteredTests) ? 'display:none;' : ''; ?>">
            <p style="margin: 0;"><?php echo $isEs ? 'No hay evaluaciones publicadas en esta categoría por el momento.' : 'No published assessments in this category yet.'; ?></p>
        </div>

        <?php if (!empty($tests)): ?>
            <div class="grid grid-3" data-home-grid>
                <?php $shown = 0; ?>
                <?php foreach ($tests as $t): ?>
                    <?php
                    $catCode = (string)($t['category'] ?? 'personality');
                    $icon    = (string)($t['icon_name'] ?? 'sparkles');
                    $doneInfo = ($completedMap ?? [])[(int)$t['id']] ?? null;
                    $matches = ($selectedCategory === '' || $catCode === $selectedCategory);
                    $isVisible = $matches && $shown < 6;
                    if ($isVisible) {
                        $shown++;
                    }
                    ?>
                    <article class="card card-interactive"
                             data-home-card
                             data-category="<?php echo Security::e($catCode); ?>"
                             style="display:<?php echo $isVisible ? 'flex' : 'none'; ?>; flex-direction:column; justify-content:space-between; gap: var(--space-4);">
                        <div>
                            <div style="display:flex; align-items:center; gap: var(--space-2); flex-wrap:wrap; margin-bottom: var(--space-3);">
                                <span class="badge" style="margin-bottom:0;">
                                    <?php echo Icons::svg($icon, 13); ?>
                                    <span><?php echo Security::e(CatalogSeeder::categoryLabel($catCode, $lang)); ?></span>
                                </span>
                                <?php if ($doneInfo !== null): ?>
                                    <span class="badge badge-success" style="margin-bottom:0;">
                                        <?php echo Icons::svg('check-circle', 13); ?>
                                        <span><?php echo $isEs ? 'Realizado' : 'Completed'; ?></span>
                                    </span>
                                <?php endif; ?>
                                <?php if ((int)($t['requires_age_gate'] ?? 0) === 1): ?>
                                    <span class="badge badge-warning" style="margin-bottom:0;">+18</span>
                                <?php endif; ?>
                            </div>
                            <h3 style="font-size: 1.2rem;"><?php echo Security::e((string)$t['title']); ?></h3>
                            <p class="body-sm text-secondary" style="margin-bottom: 0;"><?php echo Security::e((string)$t['subtitle']); ?></p>
                        </div>
                        <div style="display:flex; gap: var(--space-2); flex-wrap:wrap; padding-top: var(--space-3); border-top: 1px solid var(--border);">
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
                                <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/tests/' . $t['slug'], $lang)); ?>">
                                    <?php echo $isEs ? 'Ver detalles' : 'Details'; ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="text-center" style="margin-top: var(--space-8);" data-home-more-wrap>
                <a class="btn btn-outline" href="<?php echo Security::e($viewMoreUrl); ?>" data-home-more>
                    <span><?php echo $isEs ? 'Ver más evaluaciones' : 'View more assessments'; ?></span>
                    <?php echo Icons::svg('arrow-right', 16); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section" style="padding-top: 0;">
    <div class="container">
        <h2 class="text-center" style="margin-bottom: var(--space-6);"><?php echo Security::e($i18n->t('home_pillars_title')); ?></h2>
        <div class="grid grid-3">
            <div class="card">
                <span class="badge" style="margin-bottom: var(--space-3);"><?php echo Icons::svg('sparkles', 14); ?> <span>01</span></span>
                <h4><?php echo Security::e($i18n->t('home_pillar_1_title')); ?></h4>
                <p class="body-sm text-secondary" style="margin-bottom: 0;"><?php echo Security::e($i18n->t('home_pillar_1_desc')); ?></p>
            </div>
            <div class="card">
                <span class="badge badge-info" style="margin-bottom: var(--space-3);"><?php echo Icons::svg('shield', 14); ?> <span>02</span></span>
                <h4><?php echo Security::e($i18n->t('home_pillar_2_title')); ?></h4>
                <p class="body-sm text-secondary" style="margin-bottom: 0;"><?php echo Security::e($i18n->t('home_pillar_2_desc')); ?></p>
            </div>
            <div class="card">
                <span class="badge badge-success" style="margin-bottom: var(--space-3);"><?php echo Icons::svg('bar-chart', 14); ?> <span>03</span></span>
                <h4><?php echo Security::e($i18n->t('home_pillar_3_title')); ?></h4>
                <p class="body-sm text-secondary" style="margin-bottom: 0;"><?php echo Security::e($i18n->t('home_pillar_3_desc')); ?></p>
            </div>
        </div>
    </div>
</section>
