<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\CatalogSeeder;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Illustrations;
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

// Dynamic counts per category from backend $tests
$categoryCounts = [];
foreach ($tests as $t) {
    $c = (string)($t['category'] ?? 'personality');
    $categoryCounts[$c] = ($categoryCounts[$c] ?? 0) + 1;
}

$filteredTests = $tests;
if ($selectedCategory !== '') {
    $filteredTests = array_values(array_filter(
        $tests,
        static fn(array $t): bool => ($t['category'] ?? 'personality') === $selectedCategory
    ));
}

$firstTestSlug = !empty($tests[0]['slug']) ? (string)$tests[0]['slug'] : '';
$primaryStartUrl = $firstTestSlug !== ''
    ? $app->url('/tests/' . $firstTestSlug . '/start', $lang)
    : $app->url('/tests', $lang);

$viewMoreUrl = $selectedCategory !== ''
    ? $app->url('/tests?category=' . urlencode($selectedCategory), $lang)
    : $app->url('/tests', $lang);

// Randomize featured assessments on every page reload while preserving category counts
$homeTests = $tests;
if (count($homeTests) > 1) {
    shuffle($homeTests);
}

$maxHomeCards = 5; // 1 large spotlight (2 cols) + 1 card in Row 1, 3 cards in Row 2 = balanced 3-col bento
?>

<!-- 1. TWO-COLUMN EDITORIAL HERO -->
<section class="sd-hero">
    <div class="container sd-hero-grid">
        <div class="sd-hero-copy">
            <span class="sd-eyebrow-pill">
                <?php echo Icons::svg('sparkles', 14); ?>
                <span><?php echo Security::e($i18n->t('home_badge')); ?></span>
            </span>

            <h1 class="sd-hero-title"><?php echo Security::e($i18n->t('home_h1')); ?></h1>

            <p class="sd-hero-desc"><?php echo Security::e($i18n->t('home_subtitle')); ?></p>

            <div class="sd-hero-actions">
                <a class="btn btn-primary sd-btn-hero" href="<?php echo Security::e($primaryStartUrl); ?>">
                    <span><?php echo Security::e($i18n->t('home_cta_start')); ?></span>
                    <?php echo Icons::svg('arrow-right', 16); ?>
                </a>
                <a class="btn btn-outline sd-btn-hero" href="#catalog">
                    <span><?php echo Security::e($i18n->t('home_cta_explore')); ?></span>
                </a>
            </div>
        </div>

        <div class="sd-hero-visual" aria-hidden="true">
            <div class="sd-hero-stage">
                <?php echo Illustrations::hero(); ?>

                <div class="sd-float-tag sd-float-tag-1">
                    <span class="sd-tag-dot sd-dot-indigo"></span>
                    <span><?php echo Security::e($i18n->t('home_hero_tag_1')); ?></span>
                </div>
                <div class="sd-float-tag sd-float-tag-2">
                    <span class="sd-tag-dot sd-dot-violet"></span>
                    <span><?php echo Security::e($i18n->t('home_hero_tag_2')); ?></span>
                </div>
                <div class="sd-float-tag sd-float-tag-3">
                    <span class="sd-tag-dot sd-dot-cyan"></span>
                    <span><?php echo Security::e($i18n->t('home_hero_tag_3')); ?></span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. VISUAL CATEGORY NAVIGATION -->
