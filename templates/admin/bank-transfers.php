<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app  = App::getInstance();
$lang = I18n::getInstance()->lang();
$isEs = $lang === 'es';
?>
<div class="admin-page-head">
    <div>
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?php echo Security::e($app->url('/admin', $lang)); ?>">Admin</a>
            <span class="sep">/</span>
            <span><?php echo $isEs ? 'Transferencias Bancarias' : 'Bank Transfers'; ?></span>
        </nav>
        <h1>
            <?php echo $isEs ? 'Pagos por Transferencia Bancaria' : 'Bank Transfer Payments'; ?>
            <?php if ($pendingCount > 0): ?>
                <span class="badge badge-warning" style="vertical-align: middle; margin-left: 8px;"><?php echo (int)$pendingCount; ?> <?php echo $isEs ? 'pendientes' : 'pending'; ?></span>
            <?php endif; ?>
        </h1>
        <p class="body-sm text-secondary" style="margin:0;">
            <?php echo $isEs ? 'Revisa comprobantes adjuntos, aprueba para activar derechos de acceso o rechaza con motivo.' : 'Review uploaded receipts, approve to activate entitlements, or reject with a reason.'; ?>
        </p>
    </div>
    <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/admin/settings?section=bank_transfer', $lang)); ?>">
        <?php echo Icons::svg('settings', 15); ?>
        <span><?php echo $isEs ? 'Configurar Datos Bancarios' : 'Bank Settings'; ?></span>
    </a>
</div>

<div class="card" style="margin-bottom: var(--space-5);">
    <form method="get" action="<?php echo Security::e($app->url('/admin/bank-transfers', $lang)); ?>" style="display:flex; gap: var(--space-3); flex-wrap:wrap; align-items:flex-end;">
        <div style="flex:1; min-width:220px;">
            <label class="form-label" for="q"><?php echo $isEs ? 'Buscar' : 'Search'; ?></label>
            <input class="form-input" id="q" name="q" value="<?php echo Security::e((string)$q); ?>" placeholder="<?php echo $isEs ? 'Orden, email, titular o referencia...' : 'Order, email, payer or reference...'; ?>">
        </div>
        <div>
            <label class="form-label" for="status"><?php echo $isEs ? 'Estado' : 'Status'; ?></label>
            <select class="form-input" id="status" name="status">
                <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>><?php echo $isEs ? 'Pendientes' : 'Pending'; ?></option>
                <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>><?php echo $isEs ? 'Aprobadas' : 'Approved'; ?></option>
                <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>><?php echo $isEs ? 'Rechazadas' : 'Rejected'; ?></option>
                <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>><?php echo $isEs ? 'Todas' : 'All'; ?></option>
            </select>
        </div>
        <div>
            <label class="form-label" for="per_page"><?php echo $isEs ? 'Por página' : 'Per page'; ?></label>
            <select class="form-input" id="per_page" name="per_page" data-auto-submit>
                <?php foreach ([10, 20, 25, 50, 100] as $pp): ?>
                    <option value="<?php echo $pp; ?>" <?php echo (int)($perPage ?? 20) === $pp ? 'selected' : ''; ?>><?php echo $pp; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm"><?php echo $isEs ? 'Filtrar' : 'Filter'; ?></button>
    </form>
</div>

<?php if (empty($transfers)): ?>
    <div class="card empty-state">
        <p style="margin:0;"><?php echo $isEs ? 'No hay solicitudes de transferencia para este filtro.' : 'No bank transfer requests match this filter.'; ?></p>
    </div>
