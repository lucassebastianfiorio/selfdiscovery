<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Security;

$app  = App::getInstance();
$lang = I18n::getInstance()->lang();
$isEs = $lang === 'es';
$isPaid = ($order['status'] ?? '') === 'paid';
$targetUrl = $app->url('/account', $lang);
?>
<section class="section">
    <div class="container">
        <div class="card text-center" style="max-width: 600px; margin: 0 auto;">
            <?php if ($isPaid): ?>
                <span class="badge badge-success"><?php echo $isEs ? 'Pago Confirmado' : 'Payment Confirmed'; ?></span>
                <h1><?php echo $isEs ? '¡Acceso permanente activado!' : 'Permanent access unlocked!'; ?></h1>
                <p class="text-muted">
                    <?php echo $isEs ? 'Orden' : 'Order'; ?> <strong><?php echo Security::e((string)$order['order_number']); ?></strong> &middot;
                    <?php echo number_format((float)$order['total_amount'], 2); ?> <?php echo Security::e((string)$order['currency']); ?>
                </p>
                <p class="text-muted" style="font-size:0.9rem;"><?php echo $isEs
                    ? 'Ya puedes realizar (y repetir cuando quieras) la evaluación completa y conservar todos tus resultados en tu biblioteca.'
                    : 'You can now take (and retake anytime) the complete assessment and keep all results permanently in your library.'; ?></p>
                <a class="btn btn-primary btn-block" href="<?php echo Security::e($targetUrl); ?>">
                    <?php echo $isEs ? 'Ir a Mi Biblioteca y Comenzar →' : 'Go to My Library & Start →'; ?>
                </a>
            <?php else: ?>
                <div data-order-poll-url="<?php echo Security::e($app->url('/api/v1/orders/status?order=' . urlencode((string)$order['order_number']), $lang)); ?>"
                     data-order-approved-msg="<?php echo Security::e($isEs ? '¡Pago confirmado! Redirigiendo a tu informe completo...' : 'Payment confirmed! Redirecting to your complete report...'); ?>">
                    <div class="spinner" aria-hidden="true"></div>
                    <span class="badge badge-muted"><?php echo $isEs ? 'Verificando pago...' : 'Confirming payment...'; ?></span>
                    <h1><?php echo $isEs ? 'Tu pago está en proceso' : 'Your payment is being confirmed'; ?></h1>
                    <p class="text-muted"><?php echo $isEs
                        ? 'Apenas la pasarela confirme el pago, tu cuenta y tu informe se activarán automáticamente sin que tengas que recargar.'
                        : 'As soon as the payment gateway confirms the transaction, your account and report will activate automatically.'; ?></p>
                </div>
                <a class="btn btn-outline btn-block" href="<?php echo Security::e($app->url('/account', $lang)); ?>">
                    <?php echo $isEs ? 'Ir a Mi Cuenta' : 'Go to My Account'; ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

