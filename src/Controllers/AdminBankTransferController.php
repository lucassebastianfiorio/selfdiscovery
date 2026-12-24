<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Commerce\OrderService;
use App\Core\App;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Models\User;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\EmailService;
use App\Services\PermissionService;

final class AdminBankTransferController
{
    public function index(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.orders.manage');

        $status = (string)$request->query('status', 'pending');
        if (!in_array($status, ['all', 'pending', 'approved', 'rejected'], true)) {
            $status = 'pending';
        }
        $q = trim((string)$request->query('q', ''));
        $page = max(1, (int)$request->query('page', 1));
        $reqPer = (int)$request->query('per_page', 20);
        $perPage = in_array($reqPer, [10, 15, 20, 25, 50, 100], true) ? $reqPer : 20;
        $offset = ($page - 1) * $perPage;

        $where = ['1=1'];
        $params = [];
        if ($status !== 'all') {
            $where[] = 'b.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(o.order_number LIKE ? OR u.email LIKE ? OR b.reference_code LIKE ? OR b.payer_name LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }
        $whereSql = implode(' AND ', $where);

        $total = (int)Database::fetchValue(
            "SELECT COUNT(*)
             FROM bank_transfer_requests b
             INNER JOIN orders o ON o.id = b.order_id
             INNER JOIN users u ON u.id = b.user_id
             WHERE {$whereSql}",
            $params
        );

        $rows = Database::fetchAll(
            "SELECT b.*, o.order_number, o.total_amount AS order_total, o.currency AS order_currency, o.status AS order_status,
                    u.email AS user_email, u.first_name, u.last_name,
                    rv.email AS reviewer_email,
                    (SELECT oi.product_snapshot_json FROM order_items oi WHERE oi.order_id = o.id LIMIT 1) AS product_snapshot_json
             FROM bank_transfer_requests b
             INNER JOIN orders o ON o.id = b.order_id
             INNER JOIN users u ON u.id = b.user_id
             LEFT JOIN users rv ON rv.id = b.reviewed_by
             WHERE {$whereSql}
             ORDER BY FIELD(b.status, 'pending', 'rejected', 'approved'), b.created_at DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        $pendingCount = (int)Database::fetchValue("SELECT COUNT(*) FROM bank_transfer_requests WHERE status = 'pending'");

        Response::view('admin/bank-transfers', [
            'request'      => $request,
            'pageTitle'    => $request->lang() === 'es' ? 'Transferencias Bancarias' : 'Bank Transfers',
            'admin'        => $admin,
            'transfers'    => $rows,
            'status'       => $status,
            'q'            => $q,
            'page'         => $page,
            'perPage'      => $perPage,
            'totalPages'   => max(1, (int)ceil($total / $perPage)),
            'total'        => $total,
            'pendingCount' => $pendingCount,
        ], 'layouts/admin');
    }

    public function receipt(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.orders.manage');

        $id = (int)$request->param('id', '0');
        $row = Database::fetchOne('SELECT id, receipt_path, receipt_mime FROM bank_transfer_requests WHERE id = ? LIMIT 1', [$id]);
        if ($row === null || empty($row['receipt_path'])) {
            Response::abort(404);
        }

        // Prevent any path traversal: strictly resolve basename inside private storage directory
        $safeFile = basename((string)$row['receipt_path']);
        $fullPath = App::getInstance()->rootPath('storage/private/receipts/' . $safeFile);
        if (!is_file($fullPath) || !is_readable($fullPath)) {
            Response::abort(404);
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        $mime = in_array((string)$row['receipt_mime'], $allowedMimes, true)
            ? (string)$row['receipt_mime']
            : 'application/octet-stream';

        AuditService::log((int)$admin['id'], 'bank_receipt_viewed', 'bank_transfer', $id, $request->ipHash());

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header("Content-Security-Policy: default-src 'none'; sandbox");
        header('Cache-Control: private, no-store, max-age=0');
        header('Content-Type: ' . $mime);
        $disp = $mime === 'application/pdf' ? 'attachment' : 'inline';
        header('Content-Disposition: ' . $disp . '; filename="receipt-' . $id . '.' . pathinfo($safeFile, PATHINFO_EXTENSION) . '"');
        header('Content-Length: ' . (string)filesize($fullPath));
        readfile($fullPath);
        exit;
    }

    public function approve(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.orders.manage');
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::abort(403);
        }

        $id = (int)$request->param('id', '0');
        $notes = substr($request->string('admin_notes'), 0, 1000);
        $now = gmdate('Y-m-d H:i:s');
        $lang = $request->lang();

        $reqRow = Database::fetchOne('SELECT * FROM bank_transfer_requests WHERE id = ? LIMIT 1', [$id]);
        if ($reqRow === null) {
            Response::abort(404);
        }

        // Atomic guard: only a single pending request can transition to approved (prevents double-processing)
        $stmt = Database::query(
            "UPDATE bank_transfer_requests
             SET status = 'approved', admin_notes = ?, reviewed_by = ?, reviewed_at = ?, updated_at = ?
             WHERE id = ? AND status = 'pending'",
            [$notes !== '' ? $notes : null, (int)$admin['id'], $now, $now, $id]
        );
        if ($stmt->rowCount() !== 1) {
            Security::flash('error', $lang === 'es' ? 'Esta solicitud ya fue procesada anteriormente.' : 'This request has already been processed.');
            Response::redirect(App::getInstance()->url('/admin/bank-transfers', $lang));
        }

        // Activate entitlements and notify user via existing OrderService::markPaid
        $extId = 'BT-' . $id . '-' . ($reqRow['reference_code'] !== '' ? substr((string)$reqRow['reference_code'], 0, 40) : $reqRow['order_id']);
        OrderService::markPaid((int)$reqRow['order_id'], $extId, 'bt_req_' . $id);

        AuditService::log(
            (int)$admin['id'],
            'bank_transfer_approved',
            'bank_transfer',
            $id,
            $request->ipHash(),
            ['order_id' => (int)$reqRow['order_id'], 'notes' => $notes],
            ['status' => 'pending'],
            ['status' => 'approved', 'reviewed_by' => (int)$admin['id']]
        );

        Security::flash('success', $lang === 'es' ? 'Transferencia aprobada y acceso activado correctamente.' : 'Bank transfer approved and access activated.');
        Response::redirect(App::getInstance()->url('/admin/bank-transfers', $lang));
    }

    public function reject(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.orders.manage');
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::abort(403);
        }

        $id = (int)$request->param('id', '0');
        $reason = trim($request->string('rejection_reason'));
        $notes  = substr($request->string('admin_notes'), 0, 1000);
        $now = gmdate('Y-m-d H:i:s');
        $lang = $request->lang();

        if ($reason === '') {
            Security::flash('error', $lang === 'es' ? 'Debes indicar un motivo de rechazo.' : 'Please provide a rejection reason.');
            Response::redirect(App::getInstance()->url('/admin/bank-transfers', $lang));
        }

        $reqRow = Database::fetchOne(
            'SELECT b.*, o.order_number FROM bank_transfer_requests b INNER JOIN orders o ON o.id = b.order_id WHERE b.id = ? LIMIT 1',
            [$id]
        );
        if ($reqRow === null) {
            Response::abort(404);
        }

        $stmt = Database::query(
            "UPDATE bank_transfer_requests
             SET status = 'rejected', rejection_reason = ?, admin_notes = ?, reviewed_by = ?, reviewed_at = ?, updated_at = ?
             WHERE id = ? AND status = 'pending'",
            [substr($reason, 0, 500), $notes !== '' ? $notes : null, (int)$admin['id'], $now, $now, $id]
        );
        if ($stmt->rowCount() !== 1) {
            Security::flash('error', $lang === 'es' ? 'Esta solicitud ya fue procesada anteriormente.' : 'This request has already been processed.');
            Response::redirect(App::getInstance()->url('/admin/bank-transfers', $lang));
        }

        Database::query("UPDATE orders SET status = 'failed' WHERE id = ? AND status = 'pending'", [(int)$reqRow['order_id']]);
        Database::query("UPDATE payments SET status = 'rejected', updated_at = ? WHERE order_id = ?", [$now, (int)$reqRow['order_id']]);

        AuditService::log(
            (int)$admin['id'],
            'bank_transfer_rejected',
            'bank_transfer',
            $id,
            $request->ipHash(),
            ['order_id' => (int)$reqRow['order_id'], 'reason' => $reason, 'notes' => $notes],
            ['status' => 'pending'],
            ['status' => 'rejected', 'reviewed_by' => (int)$admin['id']]
        );

        // Notify user via email
        $user = User::findById((int)$reqRow['user_id']);
        if ($user !== null) {
            $uLang = (string)$user['lang'];
            $subject = $uLang === 'es'
                ? 'Actualización sobre tu transferencia — ' . $reqRow['order_number']
                : 'Update on your bank transfer — ' . $reqRow['order_number'];
            $retryUrl = App::getInstance()->url('/checkout/bank-transfer?order=' . urlencode((string)$reqRow['order_number']), $uLang);
            $body = $uLang === 'es'
                ? '<p>Hola ' . Security::e((string)$user['first_name']) . ',</p><p>No pudimos aprobar tu comprobante de transferencia para la orden <strong>' . Security::e((string)$reqRow['order_number']) . '</strong>.</p><p><strong>Motivo:</strong> ' . Security::e($reason) . '</p><p>Puedes subir un nuevo comprobante desde: <a href="' . Security::e($retryUrl) . '">' . Security::e($retryUrl) . '</a></p>'
                : '<p>Hi ' . Security::e((string)$user['first_name']) . ',</p><p>We could not approve your bank transfer receipt for order <strong>' . Security::e((string)$reqRow['order_number']) . '</strong>.</p><p><strong>Reason:</strong> ' . Security::e($reason) . '</p><p>You can upload a new receipt here: <a href="' . Security::e($retryUrl) . '">' . Security::e($retryUrl) . '</a></p>';
            EmailService::sendRaw((string)$user['email'], $subject, $body);
        }

        Security::flash('success', $lang === 'es' ? 'Solicitud rechazada y usuario notificado.' : 'Request rejected and user notified.');
        Response::redirect(App::getInstance()->url('/admin/bank-transfers', $lang));
    }

    /**
     * Lightweight JSON polling endpoint for live Admin notifications (without reloading the page).
     */
    public function notificationsPoll(Request $request): void
    {
        $admin = AuthService::currentUser();
        Security::releaseSessionLock();
        if ($admin === null || !PermissionService::can($admin, 'admin.orders.manage')) {
            Response::json(['ok' => false, 'error' => 'Forbidden'], 403);
        }

        $pendingCount = (int)Database::fetchValue("SELECT COUNT(*) FROM bank_transfer_requests WHERE status = 'pending'");
        $latest = Database::fetchAll(
            "SELECT b.id, b.amount, b.currency, b.created_at, o.order_number, u.email AS user_email
             FROM bank_transfer_requests b
             INNER JOIN orders o ON o.id = b.order_id
             INNER JOIN users u ON u.id = b.user_id
             WHERE b.status = 'pending'
             ORDER BY b.id DESC LIMIT 3"
        );

        Response::json([
            'ok'                => true,
            'pending_transfers' => $pendingCount,
            'latest'            => $latest,
        ]);
    }
}

