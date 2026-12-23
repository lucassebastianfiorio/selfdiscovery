<?php
declare(strict_types=1);

use App\Core\I18n;
use App\Core\Security;

$i18n = I18n::getInstance();
?>
<section class="section">
    <div class="container">
        <div class="card" style="max-width: 680px; margin: 0 auto;">
            <h1><?php echo Security::e($i18n->t('account_welcome', ['name' => $user['first_name']])); ?></h1>
            <p class="text-muted"><?php echo Security::e($user['email']); ?> &middot; <?php echo Security::e(strtoupper((string)$user['role'])); ?></p>
            <p style="margin-bottom: 0;"><?php echo Security::e($i18n->t('account_phase1_note')); ?></p>
        </div>
    </div>
</section>