<section class="section sd-section-cats">
    <div class="container">
        <div class="sd-section-head reveal-item">
            <span class="sd-kicker"><?php echo Security::e($i18n->t('home_cats_eyebrow')); ?></span>
            <h2><?php echo Security::e($i18n->t('home_cats_title')); ?></h2>
            <p class="text-secondary"><?php echo Security::e($i18n->t('home_cats_sub')); ?></p>
        </div>

        <div class="sd-cat-grid">
            <?php $catIdx = 0; ?>
            <?php foreach (CatalogSeeder::CATEGORIES as $catKey => $catMeta): ?>
                <?php
                $catIdx++;
                $cnt = (int)($categoryCounts[$catKey] ?? 0);
                $catHref = $app->url('/tests?category=' . urlencode($catKey), $lang);
                ?>
                <a class="sd-cat-card reveal-item"
                   href="<?php echo Security::e($catHref); ?>"
                   data-cat-tone="<?php echo Security::e($catKey); ?>"
                   style="--reveal-delay: <?php echo ($catIdx - 1) * 55; ?>ms;">
                    <div class="sd-cat-art">
                        <?php echo Illustrations::category($catKey); ?>
                    </div>
                    <div class="sd-cat-body">
                        <div class="sd-cat-meta">
                            <span class="sd-cat-icon-chip"><?php echo Icons::svg($catMeta['icon'], 15); ?></span>
                            <?php if ($cnt > 0): ?>
                                <span class="sd-cat-count"><?php echo Security::e($i18n->t('home_cat_count', ['count' => $cnt])); ?></span>
                            <?php endif; ?>
                        </div>
                        <h3><?php echo Security::e($catMeta[$isEs ? 'es' : 'en']); ?></h3>
                        <p class="body-sm text-secondary"><?php echo Security::e($i18n->t('home_cat_desc_' . $catKey)); ?></p>
                        <span class="sd-cat-link">
                            <span><?php echo $isEs ? 'Explorar' : 'Explore'; ?></span>
                            <?php echo Icons::svg('arrow-right', 14); ?>
                        </span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 3. FEATURED ASSESSMENTS (DYNAMIC EDITORIAL BENTO) -->
<section class="section sd-section-catalog" id="catalog" data-home-catalog data-home-max="<?php echo $maxHomeCards; ?>" data-tests-base-url="<?php echo Security::e($app->url('/tests', $lang)); ?>">
    <div class="container">
        <div class="sd-catalog-header reveal-item">
            <div>
                <span class="sd-kicker"><?php echo Security::e($i18n->t('home_featured_eyebrow')); ?></span>
                <h2><?php echo Security::e($i18n->t('home_featured_title')); ?></h2>
                <p class="text-secondary" style="margin:0;"><?php echo Security::e($i18n->t('home_featured_sub')); ?></p>
            </div>
            <a class="btn btn-outline btn-sm" href="<?php echo Security::e($viewMoreUrl); ?>" data-home-more-top>
                <span><?php echo Security::e($i18n->t('home_explore_all')); ?></span>
                <?php echo Icons::svg('arrow-right', 15); ?>
            </a>
        </div>

        <nav class="tabs-bar sd-filter-bar" aria-label="<?php echo $isEs ? 'Filtrar evaluaciones por categoría' : 'Filter assessments by category'; ?>">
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

        <?php if (!empty($homeTests)): ?>
            <div class="sd-bento-tests" data-home-grid>
                <?php $shown = 0; ?>
                <?php foreach ($homeTests as $t): ?>
                    <?php
                    $catCode  = (string)($t['category'] ?? 'personality');
                    $icon     = (string)($t['icon_name'] ?? 'sparkles');
                    $doneInfo = ($completedMap ?? [])[(int)$t['id']] ?? null;
                    $estMin   = !empty($t['est_minutes']) ? (int)$t['est_minutes'] : 0;
                    $matches  = ($selectedCategory === '' || $catCode === $selectedCategory);
                    $isVisible = $matches && $shown < $maxHomeCards;
                    $isSpotlight = $isVisible && $shown === 0;
                    if ($isVisible) {
                        $shown++;
                    }
                    ?>
                    <article class="sd-test-card <?php echo $isSpotlight ? 'is-spotlight' : ''; ?>"
                             data-home-card
                             data-category="<?php echo Security::e($catCode); ?>"
                             data-cat-tone="<?php echo Security::e($catCode); ?>"
                             style="display:<?php echo $isVisible ? 'flex' : 'none'; ?>;">
                        <div class="sd-test-visual">
                            <?php echo Illustrations::category($catCode, 'sd-test-art'); ?>
                            <div class="sd-test-visual-tags">
                                <?php if ($isSpotlight): ?>
                                    <span class="sd-pill-glass sd-pill-spotlight">
                                        <?php echo Icons::svg('sparkles', 12); ?>
                                        <span><?php echo Security::e($i18n->t('home_spotlight_tag')); ?></span>
                                    </span>
                                <?php endif; ?>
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

            <div class="text-center" style="margin-top: var(--space-8);" data-home-more-wrap>
                <a class="btn btn-outline" href="<?php echo Security::e($viewMoreUrl); ?>" data-home-more>
                    <span><?php echo Security::e($i18n->t('home_explore_all')); ?> (<?php echo count($tests); ?>)</span>
                    <?php echo Icons::svg('arrow-right', 16); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 4. RESULTS PREVIEW SECTION (SAMPLE DEMO REPORT + FREE VS FULL) -->
