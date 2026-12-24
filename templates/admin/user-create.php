<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;

$app  = App::getInstance();
$lang = I18n::getInstance()->lang();
$isEs = $lang === 'es';
?>
<div class="admin-page-head">
    <div>
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?php echo Security::e($app->url('/admin', $lang)); ?>">Admin</a>
            <span class="sep">/</span>
            <a href="<?php echo Security::e($app->url('/admin/users', $lang)); ?>"><?php echo $isEs ? 'Usuarios' : 'Users'; ?></a>
            <span class="sep">/</span>
            <span><?php echo $isEs ? 'Nuevo' : 'New'; ?></span>
        </nav>
        <h1><?php echo $isEs ? 'Crear Nuevo Usuario' : 'Create New User'; ?></h1>
        <p class="body-sm text-secondary" style="margin:0;"><?php echo $isEs ? 'Crea una cuenta de usuario común o de administrador.' : 'Create a standard user or administrator account.'; ?></p>
    </div>
    <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/admin/users', $lang)); ?>">
        <?php echo Icons::svg('arrow-left', 14); ?>
        <span><?php echo $isEs ? 'Volver al Listado' : 'Back to List'; ?></span>
    </a>
</div>

<div class="card" style="max-width: 680px;">
    <form method="post" action="<?php echo Security::e($app->url('/admin/users/create', $lang)); ?>" data-prevent-double>
        <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">

        <div class="admin-grid-2">
            <div class="form-field">
                <label class="form-label" for="first_name"><?php echo $isEs ? 'Nombre' : 'First Name'; ?></label>
                <input class="form-input" id="first_name" name="first_name" required maxlength="100" autocomplete="given-name">
            </div>
            <div class="form-field">
                <label class="form-label" for="last_name"><?php echo $isEs ? 'Apellido' : 'Last Name'; ?></label>
                <input class="form-input" id="last_name" name="last_name" maxlength="100" autocomplete="family-name">
            </div>
        </div>

        <div class="form-field">
            <label class="form-label" for="email">Email</label>
            <input class="form-input" id="email" name="email" type="email" required maxlength="255" autocomplete="email">
        </div>

        <div class="admin-grid-2">
            <div class="form-field">
                <label class="form-label" for="password"><?php echo $isEs ? 'Contraseña' : 'Password'; ?></label>
                <div class="password-field-wrap">
                    <input class="form-input" id="password" name="password" type="password" required minlength="8" maxlength="128" autocomplete="new-password">
                    <button type="button" class="password-toggle-btn" data-password-toggle
                            aria-pressed="false"
                            aria-label="<?php echo $isEs ? 'Mostrar contraseña' : 'Show password'; ?>"
                            data-label-show="<?php echo $isEs ? 'Mostrar contraseña' : 'Show password'; ?>"
                            data-label-hide="<?php echo $isEs ? 'Ocultar contraseña' : 'Hide password'; ?>">
                        <span class="icon-eye"><?php echo Icons::svg('eye', 16); ?></span>
                        <span class="icon-eye-off" style="display:none;"><?php echo Icons::svg('eye-off', 16); ?></span>
                    </button>
                </div>
                <span class="caption text-muted"><?php echo $isEs ? 'Mínimo 8 caracteres.' : 'Minimum 8 characters.'; ?></span>
            </div>
            <div class="form-field">
                <label class="form-label" for="password_confirm"><?php echo $isEs ? 'Confirmar Contraseña' : 'Confirm Password'; ?></label>
                <div class="password-field-wrap">
                    <input class="form-input" id="password_confirm" name="password_confirm" type="password" required minlength="8" maxlength="128" autocomplete="new-password">
                    <button type="button" class="password-toggle-btn" data-password-toggle
                            aria-pressed="false"
                            aria-label="<?php echo $isEs ? 'Mostrar contraseña' : 'Show password'; ?>"
                            data-label-show="<?php echo $isEs ? 'Mostrar contraseña' : 'Show password'; ?>"
                            data-label-hide="<?php echo $isEs ? 'Ocultar contraseña' : 'Hide password'; ?>">
                        <span class="icon-eye"><?php echo Icons::svg('eye', 16); ?></span>
                        <span class="icon-eye-off" style="display:none;"><?php echo Icons::svg('eye-off', 16); ?></span>
                    </button>
                </div>
            </div>
        </div>

        <div class="admin-grid-3">
            <div class="form-field">
                <label class="form-label" for="role"><?php echo $isEs ? 'Rol' : 'Role'; ?></label>
                <select class="form-input" id="role" name="role">
                    <option value="user"><?php echo $isEs ? 'Usuario común' : 'Standard User'; ?></option>
                    <option value="admin"><?php echo $isEs ? 'Administrador' : 'Administrator'; ?></option>
                </select>
            </div>
            <div class="form-field">
                <label class="form-label" for="lang"><?php echo $isEs ? 'Idioma' : 'Language'; ?></label>
                <select class="form-input" id="lang" name="lang">
                    <option value="es" <?php echo $isEs ? 'selected' : ''; ?>>Español (ES)</option>
                    <option value="en" <?php echo !$isEs ? 'selected' : ''; ?>>English (EN)</option>
                </select>
            </div>
            <div class="form-field">
                <label class="form-label" for="is_active"><?php echo $isEs ? 'Estado inicial' : 'Initial Status'; ?></label>
                <select class="form-input" id="is_active" name="is_active">
                    <option value="1" selected><?php echo $isEs ? 'Activo' : 'Active'; ?></option>
                    <option value="0"><?php echo $isEs ? 'Bloqueado' : 'Blocked'; ?></option>
                </select>
            </div>
        </div>

        <div style="display:flex; gap: var(--space-3); margin-top: var(--space-4);">
            <button type="submit" class="btn btn-primary">
                <?php echo Icons::svg('check-circle', 15); ?>
                <span><?php echo $isEs ? 'Crear Usuario' : 'Create User'; ?></span>
            </button>
            <a class="btn btn-outline" href="<?php echo Security::e($app->url('/admin/users', $lang)); ?>"><?php echo $isEs ? 'Cancelar' : 'Cancel'; ?></a>
        </div>
    </form>
</div>

