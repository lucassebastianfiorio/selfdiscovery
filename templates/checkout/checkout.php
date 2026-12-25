<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app   = App::getInstance();
$lang  = I18n::getInstance()->lang();
$isEs  = $lang === 'es';
$pName = $isEs ? (string)$product['name_es'] : (string)$product['name_en'];
$pDesc = $isEs ? (string)$product['description_es'] : (string)$product['description_en'];
?>
<section class="section">
    <div class="container">
        <div class="card card-featured" style="max-width: 640px; margin: 0 auto;">
            <span class="badge" style="margin-bottom: var(--space-3);">
                <?php echo Icons::svg('shield', 13); ?>
                <span><?php echo $isEs ? 'Pago Único · Acceso Permanente' : 'One-Time Payment · Permanent Access'; ?></span>
            </span>
            <h1><?php echo $isEs ? 'Resumen de Compra' : 'Order Summary'; ?></h1>
            <p class="body-sm text-secondary"><?php echo Security::e($pName); ?> — <?php echo Security::e($pDesc); ?></p>

            <div style="background: var(--surface-secondary); border: 1px solid var(--border); border-radius: var(--radius-md); padding: var(--space-4); margin-bottom: var(--space-5);">
                <div style="display:flex; justify-content:space-between; margin-bottom: var(--space-2);">
                    <span><?php echo Security::e($pName); ?></span>
                    <strong>$<?php echo number_format((float)$pricingUsd['base_price'], 2); ?> USD</strong>
                </div>
                <?php if (($pricingUsd['credit_deduction'] ?? 0) > 0): ?>
                    <div style="display:flex; justify-content:space-between; color: var(--success-text); margin-bottom: var(--space-2);">
                        <span><?php echo $isEs ? 'Crédito por compras previas' : 'Previous purchase credit'; ?></span>
                        <strong>-$<?php echo number_format((float)$pricingUsd['credit_deduction'], 2); ?> USD</strong>
                    </div>
                <?php endif; ?>
                <div style="display:flex; justify-content:space-between; border-top: 1px dashed var(--border-strong); padding-top: var(--space-3); margin-top: var(--space-3); font-family:var(--font-display); font-size: 1.2rem; font-weight: 800;">
                    <span><?php echo $isEs ? 'Total final (USD)' : 'Final total (USD)'; ?></span>
                    <span style="color: var(--brand-primary);">$<?php echo number_format((float)$pricingUsd['final_amount'], 2); ?> USD</span>
                </div>
                <?php if ($pricingLocal !== null): ?>
                    <div style="display:flex; justify-content:space-between; align-items:baseline; margin-top: var(--space-2); font-family:var(--font-display); font-size: 1.05rem; font-weight: 700;">
                        <span class="body-sm text-secondary"><?php echo $isEs ? 'Total final (' . Security::e((string)$pricingLocal['currency']) . ')' : 'Final total (' . Security::e((string)$pricingLocal['currency']) . ')'; ?></span>
                        <span>$<?php echo number_format((float)$pricingLocal['final_amount'], 2, ',', '.'); ?> <?php echo Security::e((string)$pricingLocal['currency']); ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($user === null): ?>
                <div class="alert alert-info" role="status">
                    <?php echo Icons::svg('info', 18); ?>
                    <span><?php echo $isEs
                        ? 'Para guardar tu informe permanentemente en tu biblioteca, inicia sesión o crea una cuenta gratuita primero.'
                        : 'To save your permanent report in your library, please log in or create a free account first.'; ?></span>
                </div>
                <div class="btn-group">
                    <a class="btn btn-primary" href="<?php echo Security::e($app->url('/register?next=' . urlencode((string)($checkoutNext ?? '')), $lang)); ?>"><?php echo $isEs ? 'Crear Cuenta' : 'Create Account'; ?></a>
                    <a class="btn btn-outline" href="<?php echo Security::e($app->url('/login?next=' . urlencode((string)($checkoutNext ?? '')), $lang)); ?>"><?php echo $isEs ? 'Iniciar Sesión' : 'Log In'; ?></a>
                </div>
            <?php else: ?>
                <form method="post" action="<?php echo Security::e($app->url('/checkout/start', $lang)); ?>" data-prevent-double>
                    <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                    <input type="hidden" name="product_slug" value="<?php echo Security::e((string)$product['slug']); ?>">
                    <input type="hidden" name="result_token" value="<?php echo Security::e((string)$resultToken); ?>">
                    <?php if (!empty($coupleLinkId)): ?>
                        <input type="hidden" name="couple_link_id" value="<?php echo (int)$coupleLinkId; ?>">
                    <?php endif; ?>

                    <div style="display:flex; flex-direction:column; gap: var(--space-3);">
                        <?php if ($stripeEnabled): ?>
                            <button type="submit" name="gateway" value="stripe" class="btn btn-primary btn-block">
                                <?php echo Icons::svg('credit-card', 16); ?>
                                <span><?php echo $isEs ? 'Pagar con Tarjeta (Stripe — USD)' : 'Pay with Card (Stripe — USD)'; ?></span>
                            </button>
                        <?php endif; ?>

                        <?php if ($mpEnabled): ?>
                            <button type="submit" name="gateway" value="mercadopago" class="btn btn-outline btn-block">
                                <?php echo Icons::svg('credit-card', 16); ?>
                                <span><?php echo $isEs ? 'Pagar con MercadoPago (' . Security::e((string)$pricingLocal['currency']) . ')' : 'Pay with MercadoPago (' . Security::e((string)$pricingLocal['currency']) . ')'; ?></span>
                            </button>
                        <?php endif; ?>

                        <?php if (!empty($bankTransferEnabled)): ?>
                            <button type="submit" name="gateway" value="bank_transfer" class="btn btn-outline btn-block">
                                <?php echo Icons::svg('building', 16); ?>
                                <span><?php echo $isEs
                                    ? 'Pagar por Transferencia Bancaria' . ($pricingLocal !== null ? ' (' . Security::e((string)$pricingLocal['currency']) . ')' : ' (USD)')
                                    : 'Pay by Bank Transfer' . ($pricingLocal !== null ? ' (' . Security::e((string)$pricingLocal['currency']) . ')' : ' (USD)'); ?></span>
                            </button>
                        <?php endif; ?>

                        <?php if (!$stripeEnabled && !$mpEnabled && empty($bankTransferEnabled)): ?>
                            <div class="alert alert-error" role="alert">
                                <?php echo Icons::svg('alert-circle', 18); ?>
                                <span><?php echo $isEs ? 'No hay pasarelas de pago configuradas en el Panel Admin.' : 'No payment gateways are currently configured in Admin Settings.'; ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
