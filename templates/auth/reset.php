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
?>
<section class="section">
    <div class="container">
        <div class="card card-auth">
            <h1 style="font-size: 1.75rem;"><?php echo Security::e($i18n->t('auth_reset_title')); ?></h1>
            <p class="body-sm text-secondary"><?php echo Security::e($i18n->t('auth_reset_sub')); ?></p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error" role="alert">
                    <?php echo Icons::svg('alert-circle', 18); ?>
                    <span><?php echo Security::e((string)$error); ?></span>
                </div>
            <?php endif; ?>

            <form method="post" action="<?php echo Security::e($app->url('/reset-password', $lang)); ?>" data-prevent-double>
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <input type="hidden" name="token" value="<?php echo Security::e((string)($token ?? '')); ?>">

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

                <button type="submit" class="btn btn-primary btn-block"><?php echo Security::e($i18n->t('auth_btn_reset')); ?></button>
            </form>
        </div>
    </div>
</section>
