<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Core\Validator;
use App\Models\User;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\PermissionService;

final class AdminUsersController
{
    public function index(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.users.manage');

        $q        = trim((string)$request->query('q', ''));
        $status   = (string)$request->query('status', 'all');
        $activity = (string)$request->query('activity', 'all');
        $dateFrom = trim((string)$request->query('from', ''));
        $dateTo   = trim((string)$request->query('to', ''));
        $page     = max(1, (int)$request->query('page', 1));
        $reqPer   = (int)$request->query('per_page', 20);
        $perPage  = in_array($reqPer, [10, 15, 20, 25, 50, 100], true) ? $reqPer : 20;
        $offset   = ($page - 1) * $perPage;

        $where  = ['u.deleted_at IS NULL'];
        $params = [];

        if ($q !== '') {
            if (ctype_digit($q)) {
                $where[] = '(u.id = ? OR u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)';
                $like = '%' . $q . '%';
                array_push($params, (int)$q, $like, $like, $like);
            } else {
                $where[] = '(u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR CONCAT(u.first_name, " ", u.last_name) LIKE ?)';
                $like = '%' . $q . '%';
                array_push($params, $like, $like, $like, $like);
            }
        }

        if ($status === 'active') {
            $where[] = 'u.is_active = 1';
        } elseif ($status === 'blocked') {
            $where[] = 'u.is_active = 0';
        }

        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $where[] = 'u.created_at >= ?';
            $params[] = $dateFrom . ' 00:00:00';
        }
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $where[] = 'u.created_at <= ?';
            $params[] = $dateTo . ' 23:59:59';
        }

        if ($activity === 'with_attempts') {
            $where[] = 'EXISTS (SELECT 1 FROM test_attempts ta WHERE ta.user_id = u.id)';
        } elseif ($activity === 'with_orders') {
            $where[] = "EXISTS (SELECT 1 FROM orders o WHERE o.user_id = u.id AND o.status = 'paid')";
        } elseif ($activity === 'recent_30d') {
            $where[] = 'u.last_login_at >= ?';
            $params[] = gmdate('Y-m-d H:i:s', time() - 30 * 86400);
        }

        $whereSql = implode(' AND ', $where);

        $total = (int)Database::fetchValue("SELECT COUNT(*) FROM users u WHERE {$whereSql}", $params);
        $users = Database::fetchAll(
            "SELECT u.id, u.email, u.first_name, u.last_name, u.lang, u.role, u.is_active, u.last_login_at, u.created_at,
                    (SELECT COUNT(*) FROM test_attempts ta WHERE ta.user_id = u.id) AS attempts_count,
                    (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id AND o.status = 'paid') AS paid_orders_count,
                    (SELECT COUNT(*) FROM user_entitlements ue WHERE ue.user_id = u.id AND ue.status = 'active') AS active_entitlements_count
             FROM users u
             WHERE {$whereSql}
             ORDER BY u.created_at DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        Response::view('admin/users', [
            'request'    => $request,
            'pageTitle'  => $request->lang() === 'es' ? 'Gestión de Usuarios' : 'User Management',
            'admin'      => $admin,
            'users'      => $users,
            'q'          => $q,
            'status'     => $status,
            'activity'   => $activity,
            'dateFrom'   => $dateFrom,
            'dateTo'     => $dateTo,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => max(1, (int)ceil($total / $perPage)),
            'total'      => $total,
        ], 'layouts/admin');
    }

    public function createForm(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.users.manage');

        Response::view('admin/user-create', [
            'request'   => $request,
            'pageTitle' => $request->lang() === 'es' ? 'Nuevo Usuario' : 'New User',
            'admin'     => $admin,
        ], 'layouts/admin');
    }

    public function create(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.users.manage');
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::abort(403);
        }

        $lang = $request->lang();
        $firstName = trim($request->string('first_name'));
        $lastName  = trim($request->string('last_name'));
        $email     = strtolower(trim($request->string('email')));
        $password  = (string)$request->input('password', '');
        $confirm   = (string)$request->input('password_confirm', '');
        $userLang  = in_array($request->string('lang', 'es'), ['en', 'es'], true) ? $request->string('lang', 'es') : 'es';
        $role      = in_array($request->string('role', 'user'), ['user', 'admin'], true) ? $request->string('role', 'user') : 'user';
        $isActive  = (string)$request->input('is_active', '1') === '1' ? 1 : 0;

        $backUrl = App::getInstance()->url('/admin/users/new', $lang);

        if (!Validator::name($firstName) || !Validator::email($email)) {
            Security::flash('error', $lang === 'es' ? 'Nombre o email inválido.' : 'Invalid name or email.');
            Response::redirect($backUrl);
        }
        if (!Validator::password($password)) {
            Security::flash('error', $lang === 'es' ? 'La contraseña debe tener al menos 8 caracteres.' : 'Password must be at least 8 characters.');
            Response::redirect($backUrl);
        }
        if ($password !== $confirm) {
            Security::flash('error', $lang === 'es' ? 'Las contraseñas no coinciden.' : 'Passwords do not match.');
            Response::redirect($backUrl);
        }

        $exists = Database::fetchValue('SELECT id FROM users WHERE email = ? LIMIT 1', [$email]);
        if ($exists) {
            Security::flash('error', $lang === 'es' ? 'Ya existe un usuario registrado con ese email.' : 'A user with that email already exists.');
            Response::redirect($backUrl);
        }

        $newId = User::create([
            'email'         => $email,
            'password_hash' => Security::hashPassword($password),
            'first_name'    => $firstName,
            'last_name'     => $lastName,
            'lang'          => $userLang,
            'role'          => $role,
        ]);

        $now = gmdate('Y-m-d H:i:s');
        Database::query(
            'UPDATE users SET is_active = ?, email_verified_at = ?, updated_at = ? WHERE id = ?',
            [$isActive, $now, $now, $newId]
        );

        AuditService::log(
            (int)$admin['id'],
            'user_created_by_admin',
            'user',
            $newId,
            $request->ipHash(),
            [],
            [],
            ['email' => $email, 'first_name' => $firstName, 'last_name' => $lastName, 'role' => $role, 'lang' => $userLang, 'is_active' => $isActive]
        );

        Security::flash('success', $lang === 'es'
            ? ($role === 'admin' ? 'Administrador creado correctamente.' : 'Usuario creado correctamente.')
            : ($role === 'admin' ? 'Administrator created successfully.' : 'User created successfully.'));
        Response::redirect(App::getInstance()->url('/admin/users/' . $newId, $lang));
    }

    public function bulkUsers(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.users.manage');
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::abort(403);
        }

        $lang = $request->lang();
        $action = $request->string('bulk_action');
        $ids = is_array($request->input('ids')) ? array_values(array_unique(array_filter(array_map('intval', $request->input('ids'))))) : [];
        // Never allow blocking yourself
        $ids = array_values(array_filter($ids, static fn(int $id): bool => $id !== (int)$admin['id']));

        if (empty($ids) || !in_array($action, ['activate', 'block'], true)) {
            Security::flash('error', $lang === 'es' ? 'Selecciona al menos un usuario válido.' : 'Select at least one valid user.');
            Response::redirect(App::getInstance()->url('/admin/users', $lang));
        }

        $next = $action === 'activate' ? 1 : 0;
        $ph = implode(',', array_fill(0, count($ids), '?'));
        Database::query(
            "UPDATE users SET is_active = ?, updated_at = ? WHERE id IN ({$ph}) AND deleted_at IS NULL",
            array_merge([$next, gmdate('Y-m-d H:i:s')], $ids)
        );

        AuditService::log((int)$admin['id'], 'users_bulk_' . $action, 'user', null, $request->ipHash(), ['ids' => $ids]);
        Security::flash('success', $lang === 'es' ? 'Usuarios actualizados (' . count($ids) . ').' : 'Users updated (' . count($ids) . ').');
        Response::redirect(App::getInstance()->url('/admin/users', $lang));
    }

    public function show(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.users.manage');

        $id = (int)$request->param('id', '0');
        $lang = $request->lang();
        $user = Database::fetchOne(
            'SELECT id, email, first_name, last_name, lang, role, email_verified_at, is_active, last_login_at, created_at, updated_at
             FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1',
            [$id]
        );
        if ($user === null) {
            Response::abort(404);
        }

        $attempts = Database::fetchAll(
            'SELECT ta.id, ta.attempt_uuid, ta.modality_code, ta.status, ta.started_at, ta.completed_at, t.slug AS test_slug
             FROM test_attempts ta
             INNER JOIN tests t ON t.id = ta.test_id
             WHERE ta.user_id = ?
             ORDER BY ta.started_at DESC LIMIT 50',
            [$id]
        );

        $results = Database::fetchAll(
            'SELECT r.id, r.result_token, r.modality_code, r.primary_code, r.created_at, t.slug AS test_slug
             FROM test_results r
             INNER JOIN tests t ON t.id = r.test_id
             WHERE r.user_id = ?
             ORDER BY r.created_at DESC LIMIT 50',
            [$id]
        );

        $orders = Database::fetchAll(
            'SELECT o.*, p.external_payment_id, p.status AS payment_status, p.charged_amount, p.charged_currency
             FROM orders o
             LEFT JOIN payments p ON p.order_id = o.id
             WHERE o.user_id = ?
             ORDER BY o.created_at DESC LIMIT 50',
            [$id]
        );

        $entitlements = Database::fetchAll(
            'SELECT e.*, t.slug AS test_slug
             FROM user_entitlements e
             LEFT JOIN tests t ON t.id = e.target_id
             WHERE e.user_id = ?
             ORDER BY e.created_at DESC LIMIT 50',
            [$id]
        );

        $activityLogs = Database::fetchAll(
            "SELECT * FROM audit_logs
             WHERE actor_user_id = ? OR (entity_type = 'user' AND entity_id = ?)
             ORDER BY created_at DESC LIMIT 50",
            [$id, $id]
        );

        Response::view('admin/user-detail', [
            'request'      => $request,
            'pageTitle'    => ($lang === 'es' ? 'Usuario #' : 'User #') . $id,
            'admin'        => $admin,
            'u'            => $user,
            'attempts'     => $attempts,
            'results'      => $results,
            'orders'       => $orders,
            'entitlements' => $entitlements,
            'activityLogs' => $activityLogs,
        ], 'layouts/admin');
    }

    public function editForm(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.users.manage');

        $id = (int)$request->param('id', '0');
        $user = Database::fetchOne(
            'SELECT id, email, first_name, last_name, lang, role, is_active, created_at
             FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1',
            [$id]
        );
        if ($user === null) {
            Response::abort(404);
        }

        Response::view('admin/user-edit', [
            'request'   => $request,
            'pageTitle' => ($request->lang() === 'es' ? 'Editar Usuario #' : 'Edit User #') . $id,
            'admin'     => $admin,
            'u'         => $user,
        ], 'layouts/admin');
    }

    public function update(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.users.manage');
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::abort(403);
        }

        $id = (int)$request->param('id', '0');
        $lang = $request->lang();
        $old = Database::fetchOne(
            'SELECT id, email, first_name, last_name, lang, role, is_active FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1',
            [$id]
        );
        if ($old === null) {
            Response::abort(404);
        }

        $firstName = trim($request->string('first_name'));
        $lastName  = trim($request->string('last_name'));
        $email     = strtolower(trim($request->string('email')));
        $userLang  = in_array($request->string('lang', 'en'), ['en', 'es'], true) ? $request->string('lang', 'en') : 'en';
        $role      = in_array($request->string('role', 'user'), ['user', 'admin'], true) ? $request->string('role', 'user') : 'user';

        if (!Validator::name($firstName) || !Validator::email($email)) {
            Security::flash('error', $lang === 'es' ? 'Nombre o email inválido.' : 'Invalid name or email.');
            Response::redirect(App::getInstance()->url('/admin/users/' . $id . '/edit', $lang));
        }

        // Prevent admin from demoting themselves
        if ((int)$admin['id'] === $id && $role !== 'admin') {
            Security::flash('error', $lang === 'es' ? 'No puedes quitarte el rol de administrador a ti mismo.' : 'You cannot remove your own admin role.');
            Response::redirect(App::getInstance()->url('/admin/users/' . $id . '/edit', $lang));
        }

        $dup = Database::fetchValue('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1', [$email, $id]);
        if ($dup) {
            Security::flash('error', $lang === 'es' ? 'Ese email ya está en uso por otra cuenta.' : 'That email is already used by another account.');
            Response::redirect(App::getInstance()->url('/admin/users/' . $id . '/edit', $lang));
        }

        Database::query(
            'UPDATE users SET first_name = ?, last_name = ?, email = ?, lang = ?, role = ?, updated_at = ? WHERE id = ?',
            [$firstName, $lastName, $email, $userLang, $role, gmdate('Y-m-d H:i:s'), $id]
        );

        AuditService::log(
            (int)$admin['id'],
            'user_updated_by_admin',
            'user',
            $id,
            $request->ipHash(),
            [],
            ['email' => $old['email'], 'first_name' => $old['first_name'], 'last_name' => $old['last_name'], 'role' => $old['role'], 'lang' => $old['lang']],
            ['email' => $email, 'first_name' => $firstName, 'last_name' => $lastName, 'role' => $role, 'lang' => $userLang]
        );

        Security::flash('success', $lang === 'es' ? 'Usuario actualizado correctamente.' : 'User updated successfully.');
        Response::redirect(App::getInstance()->url('/admin/users/' . $id, $lang));
    }

    public function toggleStatus(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.users.manage');
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::abort(403);
        }

        $id = (int)$request->param('id', '0');
        $lang = $request->lang();
        if ((int)$admin['id'] === $id) {
            Security::flash('error', $lang === 'es' ? 'No puedes bloquear tu propia cuenta.' : 'You cannot block your own account.');
            Response::redirect(App::getInstance()->url('/admin/users/' . $id, $lang));
        }

        $u = Database::fetchOne('SELECT id, is_active FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1', [$id]);
        if ($u === null) {
            Response::abort(404);
        }

        $next = (int)$u['is_active'] === 1 ? 0 : 1;
        Database::query('UPDATE users SET is_active = ?, updated_at = ? WHERE id = ?', [$next, gmdate('Y-m-d H:i:s'), $id]);

        AuditService::log(
            (int)$admin['id'],
            $next === 1 ? 'user_unblocked' : 'user_blocked',
            'user',
            $id,
            $request->ipHash(),
            [],
            ['is_active' => (int)$u['is_active']],
            ['is_active' => $next]
        );

        Security::flash('success', $next === 1
            ? ($lang === 'es' ? 'Cuenta desbloqueada.' : 'User account unblocked.')
            : ($lang === 'es' ? 'Cuenta bloqueada.' : 'User account blocked.'));
        Response::redirect(App::getInstance()->url('/admin/users/' . $id, $lang));
    }
}

