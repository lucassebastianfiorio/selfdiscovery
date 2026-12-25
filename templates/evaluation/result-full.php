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
$rich       = is_array($result['full_report'] ?? null) ? $result['full_report'] : null;
$profile    = $rich['profile'] ?? null;
$deepDims   = $rich['dimensions'] ?? [];
$combos     = $rich['combinations'] ?? [];
$strengths  = $rich['strengths'] ?? ($full['strengths'] ?? []);
$frictions  = $rich['frictions'] ?? [];
$guide      = $rich['practical_guide'] ?? null;
$plan7      = $rich['seven_day_plan'] ?? [];
$manual     = $rich['personal_manual'] ?? null;
$methodNote = (string)($rich['methodology_note'] ?? '');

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

        <!-- A. Profile Cover & Executive Summary -->
        <div class="card card-featured eval-card report-section" style="margin-bottom: var(--space-6);">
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
                <div style="display:flex; gap: var(--space-2); flex-wrap:wrap;" class="no-print">
                    <?php if ($manual !== null): ?>
                        <button type="button" class="btn btn-ghost btn-sm" data-print-manual>
                            <?php echo Icons::svg('file-text', 15); ?>
                            <span><?php echo $isEs ? 'Imprimir Manual Personal' : 'Print Personal Guide'; ?></span>
                        </button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-outline btn-sm" data-print>
                        <?php echo Icons::svg('printer', 15); ?>
                        <span><?php echo $isEs ? 'Imprimir / Guardar PDF' : 'Print / Save PDF'; ?></span>
                    </button>
                </div>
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
                    <h1 style="margin-bottom: var(--space-2); color: <?php echo Security::e($color); ?>;">
                        <?php echo Security::e((string)($profile['name'] ?? $primary['name'])); ?>
                    </h1>
                    <?php if (!empty($profile['name']) && $profile['name'] !== $primary['name']): ?>
                        <div class="caption text-muted" style="margin-bottom: var(--space-2);">
                            <?php echo $isEs ? 'Dimensión predominante:' : 'Predominant dimension:'; ?>
                            <strong style="color:var(--text-primary);"><?php echo Security::e((string)$primary['name']); ?></strong> (<?php echo $pct; ?>%)
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($result['wing']) || !empty($primary['center'])): ?>
                        <div style="display:flex; align-items:center; gap: var(--space-2); flex-wrap:wrap; margin-bottom: var(--space-3);">
                            <?php if (!empty($result['wing'])): ?>
                                <span class="badge" style="margin:0;">
                                    <?php echo Icons::svg('compass', 13); ?>
                                    <span><?php echo $isEs ? 'Ala dominante:' : 'Dominant wing:'; ?> <strong><?php echo Security::e((string)$result['wing']['notation']); ?></strong> &middot; <?php echo Security::e((string)$result['wing']['name']); ?> (<?php echo (int)$result['wing']['percentage']; ?>%)</span>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($primary['center'])): ?>
                                <span class="badge badge-info" style="margin:0;">
                                    <span><?php echo $isEs ? 'Centro:' : 'Center:'; ?> <?php echo Security::e((string)$primary['center']); ?></span>
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <p class="text-secondary" style="margin-bottom: var(--space-3);"><?php echo Security::e((string)($profile['description'] ?? $full['overview'] ?? $primary['teaser'])); ?></p>

                    <?php if (!empty($profile['traits'])): ?>
                        <ul class="clean-list body-sm" style="margin-bottom: var(--space-4);">
                            <?php foreach ($profile['traits'] as $tr): ?>
                                <li><span class="check-icon"><?php echo Icons::svg('check', 14); ?></span><span><?php echo Security::e((string)$tr); ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if (count($dimensions) > 1): ?>
                        <div class="mini-dims-grid">
                            <?php foreach (array_slice($dimensions, 1, 4) as $sd): ?>
                                <div class="mini-dim-card">
                                    <div class="mini-dim-icon" style="color: <?php echo Security::e((string)$sd['color_hex']); ?>;">
                                        <?php echo $sd['icon_svg'] !== '' ? $sd['icon_svg'] : Icons::svg('sparkles', 18); ?>
                                    </div>
                                    <div class="mini-dim-pct"><?php echo (int)$sd['percentage']; ?>%</div>
                                    <div class="mini-dim-label"><?php echo Security::e((string)$sd['name']); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- B. Complete Dimension Map + Methodological Note -->
        <div class="card report-section" style="margin-bottom: var(--space-6);">
            <h2 style="margin-bottom: var(--space-3);"><?php echo $isEs ? 'Mapa Completo de Dimensiones' : 'Complete Dimension Map'; ?></h2>
            <div class="dim-bars-grid">
                <?php $mapSource = !empty($deepDims) ? $deepDims : $dimensions; ?>
                <?php foreach ($mapSource as $d): ?>
                    <div class="dim-bar-card">
                        <div class="dim-bar-head">
                            <strong><?php echo Security::e((string)$d['name']); ?></strong>
                            <span>
                                <strong style="font-family:var(--font-display); color: <?php echo Security::e((string)$d['color_hex']); ?>;"><?php echo (int)$d['percentage']; ?>%</strong>
                                <?php if (!empty($d['level_label'])): ?>
                                    <span class="badge badge-muted" style="margin-left:6px;"><?php echo Security::e((string)$d['level_label']); ?></span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="eval-progress-track">
                            <div class="eval-progress-fill" style="width: <?php echo (int)$d['percentage']; ?>%; background: <?php echo Security::e((string)$d['color_hex']); ?>;"></div>
                        </div>
                        <p class="body-sm text-secondary" style="margin: var(--space-2) 0 0;"><?php echo Security::e((string)($d['band_title'] ?? $d['teaser'] ?? '')); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ($methodNote !== ''): ?>
                <div class="caption text-muted" style="margin-top: var(--space-4); padding-top: var(--space-3); border-top: 1px dashed var(--border);">
                    <?php echo Security::e($methodNote); ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- C. Deep Analysis by Dimension (band-matched, ordered by relevance) -->
        <?php if (!empty($deepDims)): ?>
            <div class="card report-section" style="margin-bottom: var(--space-6);">
                <h2 style="margin-bottom: var(--space-4);"><?php echo $isEs ? 'Análisis Profundo por Dimensión' : 'Deep Analysis by Dimension'; ?></h2>
                <div class="deep-dims-stack">
                    <?php foreach ($deepDims as $dd): ?>
                        <article class="dim-bar-card report-keep-together" style="border-left: 4px solid <?php echo Security::e((string)$dd['color_hex']); ?>;">
                            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom: var(--space-2);">
                                <div>
                                    <span class="caption text-muted"><?php echo Security::e((string)$dd['relevance_label']); ?></span>
                                    <h3 style="margin:2px 0 0;"><?php echo Security::e((string)$dd['name']); ?></h3>
                                </div>
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <span class="badge badge-muted" style="margin:0;"><?php echo Security::e((string)$dd['level_label']); ?></span>
                                    <strong style="font-family:var(--font-display); font-size:1.2rem; color:<?php echo Security::e((string)$dd['color_hex']); ?>;"><?php echo (int)$dd['percentage']; ?>%</strong>
                                </div>
                            </div>
                            <p class="body-sm text-secondary" style="margin: 0 0 var(--space-3);"><?php echo Security::e((string)$dd['meaning']); ?></p>

                            <?php if (!empty($dd['daily_examples'])): ?>
                                <div class="body-sm" style="margin-bottom: var(--space-2);">
                                    <strong><?php echo $isEs ? 'Cómo puede manifestarse en el día a día:' : 'How this can show up day to day:'; ?></strong>
                                    <ul class="clean-list" style="margin-top:4px;">
                                        <?php foreach ($dd['daily_examples'] as $ex): ?>
                                            <li><span class="check-icon" style="color:var(--brand-accent);">&bull;</span><span class="text-secondary"><?php echo Security::e((string)$ex); ?></span></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($dd['recommendations'])): ?>
                                <div class="body-sm" style="margin-top: var(--space-2); padding-top: var(--space-2); border-top: 1px dashed var(--border);">
                                    <strong><?php echo $isEs ? 'Ajuste sugerido:' : 'Suggested adjustment:'; ?></strong>
                                    <span class="text-secondary"><?php echo Security::e((string)$dd['recommendations'][0]); ?></span>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- D. How Your Dimensions Combine -->
        <?php if (!empty($combos)): ?>
            <div class="card report-section" style="margin-bottom: var(--space-6);">
                <h2 style="margin-bottom: var(--space-4);"><?php echo $isEs ? 'Cómo se Combinan tus Dimensiones' : 'How Your Dimensions Interact'; ?></h2>
                <div class="dim-bars-grid">
                    <?php foreach ($combos as $cb): ?>
                        <article class="dim-bar-card report-keep-together">
                            <div style="display:flex; gap:6px; flex-wrap:wrap; margin-bottom: var(--space-2);">
                                <span class="badge" style="margin:0;"><?php echo Security::e((string)$cb['dim_a_name']); ?> <?php echo (int)$cb['dim_a_pct']; ?>%</span>
                                <span class="badge badge-info" style="margin:0;"><?php echo Security::e((string)$cb['dim_b_name']); ?> <?php echo (int)$cb['dim_b_pct']; ?>%</span>
                            </div>
                            <h3 style="margin:0 0 var(--space-2); font-size:1.05rem;"><?php echo Security::e((string)$cb['title']); ?></h3>
                            <p class="body-sm text-secondary" style="margin:0 0 var(--space-3);"><?php echo Security::e((string)$cb['interpretation']); ?></p>
                            <?php if (!empty($cb['recommendations'][0])): ?>
                                <div class="caption" style="color:var(--brand-primary); font-weight:600;">
                                    <?php echo $isEs ? 'Clave práctica: ' : 'Practical key: '; ?>
                                    <span class="text-secondary" style="font-weight:400;"><?php echo Security::e((string)$cb['recommendations'][0]); ?></span>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- E & F. Personalized Strengths + Potential Friction Points -->
        <div class="free-summary-grid report-section" style="margin-bottom: var(--space-6);">
            <?php if (!empty($strengths)): ?>
                <div class="card report-keep-together">
                    <h2 style="margin-bottom: var(--space-3); display:flex; align-items:center; gap:8px;">
                        <span style="color: var(--success-text); display:inline-flex;"><?php echo Icons::svg('check-circle', 20); ?></span>
                        <span><?php echo $isEs ? 'Tus Fortalezas Clave' : 'Your Key Strengths'; ?></span>
                    </h2>
                    <ul class="clean-list body-sm">
                        <?php foreach ($strengths as $s): ?>
                            <li>
                                <span class="check-icon"><?php echo Icons::svg('check', 15); ?></span>
                                <span><?php echo Security::e((string)$s); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($frictions)): ?>
                <div class="card report-keep-together">
                    <h2 style="margin-bottom: var(--space-3); display:flex; align-items:center; gap:8px;">
                        <span style="color: var(--warning-text); display:inline-flex;"><?php echo Icons::svg('alert-circle', 20); ?></span>
                        <span><?php echo $isEs ? 'Posibles Puntos de Fricción' : 'Potential Friction Points'; ?></span>
                    </h2>
                    <div style="display:flex; flex-direction:column; gap: var(--space-3);">
                        <?php foreach ($frictions as $fr): ?>
                            <div style="padding-bottom: var(--space-3); border-bottom: 1px dashed var(--border);">
                                <strong style="display:block; margin-bottom:4px; color:var(--text-primary);"><?php echo Security::e((string)$fr['what']); ?></strong>
                                <div class="caption text-muted" style="margin-bottom:4px;"><?php echo Security::e((string)$fr['why']); ?></div>
                                <div class="body-sm text-secondary"><strong><?php echo $isEs ? 'Cómo prevenirlo:' : 'How to prevent it:'; ?></strong> <?php echo Security::e((string)$fr['prevention']); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- G. Practical Guide -->
        <?php if ($guide !== null): ?>
            <div class="card report-section report-keep-together" style="margin-bottom: var(--space-6);">
                <h2 style="margin-bottom: var(--space-4);"><?php echo $isEs ? 'Guía Práctica para tu Día a Día' : 'Practical Everyday Guide'; ?></h2>
                <div class="result-insights-grid" style="margin-top:0;">
                    <div class="insight-panel">
                        <h3><?php echo $isEs ? 'Qué necesitas para estar cómodo/a' : 'What helps you feel grounded'; ?></h3>
                        <ul class="clean-list body-sm">
                            <?php foreach (($guide['what_you_need'] ?? []) as $item): ?>
                                <li><span class="check-icon"><?php echo Icons::svg('check', 14); ?></span><span><?php echo Security::e((string)$item); ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="insight-panel">
                        <h3><?php echo $isEs ? 'Qué conviene conversar de antemano' : 'What to align on upfront'; ?></h3>
                        <ul class="clean-list body-sm">
                            <?php foreach (($guide['discuss_upfront'] ?? []) as $item): ?>
                                <li><span class="check-icon" style="color:var(--brand-secondary);"><?php echo Icons::svg('info', 14); ?></span><span><?php echo Security::e((string)$item); ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="insight-panel">
                        <h3><?php echo $isEs ? 'Acuerdos recomendados' : 'Helpful agreements'; ?></h3>
                        <ul class="clean-list body-sm">
                            <?php foreach (($guide['helpful_agreements'] ?? []) as $item): ?>
                                <li><span class="check-icon" style="color:var(--brand-primary);"><?php echo Icons::svg('arrow-right', 14); ?></span><span><?php echo Security::e((string)$item); ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- H. Personalized 7-Day Action Plan -->
        <?php if (!empty($plan7)): ?>
            <div class="card report-section print-page-break" style="margin-bottom: var(--space-6);">
                <h2 style="margin-bottom: var(--space-1);"><?php echo $isEs ? 'Tu Plan de Mejora de 7 Días' : 'Your Personalized 7-Day Action Plan'; ?></h2>
                <p class="body-sm text-secondary" style="margin-bottom: var(--space-4);"><?php echo $isEs
                    ? 'Actividades breves y concretas priorizadas según tus dimensiones y posibles puntos de fricción.'
                    : 'Short, concrete daily exercises prioritized around your dimensions and potential friction points.'; ?></p>
                <div class="plan-7-grid">
                    <?php foreach ($plan7 as $d): ?>
                        <article class="dim-bar-card report-keep-together">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: var(--space-2);">
                                <span class="badge" style="margin:0;"><?php echo $isEs ? 'Día ' . (int)$d['day'] : 'Day ' . (int)$d['day']; ?></span>
                                <span class="caption text-muted">~<?php echo (int)$d['est_minutes']; ?> min</span>
                            </div>
                            <h3 style="margin:0 0 6px; font-size:0.98rem;"><?php echo Security::e((string)$d['goal']); ?></h3>
                            <p class="body-sm text-secondary" style="margin:0 0 8px;"><?php echo Security::e((string)$d['activity']); ?></p>
                            <div class="caption text-muted" style="margin-bottom:4px;"><strong><?php echo $isEs ? 'Qué observar:' : 'What to notice:'; ?></strong> <?php echo Security::e((string)$d['observe']); ?></div>
                            <div class="caption" style="color:var(--brand-primary);"><strong><?php echo $isEs ? 'Reflexión:' : 'Reflection:'; ?></strong> <?php echo Security::e((string)$d['reflection']); ?></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- I. Personal Manual (First-person, private by default, printable standalone) -->
        <?php if ($manual !== null): ?>
            <div class="card card-featured report-section personal-manual-card print-page-break" id="personal-manual" style="margin-bottom: var(--space-6);">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap: var(--space-3); margin-bottom: var(--space-4);">
                    <div>
                        <span class="badge badge-info" style="margin-bottom: var(--space-2);">
                            <?php echo Icons::svg('user', 13); ?>
                            <span><?php echo $isEs ? 'Manual Personal · Privado por defecto' : 'Personal Guide · Private by default'; ?></span>
                        </span>
                        <h2 style="margin:0 0 4px;"><?php echo Security::e((string)$manual['title']); ?></h2>
                        <p class="body-sm text-secondary" style="margin:0;"><?php echo Security::e((string)$manual['subtitle']); ?></p>
                    </div>
                    <button type="button" class="btn btn-outline btn-sm no-print" data-print-manual>
                        <?php echo Icons::svg('printer', 15); ?>
                        <span><?php echo $isEs ? 'Imprimir solo este manual' : 'Print this guide only'; ?></span>
                    </button>
                </div>
                <div class="dim-bars-grid">
                    <?php foreach (($manual['items'] ?? []) as $mi): ?>
                        <div class="dim-bar-card report-keep-together">
                            <div class="caption" style="color:var(--brand-primary); font-weight:700; margin-bottom:4px;"><?php echo Security::e((string)$mi['label']); ?></div>
                            <p class="body-sm text-secondary" style="margin:0;"><?php echo Security::e((string)$mi['text']); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Optional Daily Practice Tasks (e.g. Love Language curated tasks) -->
        <?php if (!empty($dailyTasks)): ?>
            <?php
            $catLabels = $isEs
                ? ['morning' => 'Mañanas', 'hard_week' => 'Semana difícil', 'everyday' => 'Día a día', 'connection' => 'Conexión profunda']
                : ['morning' => 'Mornings', 'hard_week' => 'Hard Week', 'everyday' => 'Everyday', 'connection' => 'Deep Connection'];
            ?>
            <div class="card report-section" style="margin-bottom: var(--space-6);">
                <h2 style="margin-bottom: var(--space-1);"><?php echo $isEs ? 'Práctica Diaria Complementaria' : 'Additional Daily Practice'; ?></h2>
                <div class="result-practice-grid">
                    <?php foreach ($dailyTasks as $cat => $items): ?>
                        <div class="dim-bar-card report-keep-together">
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

        <!-- Bottom Grid: Partner Invite + Recommended Tests Side-by-Side -->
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
