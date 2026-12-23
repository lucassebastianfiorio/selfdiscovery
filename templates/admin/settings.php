<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;
use App\Core\Settings;

$app     = App::getInstance();
$lang    = I18n::getInstance()->lang();
$isEs    = $lang === 'es';
$section = $section ?? 'stripe';

$tabs = [
    'stripe'        => $isEs ? '1. Stripe (USD)' : '1. Stripe (USD)',
    'mercadopago'   => $isEs ? '2. MercadoPago' : '2. MercadoPago',
    'bank_transfer' => $isEs ? '3. Transferencia Bancaria' : '3. Bank Transfer',
    'smtp'          => $isEs ? '4. Correo / SMTP' : '4. Email / SMTP',
    'system'        => $isEs ? '5. Sistema y BD' : '5. System & DB',
    'audit'         => $isEs ? '6. Auditoría' : '6. Audit Logs',
];
?>
<div class="admin-page-head">
    <div>
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?php echo Security::e($app->url('/admin', $lang)); ?>">Admin</a>
            <span class="sep">/</span>
            <span><?php echo $isEs ? 'Configuración' : 'Settings'; ?></span>
        </nav>
        <h1><?php echo $isEs ? 'Configuración del Sistema' : 'System Settings'; ?></h1>
        <p class="body-sm text-secondary" style="margin:0;">
            <?php echo $isEs
                ? 'Credenciales cifradas (AES-256-GCM), pasarelas de pago, correo saliente, diagnóstico y auditoría.'
                : 'Encrypted credentials (AES-256-GCM), payment gateways, outgoing email, diagnostics, and audit trail.'; ?>
        </p>
    </div>
</div>

<!-- Topic Tabs -->
<nav class="tabs-bar" aria-label="<?php echo $isEs ? 'Secciones de configuración' : 'Settings sections'; ?>">
    <?php foreach ($tabs as $key => $label): ?>
        <a class="tab-link <?php echo $section === $key ? 'active' : ''; ?>"
           href="<?php echo Security::e($app->url('/admin/settings?section=' . $key, $lang)); ?>">
            <?php echo Security::e($label); ?>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($section === 'stripe'): ?>
    <div class="admin-grid-2">
        <div class="card">
            <h2>Stripe Checkout (USD)</h2>
            <p class="body-sm text-secondary">
                <?php echo $isEs
                    ? 'Deja en blanco los campos de clave secreta si deseas conservar el valor cifrado actual.'
                    : 'Leave secret key fields blank to keep the currently stored encrypted value.'; ?>
            </p>
            <form method="post" action="<?php echo Security::e($app->url('/admin/settings/save', $lang)); ?>">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <input type="hidden" name="section" value="stripe">

                <div class="form-field">
                    <label class="form-label" for="stripe_mode"><?php echo $isEs ? 'Entorno de Stripe' : 'Stripe Mode'; ?></label>
                    <select class="form-input" id="stripe_mode" name="stripe_mode">
                        <option value="test" <?php echo Settings::get('stripe_mode', 'test') === 'test' ? 'selected' : ''; ?>><?php echo $isEs ? 'Pruebas (Test)' : 'Test'; ?></option>
                        <option value="live" <?php echo Settings::get('stripe_mode', 'test') === 'live' ? 'selected' : ''; ?>><?php echo $isEs ? 'Producción (Live)' : 'Live'; ?></option>
                    </select>
                </div>
                <div class="form-field">
                    <label class="form-label" for="stripe_secret_test"><?php echo $isEs ? 'Secret Key (Test)' : 'Stripe Secret Key (Test)'; ?></label>
                    <input class="form-input" id="stripe_secret_test" name="stripe_secret_test" type="password" placeholder="sk_test_...">
                </div>
                <div class="form-field">
                    <label class="form-label" for="stripe_webhook_test"><?php echo $isEs ? 'Webhook Secret (Test)' : 'Stripe Webhook Secret (Test)'; ?></label>
                    <input class="form-input" id="stripe_webhook_test" name="stripe_webhook_test" type="password" placeholder="whsec_...">
                </div>
                <div class="form-field">
                    <label class="form-label" for="stripe_secret_live"><?php echo $isEs ? 'Secret Key (Live)' : 'Stripe Secret Key (Live)'; ?></label>
                    <input class="form-input" id="stripe_secret_live" name="stripe_secret_live" type="password" placeholder="sk_live_...">
                </div>
                <div class="form-field">
                    <label class="form-label" for="stripe_webhook_live"><?php echo $isEs ? 'Webhook Secret (Live)' : 'Stripe Webhook Secret (Live)'; ?></label>
                    <input class="form-input" id="stripe_webhook_live" name="stripe_webhook_live" type="password" placeholder="whsec_...">
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <?php echo Icons::svg('check-circle', 15); ?>
                    <span><?php echo $isEs ? 'Guardar Configuración de Stripe' : 'Save Stripe Settings'; ?></span>
                </button>
            </form>
        </div>

        <div class="card" style="align-self: start;">
            <h2><?php echo $isEs ? 'Webhook y Prueba de Conexión' : 'Webhook & Connection Test'; ?></h2>
            <p class="body-sm text-secondary"><?php echo $isEs ? 'Registra esta URL en tu panel de Stripe para eventos checkout.session.completed:' : 'Register this URL in your Stripe dashboard for checkout.session.completed events:'; ?></p>
            <div style="background: var(--surface-secondary); border: 1px solid var(--border); border-radius: var(--radius-md); padding: var(--space-3); margin-bottom: var(--space-5); word-break: break-all;">
                <code><?php echo Security::e($app->url('/api/v1/webhooks/stripe')); ?></code>
            </div>

            <form method="post" action="<?php echo Security::e($app->url('/admin/settings/test', $lang)); ?>">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <input type="hidden" name="gateway" value="stripe">
                <input type="hidden" name="section" value="stripe">
                <button type="submit" class="btn btn-outline">
                    <?php echo Icons::svg('credit-card', 15); ?>
                    <span><?php echo $isEs ? 'Probar Conexión con Stripe' : 'Test Stripe Connection'; ?></span>
                </button>
            </form>
        </div>
    </div>

