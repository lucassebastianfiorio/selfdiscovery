<?php
declare(strict_types=1);

/**
 * Instalador Inicial — Fase 1 (Plataforma Multi-Test Standalone)
 * IMPORTANTE: Eliminar este archivo del servidor una vez completada la instalación.
 */

$rootDir = __DIR__;
$configFile = $rootDir . '/config/config.php';
$selfFile = basename(__FILE__);

if (is_file($configFile)) {
    http_response_code(403);
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Ya instalado</title></head><body style="font-family:system-ui,sans-serif;max-width:520px;margin:4rem auto;padding:1.5rem;text-align:center;"><h1>Sistema ya instalado</h1><p><code>config/config.php</code> ya existe. Por seguridad, elimina <code>' . htmlspecialchars($selfFile, ENT_QUOTES, 'UTF-8') . '</code> del servidor.</p></body></html>';
    exit;
}

$checks = [
    'PHP >= 8.0'       => version_compare(PHP_VERSION, '8.0.0', '>='),
    'PDO MySQL'        => extension_loaded('pdo_mysql'),
    'cURL'             => extension_loaded('curl'),
    'OpenSSL'          => extension_loaded('openssl'),
    'Fileinfo'         => extension_loaded('fileinfo'),
    'mbstring'         => extension_loaded('mbstring'),
    'JSON'             => extension_loaded('json'),
    'config/ writable' => is_writable($rootDir . '/config'),
    'storage/ writable'=> is_writable($rootDir . '/storage'),
];
$allChecksOk = !in_array(false, $checks, true);

$errors = [];
$installed = false;

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$defaultBasePath = $scriptDir === '/' ? '' : $scriptDir;
$defaultAppUrl = $scheme . '://' . $host . $defaultBasePath;

