<?php
declare(strict_types=1);

use App\Core\Security;

$isEs = ($lang ?? 'en') === 'es';
$title = $isEs ? ($inviterName ?? '') . ' te invitó a comparar resultados' : ($inviterName ?? '') . ' invited you to compare results';
$body = $isEs
    ? 'Haz clic en el enlace para aceptar con tu consentimiento explícito y descubrir su compatibilidad. Tu informe individual permanece privado.'
    : 'Click below to accept with your explicit consent and discover your compatibility. Your individual report remains private.';
$btn = $isEs ? 'Ver Invitación' : 'View Invitation';
?>
<!DOCTYPE html>
<html lang="<?php echo $isEs ? 'es' : 'en'; ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?php echo Security::e($title); ?></title></head>
<body style="margin:0;padding:32px 16px;background:#F5F4FA;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#1E293B;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;margin:0 auto;background:#FFFFFF;border-radius:18px;border:1px solid #E2E8F0;padding:28px;">
        <tr>
            <td>
                <h2 style="margin:0 0 12px;font-size:20px;"><?php echo Security::e($title); ?></h2>
                <p style="margin:0 0 24px;color:#475569;line-height:1.6;"><?php echo Security::e($body); ?></p>
                <p style="text-align:center;margin:0;">
                    <a href="<?php echo Security::e((string)($inviteUrl ?? '')); ?>" style="display:inline-block;padding:14px 28px;border-radius:999px;background:#FD4439;color:#FFFFFF;text-decoration:none;font-weight:700;"><?php echo Security::e($btn); ?></a>
                </p>
            </td>
        </tr>
    </table>
</body>
</html>