<?php elseif ($section === 'mercadopago'): ?>
    <div class="admin-grid-2">
        <div class="card">
            <h2>MercadoPago Checkout Pro</h2>
            <p class="body-sm text-secondary">
                <?php echo $isEs
                    ? 'Configura los tokens de acceso para pagos en moneda local (ARS, etc.). Deja los campos secretos vacíos para mantener el valor actual.'
                    : 'Configure access tokens for local currency payments (ARS, etc.). Leave secret fields blank to keep the current value.'; ?>
            </p>
            <form method="post" action="<?php echo Security::e($app->url('/admin/settings/save', $lang)); ?>">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <input type="hidden" name="section" value="mercadopago">

                <div class="form-field">
                    <label class="form-label" for="mp_mode"><?php echo $isEs ? 'Entorno de MercadoPago' : 'MercadoPago Mode'; ?></label>
                    <select class="form-input" id="mp_mode" name="mp_mode">
                        <option value="sandbox" <?php echo Settings::get('mp_mode', 'sandbox') === 'sandbox' ? 'selected' : ''; ?>>Sandbox</option>
                        <option value="live" <?php echo Settings::get('mp_mode', 'sandbox') === 'live' ? 'selected' : ''; ?>><?php echo $isEs ? 'Producción (Live)' : 'Live'; ?></option>
                    </select>
                </div>
                <div class="form-field">
                    <label class="form-label" for="mp_access_token_sandbox">Access Token (Sandbox)</label>
                    <input class="form-input" id="mp_access_token_sandbox" name="mp_access_token_sandbox" type="password">
                </div>
                <div class="form-field">
                    <label class="form-label" for="mp_webhook_secret_sandbox">Webhook Secret (Sandbox)</label>
                    <input class="form-input" id="mp_webhook_secret_sandbox" name="mp_webhook_secret_sandbox" type="password">
                </div>
                <div class="form-field">
                    <label class="form-label" for="mp_access_token_live">Access Token (Live)</label>
                    <input class="form-input" id="mp_access_token_live" name="mp_access_token_live" type="password">
                </div>
                <div class="form-field">
                    <label class="form-label" for="mp_webhook_secret_live">Webhook Secret (Live)</label>
                    <input class="form-input" id="mp_webhook_secret_live" name="mp_webhook_secret_live" type="password">
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <?php echo Icons::svg('check-circle', 15); ?>
                    <span><?php echo $isEs ? 'Guardar Configuración de MercadoPago' : 'Save MercadoPago Settings'; ?></span>
                </button>
            </form>
        </div>

        <div class="card" style="align-self: start;">
            <h2><?php echo $isEs ? 'Webhook y Prueba de Conexión' : 'Webhook & Connection Test'; ?></h2>
            <p class="body-sm text-secondary"><?php echo $isEs ? 'Configura esta URL de notificaciones IPN / Webhooks en tu aplicación de MercadoPago:' : 'Configure this notification URL in your MercadoPago application:'; ?></p>
            <div style="background: var(--surface-secondary); border: 1px solid var(--border); border-radius: var(--radius-md); padding: var(--space-3); margin-bottom: var(--space-5); word-break: break-all;">
                <code><?php echo Security::e($app->url('/api/v1/webhooks/mercadopago')); ?></code>
            </div>

            <form method="post" action="<?php echo Security::e($app->url('/admin/settings/test', $lang)); ?>">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <input type="hidden" name="gateway" value="mercadopago">
                <input type="hidden" name="section" value="mercadopago">
                <button type="submit" class="btn btn-outline">
                    <?php echo Icons::svg('credit-card', 15); ?>
                    <span><?php echo $isEs ? 'Probar Conexión con MercadoPago' : 'Test MercadoPago Connection'; ?></span>
                </button>
            </form>
        </div>
    </div>

