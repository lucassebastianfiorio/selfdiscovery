<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app  = App::getInstance();
$i18n = I18n::getInstance();
$lang = $i18n->lang();
$isEs = $lang === 'es';
$unlockedCount = 0;
foreach ($results as $r) {
    if (!empty($r['unlocked'])) {
        $unlockedCount++;
    }
}
?>
<section class="section">
    <div class="container">
        <div class="sd-portal-hero">
            <div>
                <span class="sd-kicker"><?php echo Icons::svg('user', 13); ?> <span><?php echo $isEs ? 'Tu espacio personal' : 'Your personal space'; ?></span></span>
                <h1 style="margin: 0 0 var(--space-1);"><?php echo Security::e($i18n->t('account_welcome', ['name' => $user['first_name']])); ?></h1>
                <p class="body-sm text-secondary" style="margin:0;"><?php echo Security::e((string)$user['email']); ?></p>
            </div>
            <div class="sd-portal-stats">
                <div class="sd-portal-stat">
                    <strong><?php echo count($results); ?></strong>
                    <span><?php echo $isEs ? 'Evaluaciones' : 'Assessments'; ?></span>
                </div>
                <div class="sd-portal-stat">
                    <strong><?php echo $unlockedCount; ?></strong>
                    <span><?php echo $isEs ? 'Informes completos' : 'Full reports'; ?></span>
                </div>
                <a class="btn btn-primary btn-sm" href="<?php echo Security::e($app->url('/tests', $lang)); ?>">
                    <?php echo Icons::svg('plus', 15); ?>
                    <span><?php echo $isEs ? 'Nueva Evaluación' : 'New Assessment'; ?></span>
                </a>
            </div>
        </div>

        <!-- Results Library -->
        <div class="card" style="margin-bottom: var(--space-6);">
            <h2><?php echo $isEs ? 'Mi Biblioteca Permanente de Resultados' : 'My Permanent Results Library'; ?></h2>
            <?php if (empty($results)): ?>
                <div class="empty-state">
                    <p style="margin-bottom: var(--space-3);"><?php echo $isEs ? 'Aún no has completado ninguna evaluación.' : 'You have not completed any assessment yet.'; ?></p>
                    <a class="btn btn-primary btn-sm" href="<?php echo Security::e($app->url('/tests', $lang)); ?>"><?php echo $isEs ? 'Explorar Evaluaciones' : 'Explore Assessments'; ?></a>
                </div>
            <?php else: ?>
                <div class="offer-list">
                    <?php foreach ($results as $r): ?>
                        <div class="offer-card">
                            <div>
                                <strong style="color:var(--text-primary);"><?php echo Security::e((string)($r['test_title'] ?: $r['test_slug'])); ?></strong>
                                <div class="body-sm text-secondary">
                                    <?php echo Security::e((string)$r['primary_name']); ?> &middot; <?php echo Security::e(substr((string)$r['created_at'], 0, 10)); ?>
                                </div>
                            </div>
                            <div style="display:flex; align-items:center; gap: var(--space-2); flex-wrap:wrap;">
                                <?php if ($r['unlocked']): ?>
                                    <span class="badge badge-success">
                                        <?php echo Icons::svg('check-circle', 12); ?>
                                        <span><?php echo $isEs ? 'Completo' : 'Complete'; ?></span>
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-muted"><?php echo $isEs ? 'Gratuito' : 'Free'; ?></span>
                                <?php endif; ?>
                                <?php if (!empty($r['has_full_access'])): ?>
                                    <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/tests/' . $r['test_slug'] . '/start?mode=full&new=1', $lang)); ?>">
                                        <?php echo $isEs ? 'Repetir Completo' : 'Retake Complete'; ?>
                                    </a>
                                <?php endif; ?>
                                <a class="btn btn-primary btn-sm" href="<?php echo Security::e($app->url('/results/' . $r['result_token'], $lang)); ?>">
                                    <span><?php echo $isEs ? 'Ver' : 'View'; ?></span>
                                    <?php echo Icons::svg('arrow-right', 14); ?>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Couple Compatibility Links -->
        <?php if (!empty($couples)): ?>
            <div class="card" style="margin-bottom: var(--space-6);">
                <h2><?php echo $isEs ? 'Informes de Pareja' : 'Partner Compatibility'; ?></h2>
                <div class="offer-list">
                    <?php foreach ($couples as $c): ?>
                        <div class="offer-card">
                            <div>
                                <strong style="color:var(--text-primary);"><?php echo Security::e($c['name_a'] . ' & ' . $c['name_b']); ?></strong>
                                <div class="caption text-muted"><?php echo Security::e(substr((string)$c['created_at'], 0, 10)); ?></div>
                            </div>
                            <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/couple/' . $c['id'], $lang)); ?>">
                                <?php echo Icons::svg('users', 14); ?>
                                <span><?php echo $isEs ? 'Ver Compatibilidad' : 'View Compatibility'; ?></span>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Orders History -->
        <div class="card" style="margin-bottom: var(--space-6);">
            <h2><?php echo $isEs ? 'Historial de Compras' : 'Purchase History'; ?></h2>
            <?php if (empty($orders)): ?>
                <p class="body-sm text-secondary" style="margin:0;"><?php echo $isEs ? 'No tienes compras registradas.' : 'No purchases yet.'; ?></p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th><?php echo $isEs ? 'Orden' : 'Order'; ?></th>
                                <th><?php echo $isEs ? 'Total' : 'Amount'; ?></th>
                                <th><?php echo $isEs ? 'Pasarela' : 'Gateway'; ?></th>
                                <th><?php echo $isEs ? 'Estado' : 'Status'; ?></th>
                                <th><?php echo $isEs ? 'Fecha' : 'Date'; ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $o): ?>
                                <?php
                                $st = (string)$o['status'];
                                $stClass = $st === 'paid' ? 'badge-success' : ($st === 'refunded' ? 'badge-error' : 'badge-warning');
                                ?>
                                <tr>
                                    <td><strong><?php echo Security::e((string)$o['order_number']); ?></strong></td>
                                    <td><?php echo number_format((float)$o['total_amount'], 2); ?> <?php echo Security::e((string)$o['currency']); ?></td>
                                    <td><?php echo Security::e(strtoupper((string)$o['gateway'])); ?></td>
                                    <td>
                                        <span class="badge <?php echo $stClass; ?>"><?php echo Security::e($st); ?></span>
                                        <?php if (($o['gateway'] ?? '') === 'bank_transfer' && $st !== 'paid'): ?>
                                            <div style="margin-top:4px;">
                                                <a class="caption" href="<?php echo Security::e($app->url('/checkout/bank-transfer?order=' . urlencode((string)$o['order_number']), $lang)); ?>">
                                                    <?php echo ($o['bt_status'] ?? '') === 'pending'
                                                        ? ($isEs ? 'Ver estado comprobante' : 'View receipt status')
                                                        : ($isEs ? 'Subir comprobante →' : 'Upload receipt →'); ?>
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo Security::e(substr((string)$o['created_at'], 0, 10)); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Privacy & Account Management -->
        <div class="card">
            <h2><?php echo $isEs ? 'Privacidad y Cuenta' : 'Privacy & Account'; ?></h2>
            <p class="body-sm text-secondary"><?php echo $isEs
                ? 'Tienes control total sobre tu cuenta y tus datos personales.'
                : 'You have full control over your account and personal data.'; ?></p>
            <?php if ($user['role'] !== 'admin'): ?>
                <form method="post" action="<?php echo Security::e($app->url('/account/privacy/delete', $lang)); ?>" data-confirm="<?php echo Security::e($isEs ? '¿Seguro que deseas eliminar permanentemente tu cuenta y todos tus datos?' : 'Are you sure you want to permanently delete your account and all your data?'); ?>" style="max-width: 420px;">
                    <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                    <div class="field" style="margin-bottom: var(--space-3);">
                        <label for="delete-account-password"><?php echo $isEs ? 'Confirma tu contraseña actual para eliminar la cuenta' : 'Confirm your current password to delete your account'; ?></label>
                        <div class="password-wrap">
                            <input id="delete-account-password" type="password" name="current_password" required autocomplete="current-password" placeholder="<?php echo Security::e($isEs ? 'Tu contraseña actual' : 'Your current password'); ?>">
                            <button type="button" class="password-toggle" data-password-toggle aria-label="<?php echo Security::e($isEs ? 'Mostrar contraseña' : 'Show password'); ?>">
                                <?php echo Icons::svg('eye', 16); ?>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-destructive btn-sm">
                        <?php echo Icons::svg('trash', 14); ?>
                        <span><?php echo $isEs ? 'Eliminar Mi Cuenta' : 'Delete My Account'; ?></span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
