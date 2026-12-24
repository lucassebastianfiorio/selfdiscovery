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
$old  = $old ?? [];
?>
<section class="section">
    <div class="container">
        <div class="sd-auth-split">
            <aside class="sd-auth-aside" aria-hidden="true">
                <span class="sd-kicker"><?php echo Icons::svg('sparkles', 13); ?> <span>SelfDiscovery</span></span>
                <h2><?php echo $isEs ? 'Guarda tu progreso y tus informes para siempre.' : 'Keep your progress and reports forever.'; ?></h2>
                <p class="body-sm text-secondary"><?php echo $isEs
                    ? 'Crea tu cuenta gratuita para conservar todas tus evaluaciones, consultar tus informes completos cuando quieras y comparar en pareja con consentimiento.'
                    : 'Create your free account to store all your assessments, revisit your full reports anytime, and compare with a partner by consent.'; ?></p>
                <div class="sd-auth-art">
                    <?php echo Illustrations::category('personality'); ?>
                </div>
                <ul class="sd-check-list">
                    <li><?php echo Icons::svg('check-circle', 15); ?><span><?php echo Security::e($i18n->t('home_badge')); ?></span></li>
                    <li><?php echo Icons::svg('shield', 15); ?><span><?php echo Security::e($i18n->t('home_trust_4_title')); ?></span></li>
                </ul>
            </aside>

            <div class="card card-auth sd-auth-card">
                <span class="sd-kicker"><?php echo $isEs ? 'Cuenta gratuita' : 'Free account'; ?></span>
                <h1 style="font-size: 1.75rem; margin-bottom: var(--space-2);"><?php echo Security::e($i18n->t('auth_register_title')); ?></h1>
                <p class="body-sm text-secondary" style="margin-bottom: var(--space-5);"><?php echo Security::e($i18n->t('auth_register_sub')); ?></p>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-error" role="alert">
                        <?php echo Icons::svg('alert-circle', 18); ?>
                        <span><?php echo Security::e((string)$error); ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?php echo Security::e($app->url('/register', $lang)); ?>" data-prevent-double>
                    <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                    <?php if (!empty($next)): ?>
                        <input type="hidden" name="next" value="<?php echo Security::e((string)$next); ?>">
                    <?php endif; ?>

                    <div class="grid grid-2" style="gap: var(--space-3);">
                        <div class="form-field">
                            <label class="form-label" for="first_name"><?php echo Security::e($i18n->t('auth_first_name')); ?></label>
                            <input class="form-input" id="first_name" name="first_name" type="text" required autocomplete="given-name" value="<?php echo Security::e((string)($old['first_name'] ?? '')); ?>">
                        </div>

                        <div class="form-field">
                            <label class="form-label" for="last_name"><?php echo Security::e($i18n->t('auth_last_name')); ?></label>
                            <input class="form-input" id="last_name" name="last_name" type="text" autocomplete="family-name" value="<?php echo Security::e((string)($old['last_name'] ?? '')); ?>">
                        </div>
                    </div>

                    <div class="form-field">
                        <label class="form-label" for="email"><?php echo Security::e($i18n->t('auth_email')); ?></label>
                        <input class="form-input" id="email" name="email" type="email" required autocomplete="email" value="<?php echo Security::e((string)($old['email'] ?? '')); ?>">
                    </div>

                    <div class="form-field">
                        <label class="form-label" for="password"><?php echo Security::e($i18n->t('auth_password')); ?></label>
                        <div class="password-field-wrap">
                            <input class="form-input" id="password" name="password" type="password" required minlength="8" autocomplete="new-password">
                            <button type="button" class="password-toggle-btn" data-password-toggle aria-pressed="false"
                                    data-label-show="<?php echo $isEs ? 'Mostrar contraseña' : 'Show password'; ?>"
                                    data-label-hide="<?php echo $isEs ? 'Ocultar contraseña' : 'Hide password'; ?>"
                                    aria-label="<?php echo $isEs ? 'Mostrar contraseña' : 'Show password'; ?>">
                                <span class="icon-eye"><?php echo Icons::svg('eye', 18); ?></span>
                                <span class="icon-eye-off" style="display:none;"><?php echo Icons::svg('eye-off', 18); ?></span>
                            </button>
                        </div>
                    </div>

                    <div class="form-field">
                        <label class="form-label" for="password_confirm"><?php echo Security::e($i18n->t('auth_password_confirm')); ?></label>
                        <div class="password-field-wrap">
                            <input class="form-input" id="password_confirm" name="password_confirm" type="password" required minlength="8" autocomplete="new-password">
                            <button type="button" class="password-toggle-btn" data-password-toggle aria-pressed="false"
                                    data-label-show="<?php echo $isEs ? 'Mostrar contraseña' : 'Show password'; ?>"
                                    data-label-hide="<?php echo $isEs ? 'Ocultar contraseña' : 'Hide password'; ?>"
                                    aria-label="<?php echo $isEs ? 'Mostrar contraseña' : 'Show password'; ?>">
                                <span class="icon-eye"><?php echo Icons::svg('eye', 18); ?></span>
                                <span class="icon-eye-off" style="display:none;"><?php echo Icons::svg('eye-off', 18); ?></span>
                            </button>
                        </div>
                    </div>

                    <div class="form-field">
                        <label class="form-check">
                            <input type="checkbox" name="accept_terms" value="1" required>
                            <span>
                                <?php echo Security::e($i18n->t('auth_accept_terms')); ?>
                                (<a href="<?php echo Security::e($app->url('/terms', $lang)); ?>" target="_blank"><?php echo Security::e($i18n->t('footer_terms')); ?></a> &middot;
                                <a href="<?php echo Security::e($app->url('/privacy', $lang)); ?>" target="_blank"><?php echo Security::e($i18n->t('footer_privacy')); ?></a>)
                            </span>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block"><?php echo Security::e($i18n->t('auth_btn_register')); ?></button>
                </form>

                <p class="text-center body-sm text-secondary" style="margin: var(--space-5) 0 0;">
                    <?php echo Security::e($i18n->t('auth_have_account')); ?>
                    <a href="<?php echo Security::e($app->url('/login' . (!empty($next) ? '?next=' . urlencode((string)$next) : ''), $lang)); ?>"><?php echo Security::e($i18n->t('nav_login')); ?></a>
                </p>
            </div>
        </div>
    </div>
</section>
