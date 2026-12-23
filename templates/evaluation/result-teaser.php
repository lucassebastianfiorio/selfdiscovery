<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app     = App::getInstance();
$lang    = I18n::getInstance()->lang();
$isEs    = $lang === 'es';
$primary = $result['primary'];
$pct     = (int)$primary['percentage'];
$color   = (string)$primary['color_hex'];
$radius  = 68;
$circ    = round(2 * M_PI * $radius, 2);
$offset  = round($circ * (1 - ($pct / 100)), 2);
?>
<section class="section eval-section">
    <div class="container results-container">
        <!-- 1. Compact Horizontal Result Banner -->
        <div class="card eval-card" style="margin-bottom: var(--space-6); padding: var(--space-6) var(--space-8);">
            <div class="result-hero-grid">
                <div class="donut-wrap">
                    <svg width="170" height="170" viewBox="0 0 170 170" class="donut-svg" aria-label="<?php echo $pct; ?>%">
                        <circle class="donut-track" cx="85" cy="85" r="<?php echo $radius; ?>" stroke-width="14" fill="none" />
                        <circle cx="85" cy="85" r="<?php echo $radius; ?>" stroke="<?php echo Security::e($color); ?>" stroke-width="14" fill="none" stroke-linecap="round" stroke-dasharray="<?php echo $circ; ?>" stroke-dashoffset="<?php echo $offset; ?>" />
                    </svg>
                    <div class="donut-center">
                        <span class="donut-pct"><?php echo $pct; ?>%</span>
                        <span class="donut-sub"><?php echo $isEs ? 'perfil principal' : 'primary profile'; ?></span>
                    </div>
                </div>

                <div>
                    <div style="display:flex; align-items:center; gap: var(--space-2); flex-wrap:wrap; margin-bottom: var(--space-2);">
                        <span class="badge badge-success">
                            <?php echo Icons::svg('check-circle', 13); ?>
                            <span><?php echo $isEs ? 'Tu Resultado Principal (Gratis)' : 'Your Primary Insight (Free)'; ?></span>
                        </span>
                        <?php if (!empty($test['title'])): ?>
                            <span class="caption text-muted"><?php echo Security::e((string)$test['title']); ?></span>
                        <?php endif; ?>
                    </div>
                    <h1 style="margin: 0 0 var(--space-2); color: <?php echo Security::e($color); ?>;"><?php echo Security::e((string)$primary['name']); ?></h1>
                    <p class="text-secondary" style="margin: 0; max-width: 720px;"><?php echo Security::e((string)$primary['teaser']); ?></p>
                </div>
            </div>
        </div>

        <!-- 2. Full-Width Horizontal Unlock Plans -->
        <div class="card card-featured eval-card" style="padding: var(--space-6) var(--space-8);">
            <span class="badge" style="margin-bottom: var(--space-2);">
                <?php echo Icons::svg('sparkles', 13); ?>
                <span><?php echo $isEs ? 'Análisis Completo' : 'Complete Analysis'; ?></span>
            </span>
            <h2 style="margin: 0 0 var(--space-2);"><?php echo $isEs ? 'Desbloquea tu Informe Completo Permanente' : 'Unlock Your Permanent Complete Report'; ?></h2>
            <p class="body-sm text-secondary" style="margin: 0; max-width: 760px;"><?php echo $isEs
                ? 'Pago único. Sin suscripciones. Acceso de por vida en tu cuenta a todas las dimensiones, fortalezas, áreas de mejora y recomendaciones prácticas.'
                : 'One-time purchase. No subscriptions. Permanent access in your account to all dimensions, strengths, growth areas, and actionable tips.'; ?></p>

            <div class="pricing-offers-grid">
                <?php foreach ($products as $idx => $prod): ?>
                    <?php
                    $pName           = $isEs ? (string)$prod['name_es'] : (string)$prod['name_en'];
                    $pDesc           = $isEs ? (string)$prod['description_es'] : (string)$prod['description_en'];
                    $pricingUsd      = $prod['pricing_usd'];
                    $alreadyOwnedAll = !empty($pricingUsd['already_owned_all']);
                    $checkoutUrl     = $app->url('/checkout?product=' . urlencode((string)$prod['slug']) . '&result=' . urlencode((string)$result['result_token']), $lang);
                    $isPrimaryOffer  = ($idx === 0);
                    ?>
                    <article class="pricing-offer-tile <?php echo $isPrimaryOffer ? 'is-primary' : ''; ?>">
                        <div>
                            <h3 style="margin: 0 0 var(--space-2); font-size: 1.05rem; color: var(--text-primary);"><?php echo Security::e($pName); ?></h3>
                            <p class="body-sm text-secondary" style="margin: 0;"><?php echo Security::e($pDesc); ?></p>
                            <?php if (($pricingUsd['credit_deduction'] ?? 0) > 0): ?>
                                <div class="caption" style="color: var(--success-text); font-weight: 700; margin-top: var(--space-2);">
                                    <?php echo $isEs
                                        ? 'Crédito aplicado por compras previas: -$' . number_format((float)$pricingUsd['credit_deduction'], 2) . ' USD'
                                        : 'Previous purchase credit applied: -$' . number_format((float)$pricingUsd['credit_deduction'], 2) . ' USD'; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="pricing-offer-foot">
                            <div style="display:flex; align-items:baseline; justify-content:space-between; flex-wrap:wrap; gap: var(--space-2);">
                                <div class="offer-price" style="font-size: 1.45rem;">$<?php echo number_format((float)$pricingUsd['final_amount'], 2); ?> <small style="font-size: 0.8rem; font-weight: 600;">USD</small></div>
                                <?php if (!empty($prod['pricing_local'])): ?>
                                    <div class="body-sm" style="font-weight:700; color:var(--text-primary);">$<?php echo number_format((float)$prod['pricing_local']['final_amount'], 2, ',', '.'); ?> <small><?php echo Security::e((string)$prod['pricing_local']['currency']); ?></small></div>
                                <?php endif; ?>
                            </div>
                            <?php if ($alreadyOwnedAll): ?>
                                <span class="badge badge-muted"><?php echo $isEs ? 'Ya adquirido' : 'Owned'; ?></span>
                            <?php else: ?>
                                <a class="btn <?php echo $isPrimaryOffer ? 'btn-primary' : 'btn-outline'; ?> btn-block" href="<?php echo Security::e($checkoutUrl); ?>">
                                    <span><?php echo $isEs ? 'Desbloquear ahora' : 'Unlock now'; ?></span>
                                    <?php echo Icons::svg('arrow-right', 15); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