<?php elseif ($section === 'bank_transfer'): ?>
    <div class="card" style="max-width: 780px;">
        <h2><?php echo $isEs ? 'Datos de Transferencia Bancaria' : 'Bank Transfer Details'; ?></h2>
        <p class="body-sm text-secondary"><?php echo $isEs ? 'Esta información se mostrará a los usuarios cuando elijan pagar por transferencia bancaria.' : 'This information will be shown to users who choose to pay by bank transfer.'; ?></p>
        <form method="post" action="<?php echo Security::e($app->url('/admin/settings/save', $lang)); ?>">
            <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
            <input type="hidden" name="section" value="bank_transfer">

            <div class="form-field">
                <label class="form-label" for="bank_transfer_enabled"><?php echo $isEs ? 'Habilitar Transferencia Bancaria' : 'Enable Bank Transfer'; ?></label>
                <select class="form-input" id="bank_transfer_enabled" name="bank_transfer_enabled">
                    <option value="no" <?php echo Settings::get('bank_transfer_enabled', 'no') === 'no' ? 'selected' : ''; ?>>No</option>
                    <option value="yes" <?php echo Settings::get('bank_transfer_enabled', 'no') === 'yes' ? 'selected' : ''; ?>><?php echo $isEs ? 'Sí' : 'Yes'; ?></option>
                </select>
            </div>
            <div class="admin-grid-2">
                <div class="form-field">
                    <label class="form-label" for="bank_transfer_bank_name"><?php echo $isEs ? 'Banco / Entidad' : 'Bank Name'; ?></label>
                    <input class="form-input" id="bank_transfer_bank_name" name="bank_transfer_bank_name" value="<?php echo Security::e((string)Settings::get('bank_transfer_bank_name', '')); ?>">
                </div>
                <div class="form-field">
                    <label class="form-label" for="bank_transfer_holder"><?php echo $isEs ? 'Titular de la Cuenta' : 'Account Holder'; ?></label>
                    <input class="form-input" id="bank_transfer_holder" name="bank_transfer_holder" value="<?php echo Security::e((string)Settings::get('bank_transfer_holder', '')); ?>">
                </div>
            </div>
            <div class="admin-grid-2">
                <div class="form-field">
                    <label class="form-label" for="bank_transfer_account">CBU / CVU / IBAN</label>
                    <input class="form-input" id="bank_transfer_account" name="bank_transfer_account" value="<?php echo Security::e((string)Settings::get('bank_transfer_account', '')); ?>">
                </div>
                <div class="form-field">
                    <label class="form-label" for="bank_transfer_alias">Alias</label>
                    <input class="form-input" id="bank_transfer_alias" name="bank_transfer_alias" value="<?php echo Security::e((string)Settings::get('bank_transfer_alias', '')); ?>">
                </div>
            </div>
            <div class="form-field">
                <label class="form-label" for="bank_transfer_tax_id">CUIT / Tax ID</label>
                <input class="form-input" id="bank_transfer_tax_id" name="bank_transfer_tax_id" value="<?php echo Security::e((string)Settings::get('bank_transfer_tax_id', '')); ?>">
            </div>
            <div class="form-field">
                <label class="form-label" for="bank_transfer_usd_details"><?php echo $isEs ? 'Datos adicionales para transferencias en USD (opcional)' : 'Additional USD Wire / Transfer Details (optional)'; ?></label>
                <textarea class="form-input" id="bank_transfer_usd_details" name="bank_transfer_usd_details"><?php echo Security::e((string)Settings::get('bank_transfer_usd_details', '')); ?></textarea>
            </div>
            <div class="admin-grid-2">
                <div class="form-field">
                    <label class="form-label" for="bank_transfer_instructions_es"><?php echo $isEs ? 'Instrucciones (ES)' : 'Instructions (ES)'; ?></label>
                    <textarea class="form-input" id="bank_transfer_instructions_es" name="bank_transfer_instructions_es"><?php echo Security::e((string)Settings::get('bank_transfer_instructions_es', '')); ?></textarea>
                </div>
                <div class="form-field">
                    <label class="form-label" for="bank_transfer_instructions_en"><?php echo $isEs ? 'Instrucciones (EN)' : 'Instructions (EN)'; ?></label>
                    <textarea class="form-input" id="bank_transfer_instructions_en" name="bank_transfer_instructions_en"><?php echo Security::e((string)Settings::get('bank_transfer_instructions_en', '')); ?></textarea>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">
                <?php echo Icons::svg('check-circle', 15); ?>
                <span><?php echo $isEs ? 'Guardar Datos de Transferencia' : 'Save Bank Transfer Settings'; ?></span>
            </button>
        </form>
    </div>

