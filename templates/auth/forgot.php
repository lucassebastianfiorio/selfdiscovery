<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Security;

$app  = App::getInstance();
$i18n = I18n::getInstance();
$lang = $i18n->lang();
?>
<section class="section">
    <div class="container">
        <div class="card card-auth">
            <h1 style="font-size: 1.8rem;"><?php echo Security::e($i18n->t('auth_forgot_title')); ?></h1>
            <p class="text-muted"><?php echo Security::e($i18n->t('auth_forgot_sub')); ?></p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?php echo Security::e((string)$error); ?></div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo Security::e((string)$success); ?></div>
            <?php endif; ?>

            <form method="post" action="<?php echo Security::e($app->url('/forgot-password', $lang)); ?>" data-prevent-double>
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">

                <div class="form-field">
                    <label class="form-label" for="email"><?php echo Security::e($i18n->t('auth_email')); ?></label>
                    <input class="form-input" id="email" name="email" type="email" required autocomplete="email">
                </div>

                <button type="submit" class="btn btn-primary btn-block"><?php echo Security::e($i18n->t('auth_btn_forgot')); ?></button>
            </form>

            <p class="text-center" style="margin: 20px 0 0; font-size: 0.9rem;">
                <a href="<?php echo Security::e($app->url('/login', $lang)); ?>">&larr; <?php echo Security::e($i18n->t('auth_back_login')); ?></a>
            </p>
        </div>
    </div>
</section>

