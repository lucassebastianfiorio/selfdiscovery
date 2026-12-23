<?php
declare(strict_types=1);

use App\Core\I18n;
use App\Core\Security;

$i18n = I18n::getInstance();
$isEs = $i18n->lang() === 'es';
?>
<section class="section">
    <div class="container">
        <div class="card" style="max-width: 760px; margin: 0 auto;">
            <h1><?php echo Security::e($pageTitle); ?></h1>
            <?php if ($legalType === 'privacy'): ?>
                <p><?php echo $isEs
                    ? 'Respetamos tu privacidad y aplicamos minimización de datos. Tus resultados de evaluaciones son privados y nunca se comparten sin tu consentimiento explícito.'
                    : 'We respect your privacy and apply data minimization. Your assessment results are private and are never shared without your explicit consent.'; ?></p>
                <p><?php echo $isEs
                    ? 'Puedes solicitar la exportación o eliminación de tu cuenta y datos personales desde tu portal de usuario.'
                    : 'You can export or delete your account and personal data at any time from your user portal.'; ?></p>
            <?php else: ?>
                <p><?php echo $isEs
                    ? 'Al utilizar esta plataforma aceptas que las evaluaciones tienen fines de autoconocimiento y entretenimiento educativo, y no reemplazan orientación médica o psicológica profesional.'
                    : 'By using this platform you agree that assessments are provided for self-reflection and educational purposes and do not replace professional medical or psychological advice.'; ?></p>
                <p><?php echo $isEs
                    ? 'Las compras de informes completos otorgan acceso permanente en tu cuenta personal.'
                    : 'Complete report purchases grant permanent access in your personal account.'; ?></p>
            <?php endif; ?>
        </div>
    </div>
</section>