<?php elseif ($section === 'smtp'): ?>
    <div class="admin-grid-2">
        <div class="card">
            <h2><?php echo $isEs ? 'Servidor de Correo (SMTP / PHPMailer)' : 'Outgoing Email (SMTP / PHPMailer)'; ?></h2>
            <form method="post" action="<?php echo Security::e($app->url('/admin/settings/save', $lang)); ?>">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <input type="hidden" name="section" value="smtp">

                <div class="form-field">
                    <label class="form-label" for="smtp_enabled"><?php echo $isEs ? 'Habilitar SMTP' : 'Enable SMTP'; ?></label>
                    <select class="form-input" id="smtp_enabled" name="smtp_enabled">
                        <option value="no" <?php echo Settings::get('smtp_enabled', 'no') === 'no' ? 'selected' : ''; ?>><?php echo $isEs ? 'No' : 'No'; ?></option>
                        <option value="yes" <?php echo Settings::get('smtp_enabled', 'no') === 'yes' ? 'selected' : ''; ?>><?php echo $isEs ? 'Sí' : 'Yes'; ?></option>
                    </select>
                </div>
                <div class="admin-grid-2">
                    <div class="form-field">
                        <label class="form-label" for="smtp_host"><?php echo $isEs ? 'Servidor (Host)' : 'SMTP Host'; ?></label>
                        <input class="form-input" id="smtp_host" name="smtp_host" value="<?php echo Security::e((string)Settings::get('smtp_host', '')); ?>">
                    </div>
                    <div class="form-field">
                        <label class="form-label" for="smtp_port"><?php echo $isEs ? 'Puerto' : 'SMTP Port'; ?></label>
                        <input class="form-input" id="smtp_port" name="smtp_port" value="<?php echo Security::e((string)Settings::get('smtp_port', '587')); ?>">
                    </div>
                </div>
                <div class="form-field">
                    <label class="form-label" for="smtp_encryption"><?php echo $isEs ? 'Cifrado' : 'Encryption'; ?></label>
                    <select class="form-input" id="smtp_encryption" name="smtp_encryption">
                        <option value="tls" <?php echo Settings::get('smtp_encryption', 'tls') === 'tls' ? 'selected' : ''; ?>>TLS (587)</option>
                        <option value="ssl" <?php echo Settings::get('smtp_encryption', 'tls') === 'ssl' ? 'selected' : ''; ?>>SSL (465)</option>
                        <option value="none" <?php echo Settings::get('smtp_encryption', 'tls') === 'none' ? 'selected' : ''; ?>><?php echo $isEs ? 'Ninguno' : 'None'; ?></option>
                    </select>
                </div>
                <div class="form-field">
                    <label class="form-label" for="smtp_username"><?php echo $isEs ? 'Usuario SMTP' : 'SMTP Username'; ?></label>
                    <input class="form-input" id="smtp_username" name="smtp_username" value="<?php echo Security::e((string)Settings::get('smtp_username', '')); ?>">
                </div>
                <div class="form-field">
                    <label class="form-label" for="smtp_password"><?php echo $isEs ? 'Contraseña SMTP (dejar en blanco para mantener)' : 'SMTP Password (leave blank to keep)'; ?></label>
                    <input class="form-input" id="smtp_password" name="smtp_password" type="password">
                </div>
                <div class="admin-grid-2">
                    <div class="form-field">
                        <label class="form-label" for="smtp_from_email"><?php echo $isEs ? 'Email Remitente' : 'From Email'; ?></label>
                        <input class="form-input" id="smtp_from_email" name="smtp_from_email" value="<?php echo Security::e((string)Settings::get('smtp_from_email', '')); ?>">
                    </div>
                    <div class="form-field">
                        <label class="form-label" for="smtp_from_name"><?php echo $isEs ? 'Nombre Remitente' : 'From Name'; ?></label>
                        <input class="form-input" id="smtp_from_name" name="smtp_from_name" value="<?php echo Security::e((string)Settings::get('smtp_from_name', '')); ?>">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <?php echo Icons::svg('check-circle', 15); ?>
                    <span><?php echo $isEs ? 'Guardar Configuración SMTP' : 'Save SMTP Settings'; ?></span>
                </button>
            </form>
        </div>

        <div class="card" style="align-self: start;">
            <h2><?php echo $isEs ? 'Enviar Correo de Prueba' : 'Send Test Email'; ?></h2>
            <p class="body-sm text-secondary">
                <?php echo $isEs
                    ? 'Verifica que los correos transaccionales (recibos, invitaciones y recuperación de clave) se entreguen correctamente.'
                    : 'Verify that transactional emails (receipts, invitations, password resets) are delivered properly.'; ?>
            </p>
            <form method="post" action="<?php echo Security::e($app->url('/admin/settings/test', $lang)); ?>" style="display:flex; gap: var(--space-2); flex-wrap:wrap;">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <input type="hidden" name="gateway" value="smtp">
                <input type="hidden" name="section" value="smtp">
                <input class="form-input" style="flex:1; min-width:220px;" name="test_email" type="email" required placeholder="test@example.com">
                <button type="submit" class="btn btn-outline">
                    <?php echo $isEs ? 'Enviar Prueba' : 'Send Test'; ?>
                </button>
            </form>
        </div>
    </div>

