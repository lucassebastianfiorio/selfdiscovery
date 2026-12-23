<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app    = App::getInstance();
$lang   = I18n::getInstance()->lang();
$isEs   = $lang === 'es';
$e      = $entitlement ?? null;
$isEdit = $e !== null;
?>
<div class="admin-page-head">
    <div>
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?php echo Security::e($app->url('/admin', $lang)); ?>">Admin</a>
            <span class="sep">/</span>
            <a href="<?php echo Security::e($app->url('/admin/entitlements', $lang)); ?>"><?php echo $isEs ? 'Permisos' : 'Entitlements'; ?></a>
            <span class="sep">/</span>
            <span><?php echo $isEdit ? ($isEs ? 'Editar' : 'Edit') : ($isEs ? 'Otorgar' : 'Grant'); ?></span>
        </nav>
        <h1><?php echo $isEdit ? ($isEs ? 'Editar Permiso #' . (int)$e['id'] : 'Edit Entitlement #' . (int)$e['id']) : ($isEs ? 'Otorgar Permiso de Acceso' : 'Grant Access Entitlement'); ?></h1>
    </div>
    <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/admin/entitlements', $lang)); ?>">
        <?php echo Icons::svg('arrow-left', 14); ?>
        <span><?php echo $isEs ? 'Volver al listado' : 'Back to list'; ?></span>
    </a>
</div>

<div class="card" style="max-width: 640px;">
    <?php if ($isEdit): ?>
        <form method="post" action="<?php echo Security::e($app->url('/admin/entitlements/' . $e['id'] . '/update', $lang)); ?>">
            <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">

            <div class="form-field">
                <label class="form-label"><?php echo $isEs ? 'Usuario' : 'User'; ?></label>
                <input class="form-input" disabled value="<?php echo Security::e((string)$e['email']); ?>">
            </div>
            <div class="form-field">
                <label class="form-label"><?php echo $isEs ? 'Tipo' : 'Type'; ?></label>
                <input class="form-input" disabled value="<?php echo Security::e((string)$e['entitlement_type']); ?>">
            </div>
            <div class="form-field">
                <label class="form-label" for="status"><?php echo $isEs ? 'Estado' : 'Status'; ?></label>
                <select class="form-input" id="status" name="status">
                    <?php foreach (['active', 'revoked', 'expired'] as $st): ?>
                        <option value="<?php echo $st; ?>" <?php echo $e['status'] === $st ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-field">
                <label class="form-label" for="expires_at"><?php echo $isEs ? 'Vencimiento UTC (vacío = Permanente)' : 'Expires At UTC (blank = Permanent)'; ?></label>
                <input class="form-input" id="expires_at" type="datetime-local" name="expires_at" value="<?php echo !empty($e['expires_at']) ? Security::e(str_replace(' ', 'T', substr((string)$e['expires_at'], 0, 16))) : ''; ?>">
            </div>
            <div class="form-field">
                <label class="form-label" for="revoked_reason"><?php echo $isEs ? 'Motivo / Nota' : 'Reason / Note'; ?></label>
                <input class="form-input" id="revoked_reason" name="revoked_reason" value="<?php echo Security::e((string)($e['revoked_reason'] ?? '')); ?>">
            </div>
            <div style="display:flex; gap: var(--space-3);">
                <button type="submit" class="btn btn-primary"><?php echo $isEs ? 'Guardar Cambios' : 'Save Changes'; ?></button>
                <a class="btn btn-outline" href="<?php echo Security::e($app->url('/admin/entitlements', $lang)); ?>"><?php echo $isEs ? 'Cancelar' : 'Cancel'; ?></a>
            </div>
        </form>
    <?php else: ?>
        <p class="body-sm text-secondary"><?php echo $isEs ? 'Otorga acceso directamente sin modificar el historial de órdenes.' : 'Grants access directly without altering order history.'; ?></p>
        <form method="post" action="<?php echo Security::e($app->url('/admin/entitlements/grant', $lang)); ?>">
            <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">
            <div class="form-field">
                <label class="form-label" for="email"><?php echo $isEs ? 'Email del Usuario *' : 'User Email *'; ?></label>
                <input class="form-input" id="email" name="email" type="email" required value="<?php echo Security::e((string)($prefillEmail ?? '')); ?>">
            </div>
            <div class="form-field">
                <label class="form-label" for="entitlement_type"><?php echo $isEs ? 'Tipo de Permiso' : 'Entitlement Type'; ?></label>
                <select class="form-input" id="entitlement_type" name="entitlement_type">
                    <option value="test_full_report">test_full_access (FULL Test)</option>
                    <option value="all_tests">all_tests (All Access)</option>
                    <option value="couple_report">couple_report</option>
                    <option value="guide">guide</option>
                    <option value="program">program</option>
                </select>
            </div>
            <div class="form-field">
                <label class="form-label" for="target_id"><?php echo $isEs ? 'Test Objetivo (opcional para all_tests)' : 'Target Test (optional for all_tests)'; ?></label>
                <select class="form-input" id="target_id" name="target_id">
                    <option value="">— <?php echo $isEs ? 'Ninguno / Todos' : 'None / All'; ?> —</option>
                    <?php foreach ($tests as $t): ?>
                        <option value="<?php echo (int)$t['id']; ?>"><?php echo Security::e((string)$t['slug']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-field">
                <label class="form-label" for="duration_days"><?php echo $isEs ? 'Duración en días (vacío = Permanente)' : 'Duration Days (blank = Permanent)'; ?></label>
                <input class="form-input" id="duration_days" name="duration_days" type="number">
            </div>
            <div style="display:flex; gap: var(--space-3);">
                <button type="submit" class="btn btn-primary"><?php echo $isEs ? 'Otorgar Acceso' : 'Grant Access'; ?></button>
                <a class="btn btn-outline" href="<?php echo Security::e($app->url('/admin/entitlements', $lang)); ?>"><?php echo $isEs ? 'Cancelar' : 'Cancel'; ?></a>
            </div>
        </form>
    <?php endif; ?>
</div>

