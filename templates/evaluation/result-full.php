<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app        = App::getInstance();
$lang       = I18n::getInstance()->lang();
$isEs       = $lang === 'es';
$primary    = $result['primary'];
$dimensions = $result['dimensions'] ?? [];
$full       = $primary['full'] ?? [];
$pct        = (int)$primary['percentage'];
$color      = (string)$primary['color_hex'];
$radius     = 68;
$circ       = round(2 * M_PI * $radius, 2);
$offset     = round($circ * (1 - ($pct / 100)), 2);

$showPartner = !empty($test['supports_partner']) && $user !== null;
$showRecs    = !empty($recommendations);
?>
<section class="section eval-section">
    <div class="container results-container">
        <!-- Branded Header (Visible only in Print / PDF) -->
        <div class="print-brand-header">
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="display:inline-flex; width:30px; height:30px; border-radius:8px; background:rgba(255,255,255,0.2); align-items:center; justify-content:center;">
                    <?php echo Icons::svg('sparkles', 16); ?>
                </span>
                <div>
                    <strong><?php echo Security::e((string)$app->config('app.name', 'SelfDiscovery')); ?></strong>
                    <div style="font-size:0.78rem; opacity:0.92;"><?php echo Security::e((string)($test['title'] ?? '')); ?></div>
                </div>
            </div>
            <div class="print-brand-meta">
                <div><?php echo $isEs ? 'Informe Personal Permanente' : 'Permanent Personal Report'; ?></div>
                <div><?php echo Security::e(substr((string)($result['created_at'] ?? gmdate('Y-m-d')), 0, 10)); ?></div>
            </div>
        </div>

        <!-- 1. Hero Summary Card (Horizontal on Desktop) -->
        <div class="card card-featured eval-card" style="margin-bottom: var(--space-6);">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap: var(--space-3); margin-bottom: var(--space-5);">
                <div style="display:flex; align-items:center; gap: var(--space-2); flex-wrap:wrap;">
                    <span class="badge badge-success">
                        <?php echo Icons::svg('check-circle', 13); ?>
                        <span><?php echo $isEs ? 'Informe Completo Permanente' : 'Permanent Complete Report'; ?></span>
                    </span>
                    <?php if (!empty($test['title'])): ?>
                        <span class="caption text-muted"><?php echo Security::e((string)$test['title']); ?></span>
                    <?php endif; ?>
                </div>
                <button type="button" class="btn btn-outline btn-sm no-print" data-print>
                    <?php echo Icons::svg('printer', 15); ?>
                    <span><?php echo $isEs ? 'Imprimir / Guardar PDF' : 'Print / Save PDF'; ?></span>
                </button>
            </div>

            <div class="result-hero-grid">
                <div class="donut-wrap">
                    <svg width="170" height="170" viewBox="0 0 170 170" class="donut-svg" role="img" aria-label="<?php echo Security::e((string)$primary['name'] . ' ' . $pct . '%'); ?>">
                        <circle class="donut-track" cx="85" cy="85" r="<?php echo $radius; ?>" stroke-width="14" fill="none" />
                        <circle cx="85" cy="85" r="<?php echo $radius; ?>" stroke="<?php echo Security::e($color); ?>" stroke-width="14" fill="none" stroke-linecap="round" stroke-dasharray="<?php echo $circ; ?>" stroke-dashoffset="<?php echo $offset; ?>" />
                    </svg>
                    <div class="donut-center">
                        <span class="donut-pct"><?php echo $pct; ?>%</span>
                        <span class="donut-sub"><?php echo $isEs ? 'principal' : 'primary'; ?></span>
                    </div>
                </div>

                <div>
                    <h1 style="margin-bottom: var(--space-2); color: <?php echo Security::e($color); ?>;"><?php echo Security::e((string)$primary['name']); ?></h1>
                    <p class="text-secondary" style="margin-bottom: var(--space-4);"><?php echo Security::e((string)($full['overview'] ?? $primary['teaser'])); ?></p>

                    <?php if (count($dimensions) > 1): ?>
                        <div class="mini-dims-grid">
                            <?php foreach (array_slice($dimensions, 1, 4) as $sd): ?>
                                <div class="mini-dim-card">
                                    <div class="mini-dim-icon" style="color: <?php echo Security::e((string)$sd['color_hex']); ?>;">
                                        <?php echo $sd['icon_svg'] !== '' ? $sd['icon_svg'] : Icons::svg('sparkles', 18); ?>
                                    </div>
                                    <div class="mini-dim-pct"><?php echo (int)$sd['percentage']; ?>%</div>
                                    <div class="mini-dim-label"><?php echo Security::e((string)$sd['short_label']); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 2. Complete Dimension Breakdown (2-Column Grid) -->
        <div class="card" style="margin-bottom: var(--space-6);">
            <h2 style="margin-bottom: var(--space-4);"><?php echo $isEs ? 'Desglose de Todas las Dimensiones' : 'Complete Dimension Breakdown'; ?></h2>
            <div class="dim-bars-grid">
                <?php foreach ($dimensions as $d): ?>
                    <div class="dim-bar-card">
                        <div class="dim-bar-head">
                            <strong><?php echo Security::e((string)$d['name']); ?></strong>
                            <strong style="font-family:var(--font-display); color: <?php echo Security::e((string)$d['color_hex']); ?>;"><?php echo (int)$d['percentage']; ?>%</strong>
                        </div>
                        <div class="eval-progress-track">
                            <div class="eval-progress-fill" style="width: <?php echo (int)$d['percentage']; ?>%; background: <?php echo Security::e((string)$d['color_hex']); ?>;"></div>
                        </div>
                        <p class="body-sm text-secondary" style="margin: var(--space-2) 0 0;"><?php echo Security::e((string)$d['teaser']); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- 3. Strengths, Growth Areas & Recommendations (3-Column Grid) -->
        <?php if (!empty($full['strengths']) || !empty($full['growth_areas']) || !empty($full['recommendations'])): ?>
            <div class="result-insights-grid">
                <?php if (!empty($full['strengths'])): ?>
                    <div class="insight-panel">
                        <h3>
                            <span style="color: var(--success-text); display:inline-flex;"><?php echo Icons::svg('check-circle', 18); ?></span>
                            <span><?php echo $isEs ? 'Fortalezas Clave' : 'Key Strengths'; ?></span>
                        </h3>
                        <ul class="clean-list body-sm">
                            <?php foreach ($full['strengths'] as $s): ?>
                                <li>
                                    <span class="check-icon"><?php echo Icons::svg('check', 15); ?></span>
                                    <span><?php echo Security::e((string)$s); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (!empty($full['growth_areas'])): ?>
                    <div class="insight-panel">
                        <h3>
                            <span style="color: var(--brand-secondary); display:inline-flex;"><?php echo Icons::svg('info', 18); ?></span>
                            <span><?php echo $isEs ? 'Aspectos a Desarrollar' : 'Growth Areas'; ?></span>
                        </h3>
                        <ul class="clean-list body-sm">
                            <?php foreach ($full['growth_areas'] as $g): ?>
                                <li>
                                    <span class="check-icon" style="color: var(--brand-secondary);"><?php echo Icons::svg('info', 15); ?></span>
                                    <span><?php echo Security::e((string)$g); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (!empty($full['recommendations'])): ?>
                    <div class="insight-panel">
                        <h3>
                            <span style="color: var(--brand-primary); display:inline-flex;"><?php echo Icons::svg('sparkles', 18); ?></span>
                            <span><?php echo $isEs ? 'Recomendaciones Prácticas' : 'Actionable Recommendations'; ?></span>
                        </h3>
                        <ul class="clean-list body-sm">
                            <?php foreach ($full['recommendations'] as $r): ?>
                                <li>
                                    <span class="check-icon" style="color: var(--brand-primary);"><?php echo Icons::svg('arrow-right', 15); ?></span>
                                    <span><?php echo Security::e((string)$r); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- 4. Daily Practice (4-Column Grid on Desktop) -->
        <?php if (!empty($dailyTasks)): ?>
            <?php
            $catLabels = $isEs
                ? ['morning' => 'Mañanas', 'hard_week' => 'Semana difícil', 'everyday' => 'Día a día', 'connection' => 'Conexión profunda']
                : ['morning' => 'Mornings', 'hard_week' => 'Hard Week', 'everyday' => 'Everyday', 'connection' => 'Deep Connection'];
            ?>
            <div class="card" style="margin-top: var(--space-6);">
                <h2 style="margin-bottom: var(--space-1);"><?php echo $isEs ? 'Práctica Diaria Recomendada' : 'Recommended Daily Practice'; ?></h2>
                <p class="body-sm text-secondary" style="margin-bottom: 0;"><?php echo $isEs ? 'Acciones concretas organizadas por momento.' : 'Concrete habits organized by context.'; ?></p>
                <div class="result-practice-grid">
                    <?php foreach ($dailyTasks as $cat => $items): ?>
                        <div class="dim-bar-card">
                            <div style="font-family:var(--font-display); font-weight: 700; font-size: 0.95rem; margin-bottom: var(--space-2); color:var(--text-primary);"><?php echo Security::e($catLabels[$cat] ?? ucfirst((string)$cat)); ?></div>
                            <ul class="clean-list body-sm">
                                <?php foreach ($items as $taskText): ?>
                                    <li>
                                        <span class="check-icon"><?php echo Icons::svg('check', 14); ?></span>
                                        <span><?php echo Security::e((string)$taskText); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- 5. Bottom Grid: Partner Invite + Recommended Tests Side-by-Side -->
        <?php if ($showPartner || $showRecs): ?>
            <div class="result-bottom-grid <?php echo ($showPartner && $showRecs) ? 'has-two' : ''; ?> no-print">
                <?php if ($showPartner): ?>
                    <div class="card">
                        <h3><?php echo $isEs ? '¿Quieres compararlo con tu pareja?' : 'Compare with Your Partner'; ?></h3>
                        <p class="body-sm text-secondary"><?php echo $isEs
                            ? 'Envía un enlace privado de invitación. Tus resultados individuales siguen siendo privados; la compatibilidad se genera solo cuando ambos aceptan.'
                            : 'Send a private invitation link. Your individual report remains private; compatibility is generated only after mutual consent.'; ?></p>
                        <form method="post" action="<?php echo Security::e($app->url('/partner/invite', $lang)); ?>" style="display:flex; gap: var(--space-2); flex-wrap:wrap;">
                            <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                            <input type="hidden" name="result_token" value="<?php echo Security::e((string)$result['result_token']); ?>">
                            <input class="form-input" style="flex:1; min-width:200px;" type="email" name="partner_email" placeholder="<?php echo $isEs ? 'Email de tu pareja (opcional)' : 'Partner email (optional)'; ?>">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <?php echo Icons::svg('users', 14); ?>
                                <span><?php echo $isEs ? 'Crear Invitación' : 'Create Invite Link'; ?></span>
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

                <?php if ($showRecs): ?>
                    <div class="card">
                        <h3><?php echo $isEs ? 'Evaluaciones Recomendadas para Ti' : 'Recommended Next Assessments'; ?></h3>
                        <div style="display:flex; flex-direction:column; gap: var(--space-3);">
                            <?php foreach ($recommendations as $rec): ?>
                                <a class="offer-card" href="<?php echo Security::e($app->url('/tests/' . $rec['slug'], $lang)); ?>" style="color:inherit; text-decoration:none; padding: var(--space-4);">
                                    <div>
                                        <strong style="display:block; color:var(--text-primary);"><?php echo Security::e((string)$rec['title']); ?></strong>
                                        <span class="body-sm text-secondary"><?php echo Security::e((string)$rec['reason']); ?></span>
                                    </div>
                                    <?php echo Icons::svg('arrow-right', 16); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="print-brand-footer">
            <?php echo Security::e((string)($test['disclaimer_text'] ?: ($isEs
                ? 'Esta evaluación tiene fines orientativos y de autoconocimiento; no constituye un diagnóstico médico ni psicológico.'
                : 'This assessment is intended for self-reflection and informational purposes; it is not a medical or psychological diagnosis.'))); ?>
        </div>
    </div>
</section>
