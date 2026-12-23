<?php
declare(strict_types=1);

use App\Core\Security;

$isEs = ($lang ?? 'en') === 'es';
$title = $isEs ? 'Restablece tu contraseña' : 'Reset your password';
$greeting = $isEs ? 'Hola ' . ($firstName ?? '') . ',' : 'Hello ' . ($firstName ?? '') . ',';
$body = $isEs
    ? 'Recibimos una solicitud para restablecer tu contraseña. Haz clic en el siguiente botón para elegir una nueva (el enlace expira en 1 hora):'
    : 'We received a request to reset your password. Click the button below to choose a new one (this link expires in 1 hour):';
$btn = $isEs ? 'Restablecer Contraseña' : 'Reset Password';
$ignore = $isEs
    ? 'Si no solicitaste este cambio, puedes ignorar este correo de forma segura.'
    : 'If you did not request this change, you can safely ignore this email.';
?>
<!DOCTYPE html>
<html lang="<?php echo $isEs ? 'es' : 'en'; ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?php echo Security::e($title); ?></title></head>
<body style="margin:0;padding:32px 16px;background:#F5F4FA;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#1E293B;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;margin:0 auto;background:#FFFFFF;border-radius:18px;border:1px solid #E2E8F0;padding:28px;">
        <tr>
            <td>
                <h2 style="margin:0 0 12px;font-size:20px;"><?php echo Security::e($title); ?></h2>
                <p style="margin:0 0 14px;color:#475569;"><?php echo Security::e($greeting); ?></p>
                <p style="margin:0 0 24px;color:#475569;line-height:1.6;"><?php echo Security::e($body); ?></p>
                <p style="text-align:center;margin:0 0 24px;">
                    <a href="<?php echo Security::e((string)($resetUrl ?? '')); ?>" style="display:inline-block;padding:14px 28px;border-radius:999px;background:#FD4439;color:#FFFFFF;text-decoration:none;font-weight:700;"><?php echo Security::e($btn); ?></a>
                </p>
                <p style="margin:0;font-size:12px;color:#94A3B8;"><?php echo Security::e($ignore); ?></p>
            </td>
        </tr>
    </table>
</body>
</html>

