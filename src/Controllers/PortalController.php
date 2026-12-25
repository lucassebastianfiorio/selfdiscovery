<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Commerce\EntitlementService;
use App\Core\App;
use App\Core\Database;
use App\Core\I18n;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Services\AuthService;
use App\Services\PrivacyService;

final class PortalController
{
    public function dashboard(Request $request): void
    {
        $user = AuthService::requireAuth($request);
        if (($user['role'] ?? '') === 'admin') {
            Response::redirect(App::getInstance()->url('/admin', $request->lang()));
        }
        $userId = (int)$user['id'];
        $lang = $request->lang();

        $results = Database::fetchAll(
            'SELECT r.id, r.result_token, r.test_id, r.modality_code, r.primary_code, r.percentages_json, r.interpretation_snapshot_json, r.created_at,
                    t.slug AS test_slug, tt.title AS test_title
             FROM test_results r
             INNER JOIN tests t ON t.id = r.test_id
             LEFT JOIN test_translations tt ON tt.test_version_id = r.test_version_id AND tt.lang = ?
             WHERE r.user_id = ?
             ORDER BY r.created_at DESC',
            [$lang, $userId]
        );

        foreach ($results as &$r) {
            $r['has_full_access'] = EntitlementService::canAccessFullReport($userId, (int)$r['test_id']);
            $r['unlocked'] = $r['has_full_access'];
            $snap = json_decode((string)$r['interpretation_snapshot_json'], true) ?: [];
            $code = (string)$r['primary_code'];
            $dim = $snap['dimensions'][$code] ?? [];
            $r['primary_name'] = $lang === 'es' ? ($dim['name_es'] ?? $code) : ($dim['name_en'] ?? $code);
        }

        $orders = Database::fetchAll(
            'SELECT o.order_number, o.currency, o.total_amount, o.gateway, o.status, o.created_at, o.paid_at,
                    b.status AS bt_status, b.rejection_reason AS bt_rejection_reason
             FROM orders o
             LEFT JOIN bank_transfer_requests b ON b.order_id = o.id
             WHERE o.user_id = ?
             ORDER BY o.created_at DESC LIMIT 20',
            [$userId]
        );

        $couples = Database::fetchAll(
            "SELECT cl.id, cl.created_at, ua.first_name AS name_a, ub.first_name AS name_b
             FROM couple_links cl
             INNER JOIN users ua ON ua.id = cl.user_a_id
             INNER JOIN users ub ON ub.id = cl.user_b_id
             WHERE (cl.user_a_id = ? OR cl.user_b_id = ?) AND cl.status = 'active'
             ORDER BY cl.created_at DESC",
            [$userId, $userId]
        );

        Response::view('portal/dashboard', [
            'request'   => $request,
            'pageTitle' => I18n::getInstance()->t('account_title'),
            'user'      => $user,
            'results'   => $results,
            'orders'    => $orders,
            'couples'   => $couples,
        ]);
    }

    public function exportData(Request $request): void
    {
        $user = AuthService::requireAuth($request);
        if (($user['role'] ?? '') === 'admin') {
            Response::redirect(App::getInstance()->url('/admin', $request->lang()));
        }
        Security::releaseSessionLock();
        $data = PrivacyService::exportUserData((int)$user['id']);
        Response::sendSecurityHeaders();
        Response::sendNoCacheHeaders(true);
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="my-personal-data-' . gmdate('Y-m-d') . '.json"');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function deleteAccount(Request $request): void
    {
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::abort(403);
        }
        $user = AuthService::requireAuth($request);
        if (($user['role'] ?? '') === 'admin') {
            Response::redirect(App::getInstance()->url('/admin', $request->lang()));
        }

        $currentPassword = (string)$request->input('current_password', '');
        $storedHash = (string)Database::fetchValue('SELECT password_hash FROM users WHERE id = ? LIMIT 1', [(int)$user['id']]);
        if ($currentPassword === '' || $storedHash === '' || !Security::verifyPassword($currentPassword, $storedHash)) {
            Security::flash('error', $request->lang() === 'es'
                ? 'Contraseña actual incorrecta. Por seguridad, ingresa tu contraseña para eliminar tu cuenta.'
                : 'Incorrect current password. For security, please enter your password to delete your account.');
            Response::redirect(App::getInstance()->url('/account', $request->lang()));
        }

        PrivacyService::deleteAccount((int)$user['id'], $request->ipHash());
        AuthService::logout($request);
        Security::flash('success', $request->lang() === 'es' ? 'Tu cuenta y datos personales han sido eliminados.' : 'Your account and personal data have been deleted.');
        Response::redirect(App::getInstance()->url('/', $request->lang()));
    }
}

