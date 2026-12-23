<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app  = App::getInstance();
$lang = I18n::getInstance()->lang();
$isEs = $lang === 'es';
$eventsList = [
    'test_viewed', 'modality_selected', 'short_started', 'short_completed',
    'free_result_viewed', 'full_offer_viewed', 'full_started', 'full_completed',
    'checkout_started', 'payment_completed', 'free_result_shared',
    'partner_invited', 'partner_completed', 'recommended_test_clicked',
];
?>
<div class="admin-page-head">
    <div>
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?php echo Security::e($app->url('/admin', $lang)); ?>">Admin</a>
            <span class="sep">/</span>
            <span><?php echo $isEs ? 'Analítica' : 'Analytics'; ?></span>
        </nav>
        <h1><?php echo $isEs ? 'Analítica Comercial y Embudo Freemium' : 'Commercial Analytics & Freemium Funnel'; ?></h1>
        <p class="body-sm text-secondary" style="margin:0;"><?php echo $isEs ? 'Ingresos separados por moneda (sin conversión automática) y conversión SHORT → FULL.' : 'Separated multi-currency revenue (no cross-currency conversion) and SHORT → FULL conversion funnel.'; ?></p>
    </div>
    <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/admin/analytics/csv?days=' . (int)$days, $lang)); ?>">
        <?php echo Icons::svg('download', 15); ?>
        <span><?php echo $isEs ? 'Exportar CSV' : 'Export CSV'; ?></span>
    </a>
</div>

