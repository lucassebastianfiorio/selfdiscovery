<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app        = App::getInstance();
$lang       = I18n::getInstance()->lang();
$isEs       = $lang === 'es';
$alignment  = (int)($compat['alignment_score'] ?? 0);
$comparison = $compat['comparison'] ?? [];
?>
<section class="section">
    <div class="container results-container">
        <div class="card card-featured">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap: var(--space-3);">
                <span class="badge">
                    <?php echo Icons::svg('users', 13); ?>
                    <span><?php echo $isEs ? 'Compatibilidad de Pareja' : 'Couple Compatibility'; ?></span>
                </span>
                <form method="post" action="<?php echo Security::e($app->url('/couple/' . $link['id'] . '/unlink', $lang)); ?>" data-confirm="<?php echo Security::e($isEs ? '¿Desvincular este informe de pareja?' : 'Unlink this couple report?'); ?>">
                    <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                    <button type="submit" class="btn btn-ghost btn-sm" style="color:var(--error-text);">
                        <?php echo Icons::svg('trash', 14); ?>
                        <span><?php echo $isEs ? 'Desvincular' : 'Unlink'; ?></span>
                    </button>
                </form>
            </div>

            <div class="text-center" style="margin: var(--space-5) 0;">
                <h1><?php echo Security::e($link['name_a'] . ' & ' . $link['name_b']); ?></h1>
                <div style="font-family: var(--font-display); font-size: 3.25rem; font-weight: 800; color: var(--brand-primary); line-height: 1; margin: var(--space-2) 0;"><?php echo $alignment; ?>%</div>
                <p class="text-secondary"><?php echo $isEs ? 'Índice de afinidad entre dimensiones' : 'Dimension alignment index'; ?></p>
            </div>

            <?php if (!$unlocked): ?>
                <div class="teaser-locked-box text-center">
                    <h2><?php echo $isEs ? 'Desbloquea el Informe Conjunto Completo' : 'Unlock Complete Couple Compatibility Report'; ?></h2>
                    <p class="text-secondary"><?php echo $isEs
                        ? 'Visualiza la comparación completa dimensión por dimensión y recomendaciones conjuntas. Pago único, acceso permanente.'
                        : 'See the complete dimension-by-dimension comparison and tailored couple strategies. One-time payment, permanent access.'; ?></p>
                    <?php if ($coupleProduct !== null): ?>
                        <?php
                        $cUsd = '$' . number_format((float)$coupleProduct['price_usd'], 2) . ' USD';
                        $cLocal = !empty($coupleProduct['price_local'])
                            ? ' · $' . number_format((float)$coupleProduct['price_local'], 2, ',', '.') . ' ' . (string)($coupleProduct['local_currency'] ?: 'ARS')
                            : '';
                        ?>
                        <a class="btn btn-primary" href="<?php echo Security::e($app->url('/checkout?product=' . urlencode((string)$coupleProduct['slug']) . '&couple_link=' . (int)$link['id'], $lang)); ?>">
                            <?php echo Icons::svg('lock', 15); ?>
                            <span><?php echo $isEs ? 'Desbloquear por ' . $cUsd . $cLocal : 'Unlock for ' . $cUsd . $cLocal; ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php if (!empty($insights)): ?>
                    <div class="card" style="background: var(--surface-secondary); margin-bottom: var(--space-5);">
                        <span class="badge" style="margin-bottom: var(--space-2);"><?php echo Security::e((string)$insights['band_label']); ?></span>
                        <h2 style="margin-top:0;"><?php echo $isEs ? 'Dinámica General de la Pareja' : 'Overall Couple Dynamic'; ?></h2>
                        <p class="body-sm text-secondary" style="margin:0;"><?php echo Security::e((string)$insights['summary']); ?></p>
                    </div>
                <?php endif; ?>

                <div class="dim-bars-grid" style="margin-bottom: var(--space-5);">
                    <?php foreach ($comparison as $code => $row): ?>
                        <?php $dimName = $isEs ? ($row['name_es'] ?? $code) : ($row['name_en'] ?? $code); ?>
                        <div class="dim-bar-card">
                            <strong style="color:var(--text-primary);"><?php echo Security::e((string)$dimName); ?></strong>
                            <div class="body-sm" style="margin-top: var(--space-2);">
                                <div class="dim-bar-head"><span><?php echo Security::e((string)$link['name_a']); ?></span><strong><?php echo (int)$row['a']; ?>%</strong></div>
                                <div class="eval-progress-track" style="margin-bottom: var(--space-2);"><div class="eval-progress-fill" style="width:<?php echo (int)$row['a']; ?>%; background:<?php echo Security::e((string)$row['color']); ?>;"></div></div>
                                <div class="dim-bar-head"><span><?php echo Security::e((string)$link['name_b']); ?></span><strong><?php echo (int)$row['b']; ?>%</strong></div>
                                <div class="eval-progress-track"><div class="eval-progress-fill" style="width:<?php echo (int)$row['b']; ?>%; background: var(--brand-accent);"></div></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (!empty($insights)): ?>
                    <div class="grid-2" style="gap: var(--space-4); margin-bottom: var(--space-5);">
                        <?php if (!empty($insights['shared_strengths'])): ?>
                            <div class="card">
                                <h3><?php echo $isEs ? 'Fortalezas Compartidas' : 'Shared Strengths'; ?></h3>
                                <div style="display:flex; flex-direction:column; gap: var(--space-3);">
                                    <?php foreach ($insights['shared_strengths'] as $st): ?>
                                        <div>
                                            <strong style="color: var(--success-text);"><?php echo Security::e((string)$st['title']); ?></strong>
                                            <p class="body-sm text-secondary" style="margin: 4px 0 0;"><?php echo Security::e((string)$st['text']); ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($insights['bridge_areas'])): ?>
                            <div class="card">
                                <h3><?php echo $isEs ? 'Puentes de Comprensión' : 'Bridges of Understanding'; ?></h3>
                                <div style="display:flex; flex-direction:column; gap: var(--space-3);">
                                    <?php foreach ($insights['bridge_areas'] as $br): ?>
                                        <div>
                                            <strong style="color: var(--brand-primary);"><?php echo Security::e((string)$br['title']); ?></strong>
                                            <p class="body-sm text-secondary" style="margin: 4px 0 0;"><?php echo Security::e((string)$br['text']); ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="grid-2" style="gap: var(--space-4);">
                        <div class="card">
                            <h3><?php echo $isEs ? 'Estrategias de Comunicación' : 'Communication Strategies'; ?></h3>
                            <ul class="sd-check-list" style="margin:0;">
                                <?php foreach ($insights['strategies'] as $strat): ?>
                                    <li><?php echo Security::e((string)$strat); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <div class="card">
                            <h3><?php echo $isEs ? 'Rituales Semanales Sugeridos' : 'Suggested Weekly Rituals'; ?></h3>
                            <ul class="sd-check-list" style="margin:0;">
                                <?php foreach ($insights['rituals'] as $rit): ?>
                                    <li><?php echo Security::e((string)$rit); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>