$form = [
    'app_name'     => $_POST['app_name'] ?? 'SelfDiscovery',
    'app_url'      => $_POST['app_url'] ?? $defaultAppUrl,
    'base_path'    => $_POST['base_path'] ?? $defaultBasePath,
    'default_lang' => $_POST['default_lang'] ?? 'es',
    'db_host'      => $_POST['db_host'] ?? '127.0.0.1',
    'db_port'      => $_POST['db_port'] ?? '3306',
    'db_name'      => $_POST['db_name'] ?? '',
    'db_user'      => $_POST['db_user'] ?? '',
    'db_pass'      => $_POST['db_pass'] ?? '',
    'admin_name'   => $_POST['admin_name'] ?? 'Admin',
    'admin_email'  => $_POST['admin_email'] ?? '',
    'admin_pass'   => $_POST['admin_pass'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $allChecksOk) {
    $appName     = trim((string)$form['app_name']);
    $appUrl      = rtrim(trim((string)$form['app_url']), '/');
    $basePath    = trim((string)$form['base_path']);
    $defaultLang = in_array($form['default_lang'], ['en', 'es'], true) ? $form['default_lang'] : 'en';
    $dbHost      = trim((string)$form['db_host']);
    $dbPort      = (int)$form['db_port'] ?: 3306;
    $dbName      = trim((string)$form['db_name']);
    $dbUser      = trim((string)$form['db_user']);
    $dbPass      = (string)$form['db_pass'];
    $adminName   = trim((string)$form['admin_name']);
    $adminEmail  = strtolower(trim((string)$form['admin_email']));
    $adminPass   = (string)$form['admin_pass'];

    if ($appName === '' || $appUrl === '') {
        $errors[] = 'El nombre y la URL de la aplicación son obligatorios.';
    }
    if ($dbName === '' || $dbUser === '') {
        $errors[] = 'El nombre de la base de datos y el usuario son obligatorios.';
    }
    if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Ingresa un correo de administrador válido.';
    }
    if (mb_strlen($adminPass) < 8) {
        $errors[] = 'La contraseña del administrador debe tener al menos 8 caracteres.';
    }

    if (empty($errors)) {
        try {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $dbHost, $dbPort, $dbName);
            $pdo = new PDO($dsn, $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+00:00'",
            ]);

            // Crear todas las tablas del esquema consolidado y sembrar The Love Language
            require_once $rootDir . '/src/Core/Schema.php';
            \App\Core\Schema::migrate($pdo);
            \App\Core\Schema::seedLoveLanguage($pdo, $rootDir);

            $now = gmdate('Y-m-d H:i:s');
            $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
            $passHash = password_hash($adminPass, $algo);

            // Insertar o actualizar usuario admin inicial
            $stmt = $pdo->prepare(
                'INSERT INTO users (email, password_hash, first_name, last_name, lang, role, email_verified_at, is_active, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?)
                 ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), role = \'admin\', is_active = 1, updated_at = VALUES(updated_at)'
            );
            $stmt->execute([$adminEmail, $passHash, $adminName, '', $defaultLang, 'admin', $now, $now, $now]);

            // Ajustes base
            $defaultSettings = [
                ['site_name', $appName],
                ['default_lang', $defaultLang],
                ['smtp_enabled', 'no'],
                ['smtp_host', ''],
                ['smtp_port', '587'],
                ['smtp_encryption', 'tls'],
                ['smtp_username', ''],
                ['smtp_password', ''],
                ['smtp_from_email', $adminEmail],
                ['smtp_from_name', $appName],
                ['schema_version', '1.0.0'],
            ];
            $setStmt = $pdo->prepare(
                'INSERT INTO settings (option_key, option_value, is_encrypted, updated_at)
                 VALUES (?, ?, 0, ?)
                 ON DUPLICATE KEY UPDATE option_value = VALUES(option_value), updated_at = VALUES(updated_at)'
            );
            foreach ($defaultSettings as [$k, $v]) {
                $setStmt->execute([$k, $v, $now]);
            }

            // Generar APP_KEY y escribir config/config.php
            $appKey = bin2hex(random_bytes(32));
            $configPhp = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export([
                'app' => [
                    'name'         => $appName,
                    'url'          => $appUrl,
                    'base_path'    => $basePath,
                    'env'          => 'production',
                    'debug'        => false,
                    'timezone'     => 'UTC',
                    'default_lang' => $defaultLang,
                    'key'          => $appKey,
                ],
                'db' => [
                    'host'     => $dbHost,
                    'port'     => $dbPort,
                    'database' => $dbName,
                    'username' => $dbUser,
                    'password' => $dbPass,
                    'charset'  => 'utf8mb4',
                ],
            ], true) . ";\n";

            if (file_put_contents($configFile, $configPhp, LOCK_EX) === false) {
                throw new RuntimeException('No se pudo escribir config/config.php.');
            }
            @chmod($configFile, 0600);

            // Crear subdirectorios privados de almacenamiento
            foreach (['storage/cache', 'storage/logs', 'storage/private/receipts'] as $sub) {
                $dir = $rootDir . '/' . $sub;
                if (!is_dir($dir)) {
                    @mkdir($dir, 0750, true);
                }
            }
            $privHt = $rootDir . '/storage/private/.htaccess';
            if (!is_file($privHt)) {
                @file_put_contents($privHt, "Require all denied\nDeny from all\n");
            }

            $installed = true;
        } catch (Throwable $e) {
            $errors[] = 'Error durante la instalación: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalador — Plataforma Multi-Test</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #F5F4FA; color: #1E293B; line-height: 1.5; padding: 16px; }
        .card { max-width: 560px; margin: 24px auto; background: #FFF; border-radius: 20px; padding: 24px; box-shadow: 0 8px 30px rgba(15, 23, 42, 0.08); border: 1px solid #E2E8F0; }
        h1 { margin: 0 0 8px; font-size: 1.5rem; }
        h2 { margin: 24px 0 12px; font-size: 1.05rem; color: #334155; border-bottom: 1px solid #E2E8F0; padding-bottom: 6px; }
        p.sub { margin: 0 0 20px; color: #64748B; font-size: 0.92rem; }
        .checks { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 16px; }
        .check { font-size: 0.85rem; padding: 8px 10px; border-radius: 10px; background: #F8FAFC; border: 1px solid #E2E8F0; display: flex; justify-content: space-between; }
        .ok { color: #059669; font-weight: 700; }
        .fail { color: #DC2626; font-weight: 700; }
        .field { margin-bottom: 14px; }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 5px; color: #334155; }
        input, select { width: 100%; padding: 12px 14px; border-radius: 12px; border: 1px solid #CBD5E1; font-size: 0.95rem; }
        input:focus, select:focus { outline: none; border-color: #6258E8; }
        .row { display: grid; grid-template-columns: 1fr; gap: 12px; }
        @media (min-width: 520px) { .row { grid-template-columns: 1fr 1fr; } }
        .btn { width: 100%; padding: 14px; border: 0; border-radius: 999px; background: #6258E8; color: #FFF; font-size: 1rem; font-weight: 700; cursor: pointer; margin-top: 12px; }
        .btn:hover { background: #5146D6; }
        .alert { padding: 12px 14px; border-radius: 12px; margin-bottom: 16px; font-size: 0.9rem; }
        .alert-err { background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; }
        .alert-ok { background: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Instalación Inicial — SelfDiscovery</h1>
        <p class="sub">Configura la base de datos MySQL y la cuenta administradora principal. Al ingresar por primera vez se completará el catálogo de 34 evaluaciones automáticamente.</p>

        <?php if ($installed): ?>
            <div class="alert alert-ok">
                <strong>¡Instalación completada con éxito!</strong><br>
                Se creó <code>config/config.php</code>, el esquema completo de base de datos y la cuenta administradora.
            </div>
            <div class="alert alert-err">
                <strong>Acción de seguridad obligatoria:</strong> Elimina el archivo <code><?php echo htmlspecialchars($selfFile, ENT_QUOTES, 'UTF-8'); ?></code> de tu servidor ahora mismo.
            </div>
            <a class="btn" style="display:block;text-align:center;text-decoration:none;" href="<?php echo htmlspecialchars($form['app_url'] . '/', ENT_QUOTES, 'UTF-8'); ?>">Ir a la Web Pública →</a>
        <?php else: ?>
            <h2>1. Requisitos del Servidor</h2>
            <div class="checks">
                <?php foreach ($checks as $label => $pass): ?>
                    <div class="check">
                        <span><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="<?php echo $pass ? 'ok' : 'fail'; ?>"><?php echo $pass ? 'OK' : 'ERROR'; ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-err">
                    <?php foreach ($errors as $err): ?>
                        <div>• <?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" autocomplete="off">
                <h2>2. Aplicación</h2>
                <div class="row">
                    <div class="field">
                        <label for="app_name">Nombre del sitio</label>
                        <input id="app_name" name="app_name" required value="<?php echo htmlspecialchars((string)$form['app_name'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="field">
                        <label for="default_lang">Idioma por defecto</label>
                        <select id="default_lang" name="default_lang">
                            <option value="en" <?php echo $form['default_lang'] === 'en' ? 'selected' : ''; ?>>English (en)</option>
                            <option value="es" <?php echo $form['default_lang'] === 'es' ? 'selected' : ''; ?>>Español (es)</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="field">
                        <label for="app_url">URL Pública (sin / final)</label>
                        <input id="app_url" name="app_url" required value="<?php echo htmlspecialchars((string)$form['app_url'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="field">
                        <label for="base_path">Subcarpeta (vacío si está en raíz)</label>
                        <input id="base_path" name="base_path" value="<?php echo htmlspecialchars((string)$form['base_path'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                </div>

                <h2>3. Base de Datos MySQL / MariaDB</h2>
                <div class="row">
                    <div class="field">
                        <label for="db_host">Host</label>
                        <input id="db_host" name="db_host" required value="<?php echo htmlspecialchars((string)$form['db_host'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="field">
                        <label for="db_port">Puerto</label>
                        <input id="db_port" name="db_port" required value="<?php echo htmlspecialchars((string)$form['db_port'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                </div>
                <div class="field">
                    <label for="db_name">Nombre de Base de Datos</label>
                    <input id="db_name" name="db_name" required value="<?php echo htmlspecialchars((string)$form['db_name'], ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="row">
                    <div class="field">
                        <label for="db_user">Usuario BD</label>
                        <input id="db_user" name="db_user" required value="<?php echo htmlspecialchars((string)$form['db_user'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="field">
                        <label for="db_pass">Contraseña BD</label>
                        <input id="db_pass" name="db_pass" type="password" value="">
                    </div>
                </div>

                <h2>4. Cuenta Administrador Inicial</h2>
                <div class="row">
                    <div class="field">
                        <label for="admin_name">Nombre</label>
                        <input id="admin_name" name="admin_name" required value="<?php echo htmlspecialchars((string)$form['admin_name'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="field">
                        <label for="admin_email">Email Admin</label>
                        <input id="admin_email" name="admin_email" type="email" required value="<?php echo htmlspecialchars((string)$form['admin_email'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                </div>
                <div class="field">
                    <label for="admin_pass">Contraseña (mínimo 8 caracteres)</label>
                    <input id="admin_pass" name="admin_pass" type="password" minlength="8" required>
                </div>

                <button class="btn" type="submit" <?php echo $allChecksOk ? '' : 'disabled'; ?>>Instalar Plataforma</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>

