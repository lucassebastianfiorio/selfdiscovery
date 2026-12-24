<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Illustrations;
use App\Core\Security;

$app  = App::getInstance();
$i18n = I18n::getInstance();
$lang = $i18n->lang();
$isEs = $lang === 'es';
?>
<section class="section">
    <div class="container">
        <div class="sd-auth-split">
            <aside class="sd-auth-aside" aria-hidden="true">
                <span class="sd-kicker"><?php echo Icons::svg('sparkles', 13); ?> <span>SelfDiscovery</span></span>
                <h2><?php echo $isEs ? 'Tus resultados, siempre disponibles.' : 'Your results, always available.'; ?></h2>
                <p class="body-sm text-secondary"><?php echo $isEs
                    ? 'Accede a tu biblioteca permanente de evaluaciones, informes completos y comparaciones en pareja en un espacio privado.'
                    : 'Access your permanent library of assessments, complete reports, and partner comparisons in one private space.'; ?></p>
                <div class="sd-auth-art">
                    <?php echo Illustrations::trustShield(); ?>
                </div>
                <ul class="sd-check-list">
                    <li><?php echo Icons::svg('check-circle', 15); ?><span><?php echo Security::e($i18n->t('home_badge')); ?></span></li>
                    <li><?php echo Icons::svg('shield', 15); ?><span><?php echo Security::e($i18n->t('home_trust_4_title')); ?></span></li>
                </ul>
            </aside>

            <div class="card card-auth sd-auth-card">
                <span class="sd-kicker"><?php echo $isEs ? 'Acceso a tu cuenta' : 'Account access'; ?></span>
                <h1 style="font-size: 1.75rem; margin-bottom: var(--space-2);"><?php echo Security::e($i18n->t('auth_login_title')); ?></h1>
                <p class="body-sm text-secondary" style="margin-bottom: var(--space-5);"><?php echo Security::e($i18n->t('auth_login_sub')); ?></p>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-error" role="alert">
                        <?php echo Icons::svg('alert-circle', 18); ?>
                        <span><?php echo Security::e((string)$error); ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?php echo Security::e($app->url('/login', $lang)); ?>" data-prevent-double>
                    <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                    <?php if (!empty($next)): ?>
                        <input type="hidden" name="next" value="<?php echo Security::e((string)$next); ?>">
                    <?php endif; ?>

                    <div class="form-field">
                        <label class="form-label" for="email"><?php echo Security::e($i18n->t('auth_email')); ?></label>
                        <input class="form-input" id="email" name="email" type="email" required autocomplete="email" value="<?php echo Security::e((string)($oldEmail ?? '')); ?>">
                    </div>

                    <div class="form-field">
                        <label class="form-label" for="password"><?php echo Security::e($i18n->t('auth_password')); ?></label>
                        <div class="password-field-wrap">
                            <input class="form-input" id="password" name="password" type="password" required autocomplete="current-password">
                            <button type="button" class="password-toggle-btn" data-password-toggle aria-pressed="false"
                                    data-label-show="<?php echo $isEs ? 'Mostrar contraseña' : 'Show password'; ?>"
                                    data-label-hide="<?php echo $isEs ? 'Ocultar contraseña' : 'Hide password'; ?>"
                                    aria-label="<?php echo $isEs ? 'Mostrar contraseña' : 'Show password'; ?>">
                                <span class="icon-eye"><?php echo Icons::svg('eye', 18); ?></span>
                                <span class="icon-eye-off" style="display:none;"><?php echo Icons::svg('eye-off', 18); ?></span>
                            </button>
                        </div>
                    </div>

                    <div style="text-align: right; margin-bottom: var(--space-5); font-size: 0.875rem;">
                        <a href="<?php echo Security::e($app->url('/forgot-password', $lang)); ?>">
                            <?php echo Security::e($i18n->t('auth_forgot_link')); ?>
                        </a>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block"><?php echo Security::e($i18n->t('auth_btn_login')); ?></button>
                </form>

                <p class="text-center body-sm text-secondary" style="margin: var(--space-5) 0 0;">
                    <?php echo Security::e($i18n->t('auth_no_account')); ?>
                    <a href="<?php echo Security::e($app->url('/register' . (!empty($next) ? '?next=' . urlencode((string)$next) : ''), $lang)); ?>"><?php echo Security::e($i18n->t('nav_register')); ?></a>
                </p>
            </div>
        </div>
    </div>
</section>
