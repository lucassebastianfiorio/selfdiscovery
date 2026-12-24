<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\Settings;
use PHPMailer\PHPMailer\PHPMailer;

final class EmailService
{
    private static bool $loaded = false;

    private static function loadPhpMailer(): void
    {
        if (self::$loaded) {
            return;
        }
        $base = App::getInstance()->rootPath('vendor/phpmailer');
        require_once $base . '/Exception.php';
        require_once $base . '/PHPMailer.php';
        require_once $base . '/SMTP.php';
        self::$loaded = true;
    }

    public static function sendTemplate(string $toEmail, string $subject, string $template, array $vars = []): bool
    {
        $app = App::getInstance();
        $tplFile = $app->rootPath('templates/emails/' . ltrim($template, '/') . '.php');
        if (!is_file($tplFile)) {
            error_log("Email template not found: {$template}");
            return false;
        }

        extract($vars, EXTR_SKIP);
        ob_start();
        require $tplFile;
        $html = (string)ob_get_clean();

        return self::sendRaw($toEmail, $subject, $html);
    }

    public static function sendRaw(string $toEmail, string $subject, string $htmlBody): bool
    {
        self::loadPhpMailer();
        $app = App::getInstance();

        $mail = new PHPMailer(true);
        try {
            $mail->CharSet   = 'UTF-8';
            $mail->Timeout   = 5;
            $mail->Timelimit = 8;
            $mail->isHTML(true);

            $smtpEnabled = Settings::get('smtp_enabled', 'no') === 'yes';
            if ($smtpEnabled) {
                $mail->isSMTP();
                $mail->Host     = (string)Settings::get('smtp_host', '');
                $mail->SMTPAuth = true;
                $mail->Port     = (int)Settings::get('smtp_port', '587');
                $mail->Username = (string)Settings::get('smtp_username', '');
                $mail->Password = (string)Settings::get('smtp_password', '');

                $enc = (string)Settings::get('smtp_encryption', 'tls');
                if ($enc === 'ssl') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                } elseif ($enc === 'tls') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                } else {
                    $mail->SMTPSecure  = '';
                    $mail->SMTPAutoTLS = false;
                }
            }

            $fromEmail = (string)Settings::get('smtp_from_email', '');
            if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
                $fromEmail = 'no-reply@' . (parse_url((string)$app->config('app.url'), PHP_URL_HOST) ?: 'localhost');
            }
            $fromName = (string)Settings::get('smtp_from_name', (string)$app->config('app.name', 'SelfDiscovery'));

            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($toEmail);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $htmlBody)));

            return $mail->send();
        } catch (\Throwable $e) {
            error_log(sprintf('[%s] EmailService error (%s): %s', gmdate('Y-m-d H:i:s'), $toEmail, $e->getMessage()));
            return false;
        }
    }
}