<section class="section sd-section-preview" data-preview-animate>
    <div class="container">
        <div class="sd-section-head reveal-item">
            <span class="sd-kicker"><?php echo Security::e($i18n->t('home_preview_eyebrow')); ?></span>
            <h2><?php echo Security::e($i18n->t('home_preview_title')); ?></h2>
            <p class="text-secondary"><?php echo Security::e($i18n->t('home_preview_sub')); ?></p>
        </div>

        <div class="sd-preview-layout">
            <!-- Left: Realistic Sample Report Mockup -->
            <div class="sd-mockup-shell reveal-item">
                <div class="sd-mockup-topbar">
                    <div class="sd-mockup-dots" aria-hidden="true">
                        <span></span><span></span><span></span>
                    </div>
                    <span class="badge badge-info" style="margin:0;">
                        <?php echo Icons::svg('eye', 12); ?>
                        <span><?php echo Security::e($i18n->t('home_preview_demo_badge')); ?></span>
                    </span>
                </div>

                <div class="sd-mockup-hero">
                    <div class="sd-mockup-donut" aria-hidden="true">
                        <svg viewBox="0 0 120 120">
                            <circle class="sd-donut-track" cx="60" cy="60" r="46"/>
                            <circle class="sd-donut-seg sd-seg-1" cx="60" cy="60" r="46" stroke-dasharray="116 289" stroke-dashoffset="0"/>
                            <circle class="sd-donut-seg sd-seg-2" cx="60" cy="60" r="46" stroke-dasharray="78 289" stroke-dashoffset="-118"/>
                            <circle class="sd-donut-seg sd-seg-3" cx="60" cy="60" r="46" stroke-dasharray="55 289" stroke-dashoffset="-198"/>
                            <circle class="sd-donut-seg sd-seg-4" cx="60" cy="60" r="46" stroke-dasharray="36 289" stroke-dashoffset="-255"/>
                        </svg>
                        <div class="sd-donut-center">
                            <strong>40%</strong>
                            <span>Top</span>
                        </div>
                    </div>

                    <div class="sd-mockup-profile">
                        <span class="caption text-muted"><?php echo Security::e($i18n->t('home_preview_profile_label')); ?></span>
                        <h3><?php echo Security::e($i18n->t('home_preview_profile_name')); ?></h3>
                        <p class="body-sm text-secondary" style="margin:0;"><?php echo Security::e($i18n->t('home_preview_profile_summary')); ?></p>
                    </div>
                </div>

                <!-- Animated Dimension Bars -->
                <div class="sd-mockup-bars">
                    <div class="sd-dim-row">
                        <div class="sd-dim-label"><span><?php echo Security::e($i18n->t('home_preview_dim_1')); ?></span><strong>40%</strong></div>
                        <div class="sd-dim-track"><div class="sd-dim-fill sd-fill-indigo" style="--target-w: 40%;"></div></div>
                    </div>
                    <div class="sd-dim-row">
                        <div class="sd-dim-label"><span><?php echo Security::e($i18n->t('home_preview_dim_2')); ?></span><strong>27%</strong></div>
                        <div class="sd-dim-track"><div class="sd-dim-fill sd-fill-violet" style="--target-w: 27%;"></div></div>
                    </div>
                    <div class="sd-dim-row">
                        <div class="sd-dim-label"><span><?php echo Security::e($i18n->t('home_preview_dim_3')); ?></span><strong>19%</strong></div>
                        <div class="sd-dim-track"><div class="sd-dim-fill sd-fill-cyan" style="--target-w: 19%;"></div></div>
                    </div>
                    <div class="sd-dim-row">
                        <div class="sd-dim-label"><span><?php echo Security::e($i18n->t('home_preview_dim_4')); ?></span><strong>14%</strong></div>
                        <div class="sd-dim-track"><div class="sd-dim-fill sd-fill-emerald" style="--target-w: 14%;"></div></div>
                    </div>
                </div>

                <!-- Strengths / Growth / Recommendation preview cards -->
                <div class="sd-mockup-insights">
                    <div class="sd-mini-insight">
                        <div class="sd-mini-insight-head">
                            <?php echo Icons::svg('check-circle', 15); ?>
                            <strong><?php echo Security::e($i18n->t('home_preview_strength_title')); ?></strong>
                        </div>
                        <p class="caption text-secondary" style="margin:0;"><?php echo Security::e($i18n->t('home_preview_strength_text')); ?></p>
                    </div>
                    <div class="sd-mini-insight">
                        <div class="sd-mini-insight-head">
                            <?php echo Icons::svg('trending-up', 15); ?>
                            <strong><?php echo Security::e($i18n->t('home_preview_growth_title')); ?></strong>
                        </div>
                        <p class="caption text-secondary" style="margin:0;"><?php echo Security::e($i18n->t('home_preview_growth_text')); ?></p>
                    </div>
                    <div class="sd-mini-insight sd-mini-insight-wide">
                        <div class="sd-mini-insight-head">
                            <?php echo Icons::svg('sparkles', 15); ?>
                            <strong><?php echo Security::e($i18n->t('home_preview_rec_title')); ?></strong>
                        </div>
                        <p class="caption text-secondary" style="margin:0;"><?php echo Security::e($i18n->t('home_preview_rec_text')); ?></p>
                    </div>
                </div>
            </div>

            <!-- Right: Clear Free vs Full Comparison -->
            <div class="sd-tier-stack reveal-item" style="--reveal-delay: 90ms;">
                <div class="sd-tier-box sd-tier-free">
                    <div class="sd-tier-head">
                        <h4><?php echo Security::e($i18n->t('home_preview_free_title')); ?></h4>
                        <span class="badge badge-success" style="margin:0;"><?php echo Security::e($i18n->t('home_preview_free_badge')); ?></span>
                    </div>
                    <ul class="sd-check-list">
                        <li><?php echo Icons::svg('check', 15); ?><span><?php echo Security::e($i18n->t('home_preview_free_1')); ?></span></li>
                        <li><?php echo Icons::svg('check', 15); ?><span><?php echo Security::e($i18n->t('home_preview_free_2')); ?></span></li>
                        <li><?php echo Icons::svg('check', 15); ?><span><?php echo Security::e($i18n->t('home_preview_free_3')); ?></span></li>
                    </ul>
                </div>

                <div class="sd-tier-box sd-tier-full">
                    <div class="sd-tier-head">
                        <h4><?php echo Security::e($i18n->t('home_preview_full_title')); ?></h4>
                        <span class="badge" style="margin:0;"><?php echo Security::e($i18n->t('home_preview_full_badge')); ?></span>
                    </div>
                    <ul class="sd-check-list">
                        <li><?php echo Icons::svg('check-circle', 15); ?><span><?php echo Security::e($i18n->t('home_preview_full_1')); ?></span></li>
                        <li><?php echo Icons::svg('check-circle', 15); ?><span><?php echo Security::e($i18n->t('home_preview_full_2')); ?></span></li>
                        <li><?php echo Icons::svg('check-circle', 15); ?><span><?php echo Security::e($i18n->t('home_preview_full_3')); ?></span></li>
                        <li><?php echo Icons::svg('check-circle', 15); ?><span><?php echo Security::e($i18n->t('home_preview_full_4')); ?></span></li>
                        <li><?php echo Icons::svg('check-circle', 15); ?><span><?php echo Security::e($i18n->t('home_preview_full_5')); ?></span></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 5. HOW IT WORKS (CONNECTED 3-STEP EDITORIAL JOURNEY) -->
