<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app  = App::getInstance();
$lang = I18n::getInstance()->lang();
$isEs = $lang === 'es';
$confirmAction = $confirmAction ?? $app->url('/tests/' . $test['slug'] . '/age-confirm', $lang);
?>
<section class="section">
    <div class="container">
        <div class="card card-auth text-center" style="max-width: 520px;">
            <span class="badge badge-warning">
                <?php echo Icons::svg('shield-alert', 14); ?>
                <span><?php echo $isEs ? 'Control de Edad (+18)' : 'Age Verification (18+)'; ?></span>
            </span>
            <h1><?php echo Security::e((string)$test['title']); ?></h1>
            <p class="body-sm text-secondary">
                <?php echo $isEs
                    ? 'Esta evaluación aborda temas de intimidad y pareja con un enfoque respetuoso y educativo, destinada exclusivamente a personas mayores de 18 años.'
                    : 'This assessment explores intimacy and relationship topics with a respectful, educational approach and is intended exclusively for adults 18 and older.'; ?>
            </p>
            <div class="btn-group">
                <form method="post" action="<?php echo Security::e((string)$confirmAction); ?>" style="display:inline;">
                    <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                    <input type="hidden" name="confirm_18" value="1">
                    <?php if (!empty($mode)): ?>
                        <input type="hidden" name="mode" value="<?php echo Security::e((string)$mode); ?>">
                    <?php endif; ?>
                    <?php if (!empty($invite)): ?>
                        <input type="hidden" name="invite" value="<?php echo Security::e((string)$invite); ?>">
                    <?php endif; ?>
                    <?php if (!empty($newFlag)): ?>
                        <input type="hidden" name="new" value="<?php echo Security::e((string)$newFlag); ?>">
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary">
                        <?php echo Icons::svg('check-circle', 16); ?>
                        <span><?php echo $isEs ? 'Confirmo que soy mayor de 18 años' : 'I confirm I am 18 or older'; ?></span>
                    </button>
                </form>
                <a class="btn btn-outline" href="<?php echo Security::e($app->url('/tests', $lang)); ?>">
                    <?php echo $isEs ? 'Volver al catálogo' : 'Back to catalog'; ?>
                </a>
            </div>
        </div>
    </div>
</section>

