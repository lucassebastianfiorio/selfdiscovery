<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Security;

$app  = App::getInstance();
$lang = I18n::getInstance()->lang();
$isEs = $lang === 'es';
?>
<section class="section">
    <div class="container" style="max-width: 560px;">
        <div class="card">
            <span class="badge"><?php echo $isEs ? 'Invitación Privada de Pareja' : 'Private Partner Invitation'; ?></span>
            <h1><?php echo Security::e((string)$invitation['inviter_name']); ?> <?php echo $isEs ? 'te invitó a comparar resultados' : 'invited you to compare results'; ?></h1>
            <p class="text-muted"><?php echo $isEs
                ? 'Tu resultado individual permanecerá privado. Al aceptar, solo se calculará un informe conjunto de compatibilidad basado en las dimensiones del test.'
                : 'Your individual report stays private. By accepting, only a shared compatibility comparison will be generated from the assessment dimensions.'; ?></p>

            <?php if ($user === null): ?>
                <div class="btn-group">
                    <a class="btn btn-primary" href="<?php echo Security::e($app->url('/register', $lang)); ?>"><?php echo $isEs ? 'Crear Cuenta para Aceptar' : 'Create Account to Accept'; ?></a>
                    <a class="btn btn-outline" href="<?php echo Security::e($app->url('/login', $lang)); ?>"><?php echo $isEs ? 'Iniciar Sesión' : 'Log In'; ?></a>
                </div>
            <?php else: ?>
                <form method="post" action="<?php echo Security::e($app->url('/invite/' . $rawToken, $lang)); ?>">
                    <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                    <div class="form-field">
                        <label class="form-check">
                            <input type="checkbox" name="accept_consent" value="1" required>
                            <span><?php echo $isEs
                                ? 'Doy mi consentimiento explícito para vincular mis dimensiones de este test con ' . Security::e((string)$invitation['inviter_name']) . '.'
                                : 'I give explicit consent to link my dimensions for this assessment with ' . Security::e((string)$invitation['inviter_name']) . '.'; ?></span>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">
                        <?php echo $existingResult !== null
                            ? ($isEs ? 'Aceptar y Generar Compatibilidad' : 'Accept & Generate Compatibility')
                            : ($isEs ? 'Aceptar y Comenzar el Test' : 'Accept & Take Assessment'); ?>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