<?php else: ?>
    <div style="display:flex; flex-direction:column; gap: var(--space-4);">
        <?php foreach ($transfers as $t): ?>
            <?php
            $snap = !empty($t['product_snapshot_json']) ? (json_decode((string)$t['product_snapshot_json'], true) ?: []) : [];
            $prodName = $isEs ? ($snap['name_es'] ?? $snap['slug'] ?? '—') : ($snap['name_en'] ?? $snap['slug'] ?? '—');
            $st = (string)$t['status'];
            $stBadge = $st === 'approved' ? 'badge-success' : ($st === 'rejected' ? 'badge-error' : 'badge-warning');
            $receiptUrl = $app->url('/admin/bank-transfers/' . $t['id'] . '/receipt', $lang);
            ?>
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap: var(--space-3); margin-bottom: var(--space-4);">
                    <div>
                        <div style="display:flex; align-items:center; gap: var(--space-2); flex-wrap:wrap;">
                            <strong><?php echo Security::e((string)$t['order_number']); ?></strong>
                            <span class="badge <?php echo $stBadge; ?>" style="margin:0;"><?php echo Security::e(strtoupper($st)); ?></span>
                            <span class="caption text-muted"><?php echo Security::e((string)$t['created_at']); ?> UTC</span>
                        </div>
                        <div class="body-sm text-secondary" style="margin-top:4px;">
                            <strong><?php echo Security::e((string)$prodName); ?></strong> &middot;
                            <a href="<?php echo Security::e($app->url('/admin/users/' . $t['user_id'], $lang)); ?>"><?php echo Security::e((string)$t['user_email']); ?></a>
                            (<?php echo Security::e(trim((string)$t['first_name'] . ' ' . (string)$t['last_name'])); ?>)
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-family:var(--font-display); font-size:1.35rem; font-weight:800; color: var(--brand-primary);">
                            <?php echo number_format((float)$t['amount'], 2); ?> <?php echo Security::e((string)$t['currency']); ?>
                        </div>
                        <a class="btn btn-outline btn-sm" href="<?php echo Security::e($receiptUrl); ?>" target="_blank" rel="noopener">
                            <?php echo Icons::svg('file-text', 14); ?>
                            <span><?php echo $isEs ? 'Ver Comprobante' : 'View Receipt'; ?></span>
                        </a>
                    </div>
                </div>

                <div style="display:flex; gap: var(--space-5); flex-wrap:wrap; padding: var(--space-3); background: var(--surface-secondary); border-radius: var(--radius-md); margin-bottom: var(--space-4);" class="body-sm">
                    <div><span class="text-muted"><?php echo $isEs ? 'Referencia:' : 'Reference:'; ?></span> <code><?php echo Security::e((string)$t['reference_code']); ?></code></div>
                    <div><span class="text-muted"><?php echo $isEs ? 'Titular:' : 'Payer:'; ?></span> <strong><?php echo Security::e((string)$t['payer_name']); ?></strong></div>
                    <div><span class="text-muted"><?php echo $isEs ? 'Fecha transferencia:' : 'Transfer date:'; ?></span> <?php echo Security::e((string)($t['transfer_date'] ?? '—')); ?></div>
                    <?php if (!empty($t['reviewer_email'])): ?>
                        <div><span class="text-muted"><?php echo $isEs ? 'Revisado por:' : 'Reviewed by:'; ?></span> <?php echo Security::e((string)$t['reviewer_email']); ?> (<?php echo Security::e((string)$t['reviewed_at']); ?>)</div>
                    <?php endif; ?>
                </div>

                <?php if ($st === 'pending'): ?>
                    <div class="admin-grid-2">
                        <form method="post" action="<?php echo Security::e($app->url('/admin/bank-transfers/' . $t['id'] . '/approve', $lang)); ?>" data-confirm="<?php echo Security::e($isEs ? '¿Aprobar esta transferencia y activar el acceso del usuario?' : 'Approve this bank transfer and activate user access?'); ?>">
                            <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                            <div class="form-field">
                                <label class="form-label"><?php echo $isEs ? 'Observaciones internas (opcional)' : 'Admin notes (optional)'; ?></label>
                                <input class="form-input" name="admin_notes" placeholder="<?php echo $isEs ? 'Ej. Acreditado en cuenta...' : 'e.g. Verified on statement...'; ?>">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <?php echo Icons::svg('check-circle', 15); ?>
                                <span><?php echo $isEs ? 'Aprobar y Activar Acceso' : 'Approve & Activate Access'; ?></span>
                            </button>
                        </form>

                        <form method="post" action="<?php echo Security::e($app->url('/admin/bank-transfers/' . $t['id'] . '/reject', $lang)); ?>" data-confirm="<?php echo Security::e($isEs ? '¿Rechazar esta transferencia y notificar al usuario?' : 'Reject this bank transfer and notify the user?'); ?>">
                            <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                            <div class="form-field">
                                <label class="form-label"><?php echo $isEs ? 'Motivo de rechazo (visible para el usuario)' : 'Rejection reason (sent to user)'; ?></label>
                                <input class="form-input" name="rejection_reason" required placeholder="<?php echo $isEs ? 'Ej. Monto incorrecto o comprobante ilegible' : 'e.g. Amount mismatch or unreadable receipt'; ?>">
                            </div>
                            <button type="submit" class="btn btn-destructive btn-sm">
                                <?php echo Icons::svg('x', 15); ?>
                                <span><?php echo $isEs ? 'Rechazar Pago' : 'Reject Payment'; ?></span>
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <?php if (!empty($t['rejection_reason'])): ?>
                        <div class="body-sm" style="color: var(--error-text);"><strong><?php echo $isEs ? 'Motivo de rechazo:' : 'Rejection reason:'; ?></strong> <?php echo Security::e((string)$t['rejection_reason']); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($t['admin_notes'])): ?>
                        <div class="body-sm text-secondary"><strong><?php echo $isEs ? 'Observaciones:' : 'Notes:'; ?></strong> <?php echo Security::e((string)$t['admin_notes']); ?></div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination-bar">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <a class="btn btn-sm <?php echo $p === $page ? 'btn-primary' : 'btn-outline'; ?>"
                   href="<?php echo Security::e($app->url('/admin/bank-transfers?status=' . urlencode((string)$status) . '&q=' . urlencode((string)$q) . '&per_page=' . (int)($perPage ?? 20) . '&page=' . $p, $lang)); ?>">
                    <?php echo $p; ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

