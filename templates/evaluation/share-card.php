<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Security;

$app  = App::getInstance();
$lang = I18n::getInstance()->lang();
$isEs = $lang === 'es';
?>
<section class="section eval-section">
    <div class="container eval-container">
        <div class="card eval-card text-center">
            <span class="badge"><?php echo Security::e($testTitle); ?></span>
            <h1 style="color: <?php echo Security::e($colorHex); ?>;"><?php echo Security::e($primaryName); ?></h1>
            <p class="text-muted" style="max-width: 500px; margin: 0 auto 24px;"><?php echo Security::e($primaryDesc); ?></p>
            <a class="btn btn-primary" href="<?php echo Security::e($app->url('/tests/' . $testSlug . '/start?mode=short', $lang)); ?>">
                <?php echo $isEs ? 'Descubre tu propio resultado gratis →' : 'Discover your own result for free →'; ?>
            </a>
        </div>
    </div>
</section>

