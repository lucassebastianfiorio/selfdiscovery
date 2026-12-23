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
$selectedCategory = isset($request) ? (string)$request->query('category', '') : '';

$filteredTests = $tests;
if ($selectedCategory !== '' && isset(CatalogSeeder::CATEGORIES[$selectedCategory])) {
    $filteredTests = array_values(array_filter(
        $tests,
        static fn(array $t): bool => ($t['category'] ?? 'personality') === $selectedCategory
    ));
}
?>
<section class="section">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?php echo Security::e($app->url('/', $lang)); ?>"><?php echo $isEs ? 'Inicio' : 'Home'; ?></a>
            <span class="sep">/</span>
            <span><?php echo $isEs ? 'Evaluaciones' : 'Assessments'; ?></span>
        </nav>

        <div class="text-center" style="max-width: 720px; margin: 0 auto var(--space-6);">
            <h1><?php echo $isEs ? 'Evaluaciones Disponibles' : 'Available Assessments'; ?></h1>
            <p class="body-lg text-secondary"><?php echo $isEs
                ? 'Comienza cualquier evaluación gratis, obtén tu perfil principal al instante y decide si deseas desbloquear el análisis completo permanente.'
                : 'Start any assessment for free, get your primary insight immediately, and unlock the permanent complete analysis whenever you want.'; ?></p>
        </div>

        <nav class="tabs-bar" style="justify-content: center;" aria-label="<?php echo $isEs ? 'Categorías' : 'Categories'; ?>">
            <a class="tab-link <?php echo $selectedCategory === '' ? 'active' : ''; ?>" href="<?php echo Security::e($app->url('/tests', $lang)); ?>">
                <?php echo $isEs ? 'Todas' : 'All'; ?>
            </a>
            <?php foreach (CatalogSeeder::CATEGORIES as $catKey => $catMeta): ?>
                <a class="tab-link <?php echo $selectedCategory === $catKey ? 'active' : ''; ?>" href="<?php echo Security::e($app->url('/tests?category=' . $catKey, $lang)); ?>">
                    <?php echo Icons::svg($catMeta['icon'], 14); ?>
                    <span><?php echo Security::e($catMeta[$isEs ? 'es' : 'en']); ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if (empty($filteredTests)): ?>
            <div class="card empty-state">
                <p style="margin: 0;"><?php echo $isEs ? 'No hay evaluaciones publicadas en esta categoría por el momento.' : 'No published assessments in this category yet.'; ?></p>
            </div>
        <?php else: ?>
            <div class="grid grid-2">
                <?php foreach ($filteredTests as $t): ?>
                    <?php
                    $catCode  = (string)($t['category'] ?? 'personality');
                    $icon     = (string)($t['icon_name'] ?? 'clipboard');
                    $doneInfo = ($completedMap ?? [])[(int)$t['id']] ?? null;
                    ?>
                    <article class="card card-interactive" style="display:flex; flex-direction:column; justify-content:space-between; gap: var(--space-4);">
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
                            <h2 style="font-size: 1.45rem;"><?php echo Security::e((string)$t['title']); ?></h2>
                            <p class="text-secondary" style="margin-bottom: 0;"><?php echo Security::e((string)$t['subtitle']); ?></p>
                        </div>
                        <div style="display:flex; gap: var(--space-2); flex-wrap:wrap; padding-top: var(--space-3); border-top: 1px solid var(--border);">
                            <?php if ($doneInfo !== null): ?>
                                <a class="btn btn-primary" href="<?php echo Security::e($app->url('/results/' . $doneInfo['result_token'], $lang)); ?>">
                                    <?php echo Icons::svg('check-circle', 16); ?>
                                    <span><?php echo $isEs ? 'Ver resultado' : 'View result'; ?></span>
                                </a>
                                <a class="btn btn-outline" href="<?php echo Security::e($app->url('/tests/' . $t['slug'] . '/start?new=1', $lang)); ?>">
                                    <?php echo $isEs ? 'Repetir' : 'Retake'; ?>
                                </a>
                            <?php else: ?>
                                <a class="btn btn-primary" href="<?php echo Security::e($app->url('/tests/' . $t['slug'] . '/start', $lang)); ?>">
                                    <span><?php echo Security::e((string)($t['cta_label'] ?: ($isEs ? 'Comenzar Test' : 'Start Test'))); ?></span>
                                    <?php echo Icons::svg('arrow-right', 16); ?>
                                </a>
                                <a class="btn btn-outline" href="<?php echo Security::e($app->url('/tests/' . $t['slug'], $lang)); ?>">
                                    <?php echo $isEs ? 'Más información' : 'Details'; ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
