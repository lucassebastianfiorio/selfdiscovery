<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app  = App::getInstance();
$lang = I18n::getInstance()->lang();
$isEs = $lang === 'es';
$hasFullAccess = !empty($hasFullAccess);
?>
<section class="section eval-section">
    <div class="container eval-container">
        <div class="card eval-card">
            <div class="text-center" style="margin-bottom: var(--space-6);">
                <span class="badge" style="margin-bottom: var(--space-2);">
                    <?php echo Icons::svg('clipboard', 13); ?>
                    <span><?php echo Security::e((string)$test['title']); ?></span>
                </span>
                <h1><?php echo $isEs ? 'Elige cómo comenzar tu evaluación' : 'Choose your assessment mode'; ?></h1>
                <p class="text-secondary" style="margin: 0;"><?php echo $isEs
                    ? 'Comienza gratis para conocer tu perfil principal o accede directamente al análisis completo permanente.'
                    : 'Start free to discover your primary profile or unlock the complete permanent analysis directly.'; ?></p>
            </div>

            <div class="grid grid-2" style="align-items: stretch;">
                <?php foreach ($variants as $v): ?>
                    <?php
                    $isDefault = (int)($v['is_default'] ?? 0) === 1;
                    $isPaid    = ($v['access_policy'] ?? 'free') === 'paid';
                    $modCode   = (string)($v['modality_code'] ?? $v['slug']);
                    $copy      = $isEs ? ($v['copy_es'] ?? []) : ($v['copy_en'] ?? []);
                    $title     = (string)($copy['name'] ?? $v['name']);
                    $desc      = (string)($copy['description'] ?? '');
                    $badge     = (string)($copy['badge'] ?? ($isPaid ? ($isEs ? 'ANÁLISIS COMPLETO' : 'COMPLETE ANALYSIS') : ($isEs ? 'GRATIS' : 'FREE')));
                    $cta       = (string)($copy['cta_label'] ?? ($isPaid ? ($isEs ? 'Comenzar evaluación completa' : 'Start complete assessment') : ($isEs ? 'Comenzar gratis' : 'Start free')));
                    $qCount    = (int)($v['question_count'] ?? 0);
                    $minM      = (int)($v['estimated_minutes_min'] ?? 3);
                    $maxM      = (int)($v['estimated_minutes_max'] ?? 5);
                    $features  = is_array($copy['features'] ?? null) ? $copy['features'] : [];

                    $startUrl = $app->url('/tests/' . $test['slug'] . '/start?mode=' . urlencode($modCode) . ($inviteToken !== '' ? '&invite=' . urlencode($inviteToken) : ''), $lang);
                    if ($isPaid) {
                        $cta = $isEs ? 'Comenzar Evaluación Completa' : 'Start Complete Assessment';
                    }
                    ?>
                    <div class="offer-card <?php echo $isPaid ? 'offer-card-featured' : ''; ?>" style="flex-direction:column; align-items:stretch; justify-content:space-between;">
                        <div>
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap: var(--space-3); flex-wrap:wrap;">
                            <div>
                                <span class="badge <?php echo $isPaid ? '' : 'badge-success'; ?>" style="margin-bottom: var(--space-2);">
                                    <?php echo Icons::svg($isPaid ? 'sparkles' : 'check-circle', 13); ?>
                                    <span><?php echo Security::e($badge); ?></span>
                                </span>
                                <div style="font-family:var(--font-display); font-weight:800; font-size:1.15rem; color:var(--text-primary);"><?php echo Security::e($title); ?></div>
                                <div class="caption text-muted" style="display:inline-flex; align-items:center; gap:4px; margin-top:2px;">
                                    <?php echo Icons::svg('clock', 13); ?>
                                    <span><?php echo $qCount; ?> <?php echo $isEs ? 'preguntas' : 'questions'; ?> &middot; ~<?php echo $minM; ?>–<?php echo $maxM; ?> min</span>
                                </div>
                            </div>
                            <div style="text-align:right;">
                                <?php if (!$isPaid): ?>
                                    <div class="offer-price" style="color:var(--success-text);"><?php echo $isEs ? 'Gratis' : 'Free'; ?></div>
                                <?php elseif ($hasFullAccess): ?>
                                    <span class="badge badge-success">
                                        <?php echo Icons::svg('check-circle', 13); ?>
                                        <span><?php echo $isEs ? 'Adquirido' : 'Owned'; ?></span>
                                    </span>
                                <?php elseif (!empty($fullPricingUsd)): ?>
                                    <?php if (!empty($fullPricingUsd['is_promo'])): ?>
                                        <div class="caption text-muted" style="text-decoration:line-through;">$<?php echo number_format((float)$fullPricingUsd['base_price'], 2); ?> USD</div>
                                    <?php endif; ?>
                                    <div class="offer-price">$<?php echo number_format((float)$fullPricingUsd['final_amount'], 2); ?> <small>USD</small></div>
                                    <?php if (!empty($fullPricingLocal)): ?>
                                        <div class="body-sm" style="font-weight:700; color:var(--text-primary);">$<?php echo number_format((float)$fullPricingLocal['final_amount'], 2, ',', '.'); ?> <small><?php echo Security::e((string)$fullPricingLocal['currency']); ?></small></div>
                                    <?php endif; ?>
                                    <div class="caption text-muted"><?php echo $isEs ? 'Pago único al finalizar' : 'One-time unlock at end'; ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($desc !== ''): ?>
                            <p class="body-sm text-secondary" style="margin: var(--space-2) 0 0;"><?php echo Security::e($desc); ?></p>
                        <?php endif; ?>

                        <?php if (!empty($features)): ?>
                            <ul class="clean-list body-sm" style="margin: var(--space-3) 0 var(--space-2);">
                                <?php foreach ($features as $f): ?>
                                    <li>
                                        <span class="check-icon"><?php echo Icons::svg('check', 15); ?></span>
                                        <span><?php echo Security::e((string)$f); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        </div>

                        <div style="margin-top: var(--space-4); padding-top: var(--space-3); border-top: 1px solid var(--border);">
                            <a class="btn <?php echo ($isPaid || $isDefault) ? 'btn-primary' : 'btn-outline'; ?> btn-block" href="<?php echo Security::e($startUrl); ?>">
                                <span><?php echo Security::e($cta); ?></span>
                                <?php echo Icons::svg('arrow-right', 15); ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
