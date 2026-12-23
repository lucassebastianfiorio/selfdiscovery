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
            <a href="<?php echo Security::e($app->url('/admin/users/' . $u['id'], $lang)); ?>">#<?php echo (int)$u['id']; ?></a>
            <span class="sep">/</span>
            <span><?php echo $isEs ? 'Editar' : 'Edit'; ?></span>
        </nav>
        <h1><?php echo $isEs ? 'Editar Usuario #' . (int)$u['id'] : 'Edit User #' . (int)$u['id']; ?></h1>
    </div>
    <a class="btn btn-outline btn-sm" href="<?php echo Security::e($app->url('/admin/users/' . $u['id'], $lang)); ?>">
        <?php echo Icons::svg('arrow-left', 14); ?>
        <span><?php echo $isEs ? 'Volver al Perfil' : 'Back to Profile'; ?></span>
    </a>
</div>

<div class="card" style="max-width: 640px;">
    <form method="post" action="<?php echo Security::e($app->url('/admin/users/' . $u['id'] . '/edit', $lang)); ?>">
        <input type="hidden" name="_csrf" value="<?php echo Security::e(Security::csrfToken()); ?>">

        <div class="admin-grid-2">
            <div class="form-field">
                <label class="form-label" for="first_name"><?php echo $isEs ? 'Nombre' : 'First Name'; ?></label>
                <input class="form-input" id="first_name" name="first_name" required value="<?php echo Security::e((string)$u['first_name']); ?>">
            </div>
            <div class="form-field">
                <label class="form-label" for="last_name"><?php echo $isEs ? 'Apellido' : 'Last Name'; ?></label>
                <input class="form-input" id="last_name" name="last_name" value="<?php echo Security::e((string)$u['last_name']); ?>">
            </div>
        </div>

        <div class="form-field">
            <label class="form-label" for="email">Email</label>
            <input class="form-input" id="email" name="email" type="email" required value="<?php echo Security::e((string)$u['email']); ?>">
        </div>

        <div class="admin-grid-2">
            <div class="form-field">
                <label class="form-label" for="lang"><?php echo $isEs ? 'Idioma' : 'Language'; ?></label>
                <select class="form-input" id="lang" name="lang">
                    <option value="es" <?php echo $u['lang'] === 'es' ? 'selected' : ''; ?>>Español (ES)</option>
                    <option value="en" <?php echo $u['lang'] === 'en' ? 'selected' : ''; ?>>English (EN)</option>
                </select>
            </div>
            <div class="form-field">
                <label class="form-label" for="role"><?php echo $isEs ? 'Rol' : 'Role'; ?></label>
                <select class="form-input" id="role" name="role">
                    <option value="user" <?php echo $u['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                    <option value="admin" <?php echo $u['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>
        </div>

        <div style="display:flex; gap: var(--space-3); margin-top: var(--space-4);">
            <button type="submit" class="btn btn-primary">
                <?php echo Icons::svg('check-circle', 15); ?>
                <span><?php echo $isEs ? 'Guardar Cambios' : 'Save Changes'; ?></span>
            </button>
            <a class="btn btn-outline" href="<?php echo Security::e($app->url('/admin/users/' . $u['id'], $lang)); ?>"><?php echo $isEs ? 'Cancelar' : 'Cancel'; ?></a>
        </div>
    </form>
</div>