<div class="card" style="margin-bottom: var(--space-5);">
    <form method="get" action="<?php echo Security::e($app->url('/admin/analytics', $lang)); ?>" style="display:flex; gap: var(--space-3); flex-wrap:wrap; align-items:flex-end;">
        <div>
            <label class="form-label" for="days"><?php echo $isEs ? 'Período' : 'Period'; ?></label>
            <select class="form-input" id="days" name="days">
                <option value="7" <?php echo $days === 7 ? 'selected' : ''; ?>><?php echo $isEs ? 'Últimos 7 días' : 'Last 7 days'; ?></option>
                <option value="30" <?php echo $days === 30 ? 'selected' : ''; ?>><?php echo $isEs ? 'Últimos 30 días' : 'Last 30 days'; ?></option>
                <option value="90" <?php echo $days === 90 ? 'selected' : ''; ?>><?php echo $isEs ? 'Últimos 90 días' : 'Last 90 days'; ?></option>
            </select>
        </div>
        <div>
            <label class="form-label" for="test_id">Test</label>
            <select class="form-input" id="test_id" name="test_id">
                <option value="0"><?php echo $isEs ? 'Todos los tests' : 'All Tests'; ?></option>
                <?php foreach ($tests as $t): ?>
                    <option value="<?php echo (int)$t['id']; ?>" <?php echo $testId === (int)$t['id'] ? 'selected' : ''; ?>><?php echo Security::e((string)$t['slug']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label" for="currency"><?php echo $isEs ? 'Moneda' : 'Currency'; ?></label>
            <select class="form-input" id="currency" name="currency">
                <option value="ALL" <?php echo ($currency ?? 'ALL') === 'ALL' ? 'selected' : ''; ?>><?php echo $isEs ? 'Todas (Separadas)' : 'All (Separated)'; ?></option>
                <option value="USD" <?php echo ($currency ?? '') === 'USD' ? 'selected' : ''; ?>>USD</option>
                <option value="ARS" <?php echo ($currency ?? '') === 'ARS' ? 'selected' : ''; ?>>ARS</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm"><?php echo $isEs ? 'Filtrar' : 'Apply Filters'; ?></button>
    </form>
</div>

<div class="kpi-grid">
    <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Inicios SHORT' : 'SHORT Started'; ?></div><div class="kpi-val"><?php echo (int)$commercial['short_started']; ?></div></div>
    <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Fin SHORT' : 'SHORT Completed'; ?></div><div class="kpi-val"><?php echo (int)$commercial['short_completed']; ?></div></div>
    <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Inicios FULL' : 'FULL Started'; ?></div><div class="kpi-val"><?php echo (int)$commercial['full_started']; ?></div></div>
    <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Conv. SHORT → FULL' : 'SHORT → FULL Conv.'; ?></div><div class="kpi-val" style="color: var(--brand-primary);"><?php echo number_format((float)$commercial['short_to_full_rate'], 1); ?>%</div></div>
    <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Ventas' : 'Sales'; ?></div><div class="kpi-val"><?php echo (int)$commercial['total_sales']; ?></div></div>
    <div class="kpi-card"><div class="kpi-label"><?php echo $isEs ? 'Ventas Promo' : 'Promo Sales'; ?></div><div class="kpi-val"><?php echo (int)$commercial['promo_sales']; ?></div></div>
</div>

<div class="card" style="margin-bottom: var(--space-5);">
    <h2><?php echo $isEs ? 'Ingresos Separados por Moneda' : 'Revenue Separated by Currency'; ?></h2>
    <?php if (empty($commercial['by_currency'])): ?>
        <div class="empty-state"><p style="margin:0;"><?php echo $isEs ? 'No hay transacciones pagas en este período.' : 'No paid transactions in this period.'; ?></p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?php echo $isEs ? 'Moneda' : 'Currency'; ?></th>
                        <th><?php echo $isEs ? 'Ventas' : 'Sales'; ?></th>
                        <th><?php echo $isEs ? 'Bruto' : 'Gross Revenue'; ?></th>
                        <th><?php echo $isEs ? 'Reembolsos' : 'Refunds'; ?></th>
                        <th><?php echo $isEs ? 'Neto' : 'Net Revenue'; ?></th>
                        <th><?php echo $isEs ? 'Neto / 100 Inicios' : 'Net / 100 Starters'; ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($commercial['by_currency'] as $c): ?>
                        <tr>
                            <td><span class="badge badge-info"><?php echo Security::e((string)$c['currency']); ?></span></td>
                            <td><?php echo (int)$c['sales_count']; ?></td>
                            <td><?php echo number_format((float)$c['gross_revenue'], 2); ?></td>
                            <td class="text-muted"><?php echo number_format((float)$c['refunded_total'], 2); ?></td>
                            <td><strong><?php echo number_format((float)$c['net_revenue'], 2); ?></strong></td>
                            <td><?php echo number_format((float)$c['rev_per_100'], 2); ?> <?php echo Security::e((string)$c['currency']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card" style="margin-bottom: var(--space-5);">
    <h2><?php echo $isEs ? 'Eventos del Embudo (Minimizados)' : 'Funnel Events (Privacy-Minimized)'; ?></h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th><?php echo $isEs ? 'Evento' : 'Event'; ?></th>
                    <th>Total</th>
                    <th><?php echo $isEs ? 'Sesiones Únicas' : 'Unique Sessions'; ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($eventsList as $ev): ?>
                    <tr>
                        <td><code><?php echo Security::e($ev); ?></code></td>
                        <td><strong><?php echo (int)($summary[$ev]['total'] ?? 0); ?></strong></td>
                        <td><?php echo (int)($summary[$ev]['unique_sessions'] ?? 0); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (!empty($dropoff)): ?>
    <div class="card">
        <h2><?php echo $isEs ? 'Puntos de Abandono por Pregunta' : 'Top Question Dropoff Points'; ?></h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?php echo $isEs ? 'Modalidad' : 'Modality'; ?></th>
                        <th><?php echo $isEs ? 'Pregunta' : 'Question Index'; ?></th>
                        <th><?php echo $isEs ? 'Intentos Abandonados' : 'Abandoned Attempts'; ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dropoff as $d): ?>
                        <tr>
                            <td><code><?php echo Security::e((string)($d['modality_code'] ?? 'short')); ?></code></td>
                            <td>#<?php echo (int)$d['question_index'] + 1; ?></td>
                            <td><strong><?php echo (int)$d['dropped_count']; ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
