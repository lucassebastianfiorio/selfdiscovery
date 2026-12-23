<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Security;

$app  = App::getInstance();
$i18n = I18n::getInstance();
?>
<section class="section">
    <div class="container">
        <div class="card card-auth text-center">
            <span class="badge badge-muted"><?php echo (int)$errorCode; ?></span>
            <h1><?php echo Security::e((string)$errorTitle); ?></h1>
            <p class="text-muted"><?php echo Security::e((string)$errorMessage); ?></p>
            <a class="btn btn-primary" href="<?php echo Security::e($app->url('/', $i18n->lang())); ?>">
                <?php echo Security::e($i18n->t('nav_home')); ?>
            </a>
        </div>
    </div>
</section>

