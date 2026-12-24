<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\CatalogSeeder;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Illustrations;
use App\Core\Security;

$app  = App::getInstance();
$lang = I18n::getInstance()->lang();
$isEs = $lang === 'es';
$catCode = (string)($test['category'] ?? 'personality');
$catLabel = CatalogSeeder::categoryLabel($catCode, $lang);
?>
<section class="sd-landing-hero" data-cat-tone="<?php echo Security::e($catCode); ?>">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?php echo Security::e($app->url('/', $lang)); ?>"><?php echo $isEs ? 'Inicio' : 'Home'; ?></a>
            <span class="sep">/</span>
            <a href="<?php echo Security::e($app->url('/tests', $lang)); ?>"><?php echo $isEs ? 'Evaluaciones' : 'Assessments'; ?></a>
            <span class="sep">/</span>
            <a href="<?php echo Security::e($app->url('/tests?category=' . urlencode($catCode), $lang)); ?>"><?php echo Security::e($catLabel); ?></a>
            <span class="sep">/</span>
            <span><?php echo Security::e((string)$test['title']); ?></span>
        </nav>

        <div class="sd-landing-hero-grid">
            <div class="sd-hero-copy">
                <span class="sd-eyebrow-pill">
                    <?php echo Icons::svg((string)($test['icon_name'] ?? 'sparkles'), 14); ?>
                    <span><?php echo Security::e($catLabel); ?> &middot; <?php echo $isEs ? 'Resultado gratuito al instante' : 'Instant free result'; ?></span>
                </span>
                <h1 class="sd-hero-title" style="font-size: clamp(2rem, 3.8vw, 2.9rem);"><?php echo Security::e((string)($test['h1'] ?: $test['title'])); ?></h1>
                <p class="sd-hero-desc"><?php echo Security::e((string)$test['subtitle']); ?></p>

                <div class="sd-hero-actions">
                    <?php if (!empty($completedResult)): ?>
                        <a class="btn btn-primary sd-btn-hero" href="<?php echo Security::e($app->url('/results/' . $completedResult['result_token'], $lang)); ?>">
                            <?php echo Icons::svg('check-circle', 16); ?>
                            <span><?php echo $isEs ? 'Ver Mi Resultado' : 'View My Result'; ?></span>
                        </a>
                        <a class="btn btn-outline sd-btn-hero" href="<?php echo Security::e($app->url('/tests/' . $test['slug'] . '/start?new=1', $lang)); ?>">
                            <span><?php echo $isEs ? 'Repetir Evaluación' : 'Retake Assessment'; ?></span>
                            <?php echo Icons::svg('arrow-right', 16); ?>
                        </a>
                    <?php else: ?>
                        <a class="btn btn-primary sd-btn-hero" href="<?php echo Security::e($app->url('/tests/' . $test['slug'] . '/start?mode=short', $lang)); ?>">
                            <span><?php echo $isEs ? 'Comenzar Gratis' : 'Start Free Test'; ?></span>
                            <?php echo Icons::svg('arrow-right', 16); ?>
                        </a>
                        <a class="btn btn-outline sd-btn-hero" href="<?php echo Security::e($app->url('/tests/' . $test['slug'] . '/start?mode=full', $lang)); ?>">
                            <?php echo Icons::svg('sparkles', 15); ?>
                            <span><?php echo $isEs ? 'Evaluación Completa' : 'Complete Assessment'; ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="sd-landing-art-card" aria-hidden="true">
                <?php echo Illustrations::category($catCode, 'sd-landing-svg'); ?>
                <div class="sd-landing-art-chips">
                    <span class="sd-pill-glass" style="margin-left:0;">
                        <?php echo Icons::svg('check-circle', 12); ?>
                        <span><?php echo $isEs ? 'Sin suscripciones' : 'No subscriptions'; ?></span>
                    </span>
                    <span class="sd-pill-glass" style="margin-left:0;">
                        <?php echo Icons::svg('shield', 12); ?>
                        <span><?php echo $isEs ? '100% privado' : '100% private'; ?></span>
                    </span>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section" style="padding-top: var(--space-4);">
    <div class="container">

        <?php if (!empty($variants)): ?>
            <div class="grid grid-2" style="margin-bottom: var(--space-6);">
                <?php foreach ($variants as $v): ?>
                    <?php
                    $isPaid    = ($v['access_policy'] ?? 'free') === 'paid';
                    $modCode   = (string)($v['modality_code'] ?? $v['slug']);
                    $copy      = $isEs ? ($v['copy_es'] ?? []) : ($v['copy_en'] ?? []);
                    $vTitle    = (string)($copy['name'] ?? $v['name']);
                    $vDesc     = (string)($copy['description'] ?? '');
                    $vBadge    = (string)($copy['badge'] ?? ($isPaid ? ($isEs ? 'ANÁLISIS COMPLETO' : 'COMPLETE ANALYSIS') : ($isEs ? 'GRATIS' : 'FREE')));
                    $vFeatures = is_array($copy['features'] ?? null) ? $copy['features'] : [];
                    $minM      = (int)($v['estimated_minutes_min'] ?? 3);
                    $maxM      = (int)($v['estimated_minutes_max'] ?? 5);
                    ?>
                    <article class="card <?php echo $isPaid ? 'card-featured' : ''; ?>" style="display:flex; flex-direction:column; justify-content:space-between;">
                        <div>
                            <div style="display:flex; justify-content:space-between; align-items:center; gap: var(--space-2); margin-bottom: var(--space-3); flex-wrap:wrap;">
                                <span class="badge <?php echo $isPaid ? '' : 'badge-success'; ?>">
                                    <?php echo Icons::svg($isPaid ? 'sparkles' : 'check-circle', 13); ?>
                                    <span><?php echo Security::e($vBadge); ?></span>
                                </span>
                                <span class="caption text-muted" style="display:inline-flex; align-items:center; gap:4px;">
                                    <?php echo Icons::svg('clock', 13); ?>
                                    <span><?php echo (int)$v['question_count']; ?> Qs &middot; ~<?php echo $minM; ?>–<?php echo $maxM; ?> min</span>
                                </span>
                            </div>

                            <h3><?php echo Security::e($vTitle); ?></h3>
                            <?php if ($vDesc !== ''): ?>
                                <p class="body-sm text-secondary"><?php echo Security::e($vDesc); ?></p>
                            <?php endif; ?>

                            <?php if (!empty($vFeatures)): ?>
                                <ul class="clean-list body-sm" style="margin-bottom: var(--space-5);">
                                    <?php foreach ($vFeatures as $feat): ?>
                                        <li>
                                            <span class="check-icon"><?php echo Icons::svg('check', 15); ?></span>
                                            <span><?php echo Security::e((string)$feat); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>

                        <div style="display:flex; justify-content:space-between; align-items:center; gap: var(--space-3); border-top: 1px solid var(--border); padding-top: var(--space-4);">
                            <div>
                                <?php if (!$isPaid): ?>
                                    <strong style="font-family:var(--font-display); color:var(--success-text); font-size:1.25rem;"><?php echo $isEs ? 'Gratis' : 'Free'; ?></strong>
                                <?php elseif (!empty($hasFullAccess)): ?>
                                    <span class="badge badge-success"><?php echo Icons::svg('check-circle', 13); ?> <span><?php echo $isEs ? 'Desbloqueado' : 'Unlocked'; ?></span></span>
                                <?php elseif (!empty($fullPricingUsd)): ?>
                                    <?php if (!empty($fullPricingUsd['is_promo'])): ?>
                                        <span class="caption text-muted" style="text-decoration:line-through; margin-right:6px;">$<?php echo number_format((float)$fullPricingUsd['base_price'], 2); ?></span>
                                    <?php endif; ?>
                                    <strong style="font-family:var(--font-display); font-size:1.3rem;">$<?php echo number_format((float)$fullPricingUsd['final_amount'], 2); ?> USD</strong>
                                    <?php if (!empty($fullPricingLocal)): ?>
                                        <div class="body-sm" style="font-weight:700; color:var(--text-secondary);">$<?php echo number_format((float)$fullPricingLocal['final_amount'], 2, ',', '.'); ?> <?php echo Security::e((string)$fullPricingLocal['currency']); ?></div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <a class="btn <?php echo $isPaid ? 'btn-primary' : 'btn-outline'; ?> btn-sm" href="<?php echo Security::e($app->url('/tests/' . $test['slug'] . '/start?mode=' . urlencode($modCode), $lang)); ?>">
                                <span><?php echo Security::e((string)($copy['cta_label'] ?? ($isEs ? 'Comenzar' : 'Start'))); ?></span>
                                <?php echo Icons::svg('arrow-right', 14); ?>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ((int)($test['clinical_warning'] ?? 0) === 1): ?>
            <div class="alert alert-warning" role="note" style="margin-bottom: var(--space-6);">
                <?php echo Icons::svg('alert-triangle', 18); ?>
                <span><?php echo Security::e((string)($test['disclaimer_text'] ?: ($isEs
                    ? 'Aviso importante: esta evaluación es orientativa y no constituye un diagnóstico médico ni psicológico.'
                    : 'Important notice: this assessment is informational and does not constitute a medical or psychological diagnosis.'))); ?></span>
            </div>
        <?php endif; ?>

        <?php if ((int)($test['requires_age_gate'] ?? 0) === 1): ?>
            <div class="alert alert-info" role="note" style="margin-bottom: var(--space-6);">
                <?php echo Icons::svg('shield-alert', 18); ?>
                <span><?php echo $isEs
                    ? 'Contenido exclusivo para mayores de 18 años. Enfoque respetuoso orientado a la comunicación y el autoconocimiento.'
                    : 'Adults 18+ only. Respectful, educational focus on communication and self-awareness.'; ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($test['intro_html']) || !empty($test['objective_text']) || !empty($test['instructions_text'])): ?>
            <div class="card" style="margin-bottom: var(--space-6);">
                <?php if (!empty($test['intro_html'])): ?>
                    <?php echo Security::sanitizeHtml((string)$test['intro_html']); ?>
                <?php endif; ?>
                <?php if (!empty($test['objective_text'])): ?>
                    <p class="body-sm" style="margin: var(--space-3) 0 0;"><strong><?php echo $isEs ? 'Objetivo:' : 'Objective:'; ?></strong> <?php echo Security::e((string)$test['objective_text']); ?></p>
                <?php endif; ?>
                <?php if (!empty($test['instructions_text'])): ?>
                    <p class="body-sm text-secondary" style="margin: var(--space-2) 0 0;"><strong><?php echo $isEs ? 'Instrucciones:' : 'Instructions:'; ?></strong> <?php echo Security::e((string)$test['instructions_text']); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($test['benefits'])): ?>
            <div class="card" style="margin-bottom: var(--space-6);">
                <h2><?php echo $isEs ? 'Qué descubrirás' : 'What you will discover'; ?></h2>
                <ul class="clean-list">
                    <?php foreach ($test['benefits'] as $b): ?>
                        <li>
                            <span class="check-icon"><?php echo Icons::svg('check', 16); ?></span>
                            <span><?php echo Security::e((string)$b); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!empty($test['faqs'])): ?>
            <div class="card" style="margin-bottom: var(--space-6);">
                <h2><?php echo $isEs ? 'Preguntas Frecuentes' : 'Frequently Asked Questions'; ?></h2>
                <?php foreach ($test['faqs'] as $faq): ?>
                    <details class="faq-item">
                        <summary><?php echo Security::e((string)($faq['q'] ?? '')); ?></summary>
                        <p class="body-sm text-secondary" style="margin: var(--space-2) 0 0;"><?php echo Security::e((string)($faq['a'] ?? '')); ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($recommendations)): ?>
            <div style="margin-top: var(--space-8);">
                <h2 class="text-center" style="margin-bottom: var(--space-5);"><?php echo $isEs ? 'Evaluaciones Relacionadas' : 'Related Assessments'; ?></h2>
                <div class="grid grid-2">
                    <?php foreach ($recommendations as $rec): ?>
                        <a class="card card-interactive" href="<?php echo Security::e($app->url('/tests/' . $rec['slug'], $lang)); ?>" style="color:inherit; text-decoration:none;">
                            <h4><?php echo Security::e((string)$rec['title']); ?></h4>
                            <p class="body-sm text-secondary" style="margin:0;"><?php echo Security::e((string)$rec['reason']); ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
