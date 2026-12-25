<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app         = App::getInstance();
$lang        = I18n::getInstance()->lang();
$isEs        = $lang === 'es';
$primary     = $result['primary'];
$freeSummary = is_array($result['free_summary'] ?? null) ? $result['free_summary'] : null;
$color       = (string)$primary['color_hex'];
$shareUrl    = !empty($result['share_token']) ? $app->url('/share/' . $result['share_token'], $lang) : '';

$fullCopy = [];
if (!empty($fullModality)) {
    $rawCopy  = $isEs ? ($fullModality['commercial_copy_json_es'] ?? '') : ($fullModality['commercial_copy_json_en'] ?? '');
    $fullCopy = $rawCopy !== '' ? (json_decode((string)$rawCopy, true) ?: []) : [];
}
$isFullAttempt = ($modalityCode ?? 'short') === 'full';
$fullTitle     = (string)($fullCopy['name'] ?? ($isEs ? 'Análisis Completo' : 'Complete Analysis'));
$fullConvMsg   = $isFullAttempt
    ? ($isEs
        ? '¡Ya completaste todas las preguntas de la evaluación profunda! Desbloquea ahora tu informe completo permanente con todas las dimensiones ponderadas, fortalezas, aspectos a desarrollar y recomendaciones personalizadas.'
        : 'You have already completed all questions of the in-depth assessment! Unlock your permanent complete report right now with all weighted dimensions, strengths, growth areas, and personalized recommendations.')
    : (string)($fullCopy['conversion_message'] ?? ($isEs
        ? 'Da el siguiente paso con la evaluación profunda: todas las dimensiones ponderadas, fortalezas, aspectos a mejorar, recomendaciones personalizadas y acceso permanente con re-ejecuciones ilimitadas.'
        : 'Take the next step with the in-depth assessment: all dimensions weighted, strengths, growth areas, personalized recommendations, and permanent access with unlimited retakes.'));