<?php elseif ($section === 'system'): ?>
    <div class="admin-grid-2">
        <div class="card">
            <h2><?php echo $isEs ? 'Base de Datos y Esquema' : 'Database & Schema'; ?></h2>
            <p class="body-sm text-secondary">
                <?php echo $isEs
                    ? 'Ejecuta una verificación idempotente del esquema MySQL y sincroniza los datos semilla si faltan.'
                    : 'Run an idempotent MySQL schema check and sync default seed data if missing.'; ?>
            </p>
            <div style="display:flex; align-items:center; gap: var(--space-3); margin-bottom: var(--space-4);">
                <span class="badge badge-info">Schema v<?php echo Security::e((string)Settings::get('schema_version', '4.0.0')); ?></span>
                <span class="badge badge-muted">PHP <?php echo Security::e(PHP_VERSION); ?></span>
            </div>
            <form method="post" action="<?php echo Security::e($app->url('/admin/settings/test', $lang)); ?>">
                <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
                <input type="hidden" name="gateway" value="db">
                <input type="hidden" name="section" value="system">
                <button type="submit" class="btn btn-primary">
                    <?php echo Icons::svg('shield', 15); ?>
                    <span><?php echo $isEs ? 'Verificar / Actualizar Base de Datos' : 'Verify / Upgrade Database'; ?></span>
                </button>
            </form>
        </div>

        <div class="card">
            <h2><?php echo $isEs ? 'Endpoints de Webhooks' : 'Webhook Endpoints'; ?></h2>
            <div class="form-field">
                <label class="form-label">Stripe Webhook</label>
                <div style="background: var(--surface-secondary); border: 1px solid var(--border); border-radius: var(--radius-md); padding: var(--space-2) var(--space-3); word-break: break-all;">
                    <code><?php echo Security::e($app->url('/api/v1/webhooks/stripe')); ?></code>
                </div>
            </div>
            <div class="form-field" style="margin-bottom:0;">
                <label class="form-label">MercadoPago Webhook</label>
                <div style="background: var(--surface-secondary); border: 1px solid var(--border); border-radius: var(--radius-md); padding: var(--space-2) var(--space-3); word-break: break-all;">
                    <code><?php echo Security::e($app->url('/api/v1/webhooks/mercadopago')); ?></code>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($section === 'audit'): ?>
    <div class="card">
        <h2><?php echo $isEs ? 'Registro de Auditoría Administrativa' : 'Administrative Audit Logs'; ?></h2>
        <?php if (empty($auditLogs)): ?>
            <div class="empty-state"><p style="margin:0;"><?php echo $isEs ? 'Sin registros todavía.' : 'No audit logs yet.'; ?></p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><?php echo $isEs ? 'Acción' : 'Action'; ?></th>
                            <th><?php echo $isEs ? 'Entidad' : 'Entity'; ?></th>
                            <th><?php echo $isEs ? 'Anterior → Nuevo' : 'Old → New'; ?></th>
                            <th><?php echo $isEs ? 'Fecha (UTC)' : 'Date (UTC)'; ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($auditLogs as $log): ?>
                            <tr>
                                <td><code><?php echo Security::e((string)$log['action']); ?></code></td>
                                <td><?php echo Security::e((string)$log['entity_type']); ?> #<?php echo Security::e((string)($log['entity_id'] ?? '-')); ?></td>
                                <td class="caption" style="max-width:340px; word-break:break-word;">
                                    <?php if (!empty($log['old_values_json']) || !empty($log['new_values_json'])): ?>
                                        <span class="text-muted"><?php echo Security::e((string)($log['old_values_json'] ?? '—')); ?></span>
                                        &rarr;
                                        <strong><?php echo Security::e((string)($log['new_values_json'] ?? '—')); ?></strong>
                                    <?php else: ?>
                                        &mdash;
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted"><?php echo Security::e((string)$log['created_at']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
