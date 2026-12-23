<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app   = App::getInstance();
$lang  = I18n::getInstance()->lang();
$isEs  = $lang === 'es';
$tr    = $transfer ?? null;
$st    = $tr ? (string)$tr['status'] : ($order['status'] === 'paid' ? 'approved' : 'awaiting_receipt');
?>
<section class="section">
    <div class="container">
        <div class="admin-grid-2" style="align-items: start;">
            <!-- Left: Bank Details & Instructions -->
            <div class="card card-featured">
                <span class="badge" style="margin-bottom: var(--space-3);">
                    <?php echo Icons::svg('building', 14); ?>
                    <span><?php echo $isEs ? 'Transferencia Bancaria' : 'Bank Transfer'; ?></span>
                </span>
                <h1><?php echo $isEs ? 'Datos para Transferir' : 'Bank Transfer Details'; ?></h1>
                <p class="body-sm text-secondary"><?php echo Security::e((string)($bankDetails['instructions'] ?? '')); ?></p>

                <div style="background: var(--surface-secondary); border: 1px solid var(--border); border-radius: var(--radius-md); padding: var(--space-4); margin-bottom: var(--space-4);">
                    <div style="display:flex; justify-content:space-between; margin-bottom: var(--space-2);">
                        <span class="text-secondary"><?php echo $isEs ? 'Orden' : 'Order'; ?></span>
                        <strong><?php echo Security::e((string)$order['order_number']); ?></strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-family:var(--font-display); font-size:1.25rem; font-weight:800; padding-top: var(--space-2); border-top: 1px dashed var(--border-strong);">
                        <span><?php echo $isEs ? 'Importe exacto' : 'Exact amount'; ?></span>
                        <span style="color: var(--brand-primary);"><?php echo number_format((float)$order['total_amount'], 2); ?> <?php echo Security::e((string)$order['currency']); ?></span>
                    </div>
                </div>

                <dl style="display:grid; gap: var(--space-3); margin: 0;">
                    <?php if (!empty($bankDetails['bank_name'])): ?>
                        <div style="display:flex; justify-content:space-between; gap: var(--space-3); border-bottom: 1px solid var(--border); padding-bottom: var(--space-2);">
                            <dt class="body-sm text-secondary"><?php echo $isEs ? 'Banco / Entidad' : 'Bank'; ?></dt>
                            <dd class="body-sm" style="margin:0; font-weight:600;"><?php echo Security::e((string)$bankDetails['bank_name']); ?></dd>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($bankDetails['holder'])): ?>
                        <div style="display:flex; justify-content:space-between; gap: var(--space-3); border-bottom: 1px solid var(--border); padding-bottom: var(--space-2);">
                            <dt class="body-sm text-secondary"><?php echo $isEs ? 'Titular' : 'Account Holder'; ?></dt>
                            <dd class="body-sm" style="margin:0; font-weight:600;"><?php echo Security::e((string)$bankDetails['holder']); ?></dd>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($bankDetails['account'])): ?>
                        <div style="display:flex; justify-content:space-between; gap: var(--space-3); border-bottom: 1px solid var(--border); padding-bottom: var(--space-2);">
                            <dt class="body-sm text-secondary">CBU / CVU / IBAN</dt>
                            <dd class="body-sm" style="margin:0; font-weight:700; word-break:break-all;"><code><?php echo Security::e((string)$bankDetails['account']); ?></code></dd>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($bankDetails['alias'])): ?>
                        <div style="display:flex; justify-content:space-between; gap: var(--space-3); border-bottom: 1px solid var(--border); padding-bottom: var(--space-2);">
                            <dt class="body-sm text-secondary">Alias</dt>
                            <dd class="body-sm" style="margin:0; font-weight:700;"><code><?php echo Security::e((string)$bankDetails['alias']); ?></code></dd>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($bankDetails['tax_id'])): ?>
                        <div style="display:flex; justify-content:space-between; gap: var(--space-3); border-bottom: 1px solid var(--border); padding-bottom: var(--space-2);">
                            <dt class="body-sm text-secondary">CUIT / Tax ID</dt>
                            <dd class="body-sm" style="margin:0; font-weight:600;"><?php echo Security::e((string)$bankDetails['tax_id']); ?></dd>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($bankDetails['usd_details']) && (string)$order['currency'] === 'USD'): ?>
                        <div style="background: var(--surface-secondary); border-radius: var(--radius-md); padding: var(--space-3);">
                            <div class="caption text-muted" style="font-weight:700; margin-bottom:4px;"><?php echo $isEs ? 'Datos para transferencias en USD' : 'USD Transfer Details'; ?></div>
                            <div class="body-sm" style="white-space: pre-line;"><?php echo Security::e((string)$bankDetails['usd_details']); ?></div>
                        </div>
                    <?php endif; ?>
                </dl>
            </div>

            <!-- Right: Status & Receipt Upload -->
            <div class="card">
                <h2><?php echo $isEs ? 'Estado y Comprobante' : 'Status & Payment Receipt'; ?></h2>

                <?php if ($st === 'approved'): ?>
                    <div class="alert alert-success" role="status">
                        <?php echo Icons::svg('check-circle', 18); ?>
                        <span><?php echo $isEs ? '¡Tu transferencia fue aprobada! Tu acceso permanente ya está activo.' : 'Your transfer was approved! Your permanent access is now active.'; ?></span>
                    </div>
                    <div class="btn-group" style="justify-content: flex-start;">
                        <?php if (!empty($resultToken)): ?>
                            <a class="btn btn-primary" href="<?php echo Security::e($app->url('/results/' . $resultToken, $lang)); ?>">
                                <?php echo $isEs ? 'Ver Mi Informe Completo' : 'View My Complete Report'; ?>
                            </a>
                        <?php endif; ?>
                        <a class="btn btn-outline" href="<?php echo Security::e($app->url('/account', $lang)); ?>">
                            <?php echo $isEs ? 'Ir a Mi Cuenta' : 'Go to My Account'; ?>
                        </a>
                    </div>

                <?php elseif ($st === 'pending'): ?>
                    <div class="alert alert-warning" role="status"
                         data-order-poll-url="<?php echo Security::e($app->url('/api/v1/orders/status?order=' . urlencode((string)$order['order_number']), $lang)); ?>"
                         data-order-approved-msg="<?php echo Security::e($isEs ? '¡Transferencia aprobada! Activando tu informe completo...' : 'Transfer approved! Unlocking your complete report...'); ?>">
                        <?php echo Icons::svg('clock', 18); ?>
                        <span><?php echo $isEs
                            ? 'Comprobante recibido. Tu pago está pendiente de revisión. Esta pantalla se actualizará y activará tu acceso automáticamente en cuanto sea aprobado.'
                            : 'Receipt received. Your payment is pending review. This screen will automatically activate and unlock your access as soon as it is approved.'; ?></span>
                    </div>
                    <div style="background: var(--surface-secondary); border-radius: var(--radius-md); padding: var(--space-4); margin-bottom: var(--space-4);">
                        <div class="body-sm"><strong><?php echo $isEs ? 'Referencia:' : 'Reference:'; ?></strong> <?php echo Security::e((string)$tr['reference_code']); ?></div>
                        <div class="body-sm"><strong><?php echo $isEs ? 'Titular emisor:' : 'Payer:'; ?></strong> <?php echo Security::e((string)$tr['payer_name']); ?></div>
                        <div class="body-sm text-secondary"><strong><?php echo $isEs ? 'Enviado:' : 'Submitted:'; ?></strong> <?php echo Security::e((string)$tr['created_at']); ?> UTC</div>
                    </div>
                    <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/account', $lang)); ?>">
                        <?php echo $isEs ? 'Volver a Mi Cuenta' : 'Back to My Account'; ?>
                    </a>

                <?php else: ?>
                    <?php if ($st === 'rejected'): ?>
                        <div class="alert alert-error" role="alert">
                            <?php echo Icons::svg('alert-circle', 18); ?>
                            <div>
                                <strong><?php echo $isEs ? 'Comprobante rechazado:' : 'Receipt rejected:'; ?></strong>
                                <?php echo Security::e((string)($tr['rejection_reason'] ?? '')); ?>
                                <div class="caption" style="margin-top:4px;"><?php echo $isEs ? 'Puedes adjuntar un nuevo comprobante abajo.' : 'You can upload a new receipt below.'; ?></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?php echo Security::e($app->url('/checkout/bank-transfer', $lang)); ?>" enctype="multipart/form-data" data-prevent-double>
                        <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                        <input type="hidden" name="order_number" value="<?php echo Security::e((string)$order['order_number']); ?>">

                        <div class="form-field">
                            <label class="form-label" for="payer_name"><?php echo $isEs ? 'Nombre del titular que realizó la transferencia' : 'Name of account holder who transferred'; ?></label>
                            <input class="form-input" id="payer_name" name="payer_name" type="text" required maxlength="150" value="<?php echo Security::e((string)($tr['payer_name'] ?? trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')))); ?>">
                        </div>

                        <div class="admin-grid-2">
                            <div class="form-field">
                                <label class="form-label" for="reference_code"><?php echo $isEs ? 'Número de comprobante / referencia' : 'Transfer reference / ID'; ?></label>
                                <input class="form-input" id="reference_code" name="reference_code" type="text" required maxlength="120" value="<?php echo Security::e((string)($tr['reference_code'] ?? '')); ?>">
                            </div>
                            <div class="form-field">
                                <label class="form-label" for="transfer_date"><?php echo $isEs ? 'Fecha de transferencia' : 'Transfer date'; ?></label>
                                <input class="form-input" id="transfer_date" name="transfer_date" type="date" required value="<?php echo Security::e((string)($tr['transfer_date'] ?? gmdate('Y-m-d'))); ?>">
                            </div>
                        </div>

                        <div class="form-field">
                            <label class="form-label" for="receipt"><?php echo $isEs ? 'Adjuntar comprobante (JPG, PNG, WEBP o PDF · máx. 5 MB)' : 'Attach receipt (JPG, PNG, WEBP or PDF · max 5 MB)'; ?></label>
                            <input class="form-input" id="receipt" name="receipt" type="file" required accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf">
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">
                            <?php echo Icons::svg('upload', 16); ?>
                            <span><?php echo $isEs ? 'Enviar Comprobante para Revisión' : 'Submit Receipt for Review'; ?></span>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