$fullFeatures = is_array($fullCopy['features'] ?? null) ? $fullCopy['features'] : [];
$fullMin      = (int)($fullModality['estimated_minutes_min'] ?? 8);
$fullMax      = (int)($fullModality['estimated_minutes_max'] ?? 15);
?>
<section class="section eval-section">
    <div class="container results-container">
        <!-- 1. Compact Horizontal Result Banner -->
        <div class="card eval-card" style="margin-bottom: var(--space-6); padding: var(--space-6) var(--space-8);">
            <div class="result-banner-grid">
                <div style="width: 76px; height: 76px; border-radius: var(--radius-xl); margin: 0 auto; background: <?php echo Security::e($color); ?>1A; color: <?php echo Security::e($color); ?>; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                    <?php echo $primary['icon_svg'] !== '' ? $primary['icon_svg'] : Icons::svg('sparkles', 30); ?>
                </div>

                <div>
                    <div style="display:flex; align-items:center; gap: var(--space-2); flex-wrap:wrap; margin-bottom: var(--space-2);">
                        <span class="badge badge-success">
                            <?php echo Icons::svg('check-circle', 13); ?>
                            <span><?php echo $isFullAttempt
                                ? ($isEs ? 'Resultado Compacto · Evaluación Completa' : 'Compact Result · Complete Assessment')
                                : ($isEs ? 'Resultado Gratuito' : 'Free Result'); ?></span>
                        </span>
                        <?php if (!empty($test['title'])): ?>
                            <span class="caption text-muted"><?php echo Security::e((string)$test['title']); ?></span>
                        <?php endif; ?>
                    </div>
                    <h1 style="margin: 0 0 var(--space-2); font-size: clamp(1.5rem, 3vw, 2.1rem); color: <?php echo Security::e($color); ?>;"><?php echo Security::e((string)($freeSummary['profile_name'] ?? $primary['name'])); ?></h1>
                    <?php if (!empty($freeSummary['primary_name']) && ($freeSummary['profile_name'] ?? '') !== $freeSummary['primary_name']): ?>
                        <div class="caption text-muted" style="margin-bottom: var(--space-2);">
                            <?php echo $isEs ? 'Dimensión predominante:' : 'Predominant dimension:'; ?>
                            <strong style="color: var(--text-primary);"><?php echo Security::e((string)$freeSummary['primary_name']); ?></strong>
                            (<?php echo (int)($freeSummary['primary_percentage'] ?? $primary['percentage']); ?>% &middot; <?php echo Security::e((string)($freeSummary['primary_level'] ?? '')); ?>)
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($result['wing']) || !empty($primary['center'])): ?>
                        <div style="display:flex; align-items:center; gap: var(--space-2); flex-wrap:wrap; margin-bottom: var(--space-3);">
                            <?php if (!empty($result['wing'])): ?>
                                <span class="badge" style="margin:0;">
                                    <?php echo Icons::svg('compass', 13); ?>
                                    <span><?php echo $isEs ? 'Ala dominante:' : 'Dominant wing:'; ?> <strong><?php echo Security::e((string)$result['wing']['notation']); ?></strong> &middot; <?php echo Security::e((string)$result['wing']['name']); ?></span>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($primary['center'])): ?>
                                <span class="badge badge-info" style="margin:0;">
                                    <span><?php echo $isEs ? 'Centro:' : 'Center:'; ?> <?php echo Security::e((string)$primary['center']); ?></span>
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <p class="body-sm text-secondary" style="margin: 0; max-width: 680px;"><?php echo Security::e((string)($freeSummary['profile_description'] ?? $primary['teaser'])); ?></p>
                </div>

                <?php if ($shareUrl !== '' || $user === null): ?>
                    <div style="display:flex; flex-direction:column; gap: var(--space-2); min-width: 190px;">
                        <?php if ($shareUrl !== ''): ?>
                            <a class="btn btn-outline btn-sm btn-block" href="<?php echo Security::e($shareUrl); ?>" target="_blank" rel="noopener">
                                <?php echo Icons::svg('share', 14); ?>
                                <span><?php echo $isEs ? 'Compartir resultado' : 'Share result'; ?></span>
                            </a>
                        <?php endif; ?>
                        <?php if ($user === null): ?>
                            <a class="btn btn-ghost btn-sm btn-block" href="<?php echo Security::e($app->url('/register?next=' . urlencode('/results/' . (string)$result['result_token']), $lang)); ?>">
                                <?php echo Icons::svg('user', 14); ?>
                                <span><?php echo $isEs ? 'Guardar en cuenta gratis' : 'Save to free account'; ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($freeSummary !== null): ?>
                <div class="free-summary-grid" style="margin-top: var(--space-5); padding-top: var(--space-5); border-top: 1px solid var(--border);">
                    <?php if (!empty($freeSummary['highlights'])): ?>
                        <div class="dim-bar-card">
                            <strong style="display:block; margin-bottom: var(--space-2); color:var(--text-primary);"><?php echo $isEs ? 'Rasgos destacados de tu perfil' : 'Key profile highlights'; ?></strong>
                            <ul class="clean-list body-sm">
                                <?php foreach ($freeSummary['highlights'] as $hl): ?>
                                    <li><span class="check-icon"><?php echo Icons::svg('check', 14); ?></span><span><?php echo Security::e((string)$hl); ?></span></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($freeSummary['mini_map'])): ?>
                        <div class="dim-bar-card">
                            <strong style="display:block; margin-bottom: var(--space-2); color:var(--text-primary);"><?php echo $isEs ? 'Vista rápida de tus dimensiones' : 'Dimension map preview'; ?></strong>
                            <div style="display:flex; flex-direction:column; gap:8px;">
                                <?php foreach (array_slice($freeSummary['mini_map'], 0, 6) as $mm): ?>
                                    <div>
                                        <div class="dim-bar-head" style="margin-bottom:3px; font-size:0.84rem;">
                                            <span><?php echo Security::e((string)$mm['name']); ?></span>
                                            <span><strong><?php echo (int)$mm['percentage']; ?>%</strong> <span class="caption text-muted">&middot; <?php echo Security::e((string)$mm['level_label']); ?></span></span>
                                        </div>
                                        <div class="eval-progress-track" style="height:7px;">
                                            <div class="eval-progress-fill" style="width:<?php echo (int)$mm['percentage']; ?>%; background:<?php echo Security::e((string)$mm['color_hex']); ?>;"></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($freeSummary['top_strength']) || !empty($freeSummary['top_friction'])): ?>
                    <div class="free-summary-grid" style="margin-top: var(--space-3);">
                        <?php if (!empty($freeSummary['top_strength'])): ?>
                            <div class="dim-bar-card" style="border-left: 3px solid var(--success);">
                                <div class="caption" style="color:var(--success-text); font-weight:700; margin-bottom:4px;"><?php echo $isEs ? 'FORTALEZA PRINCIPAL' : 'KEY STRENGTH'; ?></div>
                                <p class="body-sm text-secondary" style="margin:0;"><?php echo Security::e((string)$freeSummary['top_strength']); ?></p>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($freeSummary['top_friction'])): ?>
                            <div class="dim-bar-card" style="border-left: 3px solid var(--warning);">
                                <div class="caption" style="color:var(--warning-text); font-weight:700; margin-bottom:4px;"><?php echo $isEs ? 'POSIBLE PUNTO DE FRICCIÓN' : 'POSSIBLE FRICTION POINT'; ?></div>
                                <p class="body-sm text-secondary" style="margin:0;"><?php echo Security::e((string)$freeSummary['top_friction']); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- 2. Full-Width Horizontal Unlock Plans Section -->
        <div class="card card-featured eval-card" style="padding: var(--space-6) var(--space-8);">
            <?php if ($hasFullAccess): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap: var(--space-4);">
                    <div>
                        <span class="badge badge-success" style="margin-bottom: var(--space-2);">
                            <?php echo Icons::svg('check-circle', 13); ?>
                            <span><?php echo $isEs ? 'Acceso Permanente Activo' : 'Permanent Access Active'; ?></span>
                        </span>
                        <h2 style="margin: 0 0 var(--space-1);"><?php echo Security::e($fullTitle); ?></h2>
                        <p class="body-sm text-secondary" style="margin: 0;"><?php echo $isEs
                            ? 'Ya tienes acceso permanente a la evaluación completa. Puedes realizarla o repetirla cuando quieras.'
                            : 'You already own permanent access to the complete assessment. Start or retake it anytime.'; ?></p>
                    </div>
                    <a class="btn btn-primary" href="<?php echo Security::e($app->url('/tests/' . $test['slug'] . '/start?mode=full&new=1', $lang)); ?>">
                        <span><?php echo $isEs ? 'Comenzar Evaluación Completa' : 'Start Complete Assessment'; ?></span>
                        <?php echo Icons::svg('arrow-right', 16); ?>
                    </a>
                </div>
            <?php else: ?>
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap: var(--space-3); margin-bottom: var(--space-4);">
                    <div style="max-width: 760px;">
                        <div style="display:flex; align-items:center; gap: var(--space-2); flex-wrap:wrap; margin-bottom: var(--space-2);">
                            <span class="badge">
                                <?php echo Icons::svg('sparkles', 13); ?>
                                <span><?php echo Security::e((string)($fullCopy['badge'] ?? ($isEs ? 'ANÁLISIS COMPLETO' : 'COMPLETE ANALYSIS'))); ?></span>
                            </span>
                            <span class="caption text-muted" style="display:inline-flex; align-items:center; gap:4px;">
                                <?php echo Icons::svg('clock', 13); ?>
                                <span>~<?php echo $fullMin; ?>–<?php echo $fullMax; ?> min</span>
                            </span>
                        </div>
                        <h2 style="margin: 0 0 var(--space-2);"><?php echo Security::e($fullTitle); ?></h2>
                        <p class="body-sm text-secondary" style="margin: 0;"><?php echo Security::e($fullConvMsg); ?></p>
                    </div>
                </div>

                <?php if (!empty($fullFeatures)): ?>
                    <ul class="features-grid body-sm">
                        <?php foreach ($fullFeatures as $feat): ?>
                            <li>
                                <span class="check-icon"><?php echo Icons::svg('check', 15); ?></span>
                                <span><?php echo Security::e((string)$feat); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <div class="pricing-offers-grid">
                    <?php foreach ($products as $idx => $prod): ?>
                        <?php
                        $pName        = $isEs ? (string)$prod['name_es'] : (string)$prod['name_en'];
                        $pDesc        = $isEs ? (string)$prod['description_es'] : (string)$prod['description_en'];
                        $pricingUsd   = $prod['pricing_usd'];
                        $pricingLocal = $prod['pricing_local'];
                        $checkoutUrl  = $app->url('/checkout?product=' . urlencode((string)$prod['slug']) . '&result=' . urlencode((string)$result['result_token']), $lang);
                        $isPrimaryOffer = ($idx === 0);
                        ?>
                        <article class="pricing-offer-tile <?php echo $isPrimaryOffer ? 'is-primary' : ''; ?>">
                            <div>
                                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap: var(--space-2); margin-bottom: var(--space-2);">
                                    <h3 style="margin: 0; font-size: 1.05rem; color: var(--text-primary);"><?php echo Security::e($pName); ?></h3>
                                    <?php if (!empty($pricingUsd['is_promo'])): ?>
                                        <span class="badge badge-info">
                                            <?php echo Icons::svg('tag', 12); ?>
                                            <span><?php echo $isEs ? 'Promo' : 'Promo'; ?></span>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <p class="body-sm text-secondary" style="margin: 0;"><?php echo Security::e($pDesc); ?></p>
                                <?php if (($pricingUsd['credit_deduction'] ?? 0) > 0): ?>
                                    <div class="caption" style="color: var(--success-text); font-weight: 700; margin-top: var(--space-2);">
                                        <?php echo $isEs
                                            ? 'Crédito por compras previas: -$' . number_format((float)$pricingUsd['credit_deduction'], 2) . ' USD'
                                            : 'Previous purchase credit: -$' . number_format((float)$pricingUsd['credit_deduction'], 2) . ' USD'; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="pricing-offer-foot">
                                <div style="display:flex; align-items:baseline; justify-content:space-between; flex-wrap:wrap; gap: var(--space-2);">
                                    <div>
                                        <?php if (!empty($pricingUsd['is_promo']) && $pricingUsd['base_price'] > $pricingUsd['final_amount']): ?>
                                            <span class="caption text-muted" style="text-decoration:line-through; margin-right:6px;">$<?php echo number_format((float)$pricingUsd['base_price'], 2); ?></span>
                                        <?php endif; ?>
                                        <span class="offer-price" style="font-size: 1.45rem;">$<?php echo number_format((float)$pricingUsd['final_amount'], 2); ?> <small style="font-size: 0.8rem; font-weight: 600;">USD</small></span>
                                    </div>
                                    <?php if ($pricingLocal !== null): ?>
                                        <div style="text-align:right;">
                                            <?php if (!empty($pricingLocal['is_promo']) && $pricingLocal['base_price'] > $pricingLocal['final_amount']): ?>
                                                <span class="caption text-muted" style="text-decoration:line-through; margin-right:4px;">$<?php echo number_format((float)$pricingLocal['base_price'], 2, ',', '.'); ?></span>
                                            <?php endif; ?>
                                            <span class="body-sm" style="font-weight:700; color:var(--text-primary);">$<?php echo number_format((float)$pricingLocal['final_amount'], 2, ',', '.'); ?> <small><?php echo Security::e((string)$pricingLocal['currency']); ?></small></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <a class="btn <?php echo $isPrimaryOffer ? 'btn-primary' : 'btn-outline'; ?> btn-block" href="<?php echo Security::e($checkoutUrl); ?>">
                                    <span><?php echo $isEs ? 'Desbloquear ahora' : 'Unlock now'; ?></span>
                                    <?php echo Icons::svg('arrow-right', 15); ?>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
