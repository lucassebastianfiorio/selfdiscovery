<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Commerce\CatalogService;
use App\Commerce\EntitlementService;
use App\Core\App;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Services\AuthService;
use App\Services\PartnerService;

final class PartnerController
{
    public function createInvite(Request $request): void
    {
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::abort(403);
        }
        $user = AuthService::requireAuth($request);
        $lang = $request->lang();
        $resultToken = $request->string('result_token');
        $partnerEmail = $request->string('partner_email');

        $result = Database::fetchOne(
            'SELECT * FROM test_results WHERE result_token = ? AND user_id = ? LIMIT 1',
            [$resultToken, (int)$user['id']]
        );
        if ($result === null) {
            Response::abort(404);
        }

        $res = PartnerService::createInvitation((int)$user['id'], $result, $partnerEmail !== '' ? $partnerEmail : null, $lang, $request->ipHash());
        if (!$res['ok']) {
            Security::flash('error', (string)$res['error']);
        } else {
            $msg = $lang === 'es'
                ? 'Invitación creada. Comparte este enlace privado con tu pareja: ' . $res['invite_url']
                : 'Invitation created. Share this private link with your partner: ' . $res['invite_url'];
            Security::flash('success', $msg);
        }

        Response::redirect(App::getInstance()->url('/results/' . $resultToken, $lang));
    }

    public function showInvite(Request $request): void
    {
        $rawToken = (string)$request->param('token', '');
        $invitation = PartnerService::findPendingByToken($rawToken);
        if ($invitation === null) {
            Response::abort(404, 'Invitation expired or invalid');
        }

        $user = AuthService::currentUser();
        $existingResult = null;
        if ($user !== null) {
            $existingResult = Database::fetchOne(
                'SELECT * FROM test_results WHERE user_id = ? AND test_id = ? ORDER BY created_at DESC LIMIT 1',
                [(int)$user['id'], (int)$invitation['test_id']]
            );
        }

        Response::view('portal/partner-invite', [
            'request'        => $request,
            'pageTitle'      => $request->lang() === 'es' ? 'Invitación de Compatibilidad' : 'Partner Compatibility Invite',
            'invitation'     => $invitation,
            'rawToken'       => $rawToken,
            'user'           => $user,
            'existingResult' => $existingResult,
        ]);
    }

    public function acceptInvite(Request $request): void
    {
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::abort(403);
        }
        $user = AuthService::requireAuth($request);
        $lang = $request->lang();
        $rawToken = (string)$request->param('token', '');
        $consent = (string)$request->input('accept_consent', '') === '1';

        $invitation = PartnerService::findPendingByToken($rawToken);
        if ($invitation === null || !$consent) {
            Response::abort(400);
        }
        if ((int)$invitation['inviter_user_id'] === (int)$user['id']) {
            Security::flash('error', $lang === 'es' ? 'No puedes aceptar tu propia invitación.' : 'You cannot accept your own invitation.');
            Response::redirect(App::getInstance()->url('/account', $lang));
        }

        $myResult = Database::fetchOne(
            'SELECT * FROM test_results WHERE user_id = ? AND test_id = ? ORDER BY created_at DESC LIMIT 1',
            [(int)$user['id'], (int)$invitation['test_id']]
        );
        if ($myResult === null) {
            Response::redirect(App::getInstance()->url('/tests/' . $invitation['test_slug'] . '/start?invite=' . urlencode($rawToken), $lang));
        }

        $linkId = PartnerService::acceptInvitation($invitation, (int)$user['id'], $myResult, $request->ipHash());
        Response::redirect(App::getInstance()->url('/couple/' . $linkId, $lang));
    }

    public function showCouple(Request $request): void
    {
        $user = AuthService::requireAuth($request);
        $linkId = (int)$request->param('id', '0');
        $link = Database::fetchOne(
            "SELECT cl.*, ua.first_name AS name_a, ub.first_name AS name_b
             FROM couple_links cl
             INNER JOIN users ua ON ua.id = cl.user_a_id
             INNER JOIN users ub ON ub.id = cl.user_b_id
             WHERE cl.id = ? AND cl.status = 'active' LIMIT 1",
            [$linkId]
        );

        if ($link === null || ((int)$link['user_a_id'] !== (int)$user['id'] && (int)$link['user_b_id'] !== (int)$user['id'])) {
            Response::abort(403);
        }

        $unlocked = EntitlementService::canAccessCoupleReport((int)$user['id'], (int)$link['test_id'], $linkId);
        $coupleProduct = CatalogService::getCoupleProductForTest((int)$link['test_id']);
        $compat = json_decode((string)$link['compatibility_snapshot_json'], true) ?: [];
        $insights = $unlocked
            ? PartnerService::buildInsights($compat, (string)$link['name_a'], (string)$link['name_b'], $request->lang())
            : null;

        Response::view('results/couple-compare', [
            'request'       => $request,
            'pageTitle'     => $request->lang() === 'es' ? 'Informe de Compatibilidad' : 'Couple Compatibility Report',
            'link'          => $link,
            'compat'        => $compat,
            'insights'      => $insights,
            'unlocked'      => $unlocked,
            'coupleProduct' => $coupleProduct,
            'user'          => $user,
        ]);
    }

    public function unlink(Request $request): void
    {
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::abort(403);
        }
        $user = AuthService::requireAuth($request);
        $linkId = (int)$request->param('id', '0');
        PartnerService::unlink($linkId, (int)$user['id'], $request->ipHash());
        Security::flash('success', $request->lang() === 'es' ? 'Vínculo de pareja eliminado.' : 'Partner link removed.');
        Response::redirect(App::getInstance()->url('/account', $request->lang()));
    }
}