<section class="section sd-section-how">
    <div class="container">
        <div class="sd-section-head reveal-item">
            <span class="sd-kicker"><?php echo Security::e($i18n->t('home_how_eyebrow')); ?></span>
            <h2><?php echo Security::e($i18n->t('home_how_title')); ?></h2>
            <p class="text-secondary"><?php echo Security::e($i18n->t('home_how_sub')); ?></p>
        </div>

        <div class="sd-steps-track">
            <div class="sd-steps-connector" aria-hidden="true"></div>

            <?php for ($s = 1; $s <= 3; $s++): ?>
                <div class="sd-step-item sd-step-<?php echo $s; ?> reveal-item" style="--reveal-delay: <?php echo ($s - 1) * 90; ?>ms;">
                    <div class="sd-step-num-badge">0<?php echo $s; ?></div>
                    <div class="sd-step-art">
                        <?php echo Illustrations::step($s); ?>
                    </div>
                    <h3><?php echo Security::e($i18n->t('home_step_' . $s . '_title')); ?></h3>
                    <p class="body-sm text-secondary" style="margin:0;"><?php echo Security::e($i18n->t('home_step_' . $s . '_desc')); ?></p>
                </div>
            <?php endfor; ?>
        </div>
    </div>
</section>

<!-- 6. BENEFITS & TRUST (TRANSPARENCY & PRIVACY BENTO) -->
<section class="section sd-section-trust">
    <div class="container">
        <div class="sd-section-head reveal-item">
            <span class="sd-kicker"><?php echo Security::e($i18n->t('home_trust_eyebrow')); ?></span>
            <h2><?php echo Security::e($i18n->t('home_trust_title')); ?></h2>
            <p class="text-secondary"><?php echo Security::e($i18n->t('home_trust_sub')); ?></p>
        </div>

        <div class="sd-trust-bento">
            <div class="sd-trust-feature reveal-item">
                <div class="sd-trust-art">
                    <?php echo Illustrations::trustShield(); ?>
                </div>
                <div>
                    <span class="badge badge-info" style="margin-bottom: var(--space-3);">
                        <?php echo Icons::svg('shield', 13); ?>
                        <span><?php echo $isEs ? 'Privacidad primero' : 'Privacy first'; ?></span>
                    </span>
                    <h3><?php echo Security::e($i18n->t('home_trust_4_title')); ?></h3>
                    <p class="body-sm text-secondary" style="margin:0;"><?php echo Security::e($i18n->t('home_trust_4_desc')); ?></p>
                </div>
            </div>

            <div class="sd-trust-card reveal-item" style="--reveal-delay: 60ms;">
                <span class="sd-trust-icon sd-icon-indigo"><?php echo Icons::svg('sparkles', 18); ?></span>
                <h4><?php echo Security::e($i18n->t('home_trust_1_title')); ?></h4>
                <p class="body-sm text-secondary" style="margin:0;"><?php echo Security::e($i18n->t('home_trust_1_desc')); ?></p>
            </div>

            <div class="sd-trust-card reveal-item" style="--reveal-delay: 110ms;">
                <span class="sd-trust-icon sd-icon-violet"><?php echo Icons::svg('credit-card', 18); ?></span>
                <h4><?php echo Security::e($i18n->t('home_trust_2_title')); ?></h4>
                <p class="body-sm text-secondary" style="margin:0;"><?php echo Security::e($i18n->t('home_trust_2_desc')); ?></p>
            </div>

            <div class="sd-trust-card reveal-item" style="--reveal-delay: 160ms;">
                <span class="sd-trust-icon sd-icon-cyan"><?php echo Icons::svg('bookmark', 18); ?></span>
                <h4><?php echo Security::e($i18n->t('home_trust_3_title')); ?></h4>
                <p class="body-sm text-secondary" style="margin:0;"><?php echo Security::e($i18n->t('home_trust_3_desc')); ?></p>
            </div>

            <div class="sd-trust-card reveal-item" style="--reveal-delay: 200ms;">
                <span class="sd-trust-icon sd-icon-emerald"><?php echo Icons::svg('heart', 18); ?></span>
                <h4><?php echo Security::e($i18n->t('home_trust_5_title')); ?></h4>
                <p class="body-sm text-secondary" style="margin:0;"><?php echo Security::e($i18n->t('home_trust_5_desc')); ?></p>
            </div>
        </div>
    </div>
</section>

<!-- 7. FINAL EDITORIAL CTA -->
<section class="section sd-section-final">
    <div class="container">
        <div class="sd-final-banner reveal-item">
            <div class="sd-final-mesh" aria-hidden="true"></div>
            <div class="sd-final-content">
                <h2><?php echo Security::e($i18n->t('home_final_title')); ?></h2>
                <p><?php echo Security::e($i18n->t('home_final_desc')); ?></p>
                <a class="btn sd-btn-light" href="<?php echo Security::e($app->url('/tests', $lang)); ?>">
                    <span><?php echo Security::e($i18n->t('home_final_cta')); ?></span>
                    <?php echo Icons::svg('arrow-right', 16); ?>
                </a>
            </div>
        </div>
    </div>
</section>
