<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app  = App::getInstance();
$lang = I18n::getInstance()->lang();
$isEs = $lang === 'es';
$continueUrl = $continueUrl ?? $app->url('/tests/' . $test['slug'] . '/start?age_confirmed=1', $lang);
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
                <a class="btn btn-primary" href="<?php echo Security::e($continueUrl); ?>">
                    <?php echo Icons::svg('check-circle', 16); ?>
                    <span><?php echo $isEs ? 'Confirmo que soy mayor de 18 años' : 'I confirm I am 18 or older'; ?></span>
                </a>
                <a class="btn btn-outline" href="<?php echo Security::e($app->url('/tests', $lang)); ?>">
                    <?php echo $isEs ? 'Volver al catálogo' : 'Back to catalog'; ?>
                </a>
            </div>
        </div>
    </div>
</section>

