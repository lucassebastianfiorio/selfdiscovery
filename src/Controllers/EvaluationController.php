<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Commerce\BundlePricingService;
use App\Commerce\CatalogService;
use App\Commerce\EntitlementService;
use App\Core\App;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Engine\AnswerRepository;
use App\Engine\QuestionEngine;
use App\Engine\ResultPresenter;
use App\Models\Test;
use App\Services\AnalyticsService;
use App\Services\AuthService;

final class EvaluationController
{
    public function start(Request $request): void
    {
        $slug = (string)$request->param('slug', '');
        $lang = $request->lang();
        $test = Test::findPublishedBySlug($slug, $lang);
        if ($test === null) {
            Response::abort(404);
        }

        // Age gate check for adult-only assessments (e.g., sexual-compatibility) — requires explicit POST + CSRF
        if ((int)($test['requires_age_gate'] ?? 0) === 1) {
            $ageKey = 'age_confirmed_' . (int)$test['id'];
            if (empty($_SESSION[$ageKey])) {
                Response::view('evaluation/age-gate', [
                    'request'       => $request,
                    'pageTitle'     => (string)$test['title'],
                    'test'          => $test,
                    'confirmAction' => App::getInstance()->url('/tests/' . $test['slug'] . '/age-confirm', $lang),
                    'mode'          => (string)$request->query('mode', $request->query('variant', '')),
                    'invite'        => (string)$request->query('invite', ''),
                    'newFlag'       => (string)$request->query('new', ''),
                    'user'          => AuthService::currentUser(),
                ]);
            }
        }

        $requestedMod = $request->query('mode', $request->query('variant'));
        $requestedSlug = is_string($requestedMod) ? strtolower(trim($requestedMod)) : '';
        $modalities = Test::getActiveVariants((int)$test['active_version_id']);
        if (empty($modalities)) {
            Response::abort(404);
        }

        $user = AuthService::currentUser();
        $userId = $user !== null ? (int)$user['id'] : null;
        $inviteToken = (string)$request->query('invite', '');
        $hasFullAccess = EntitlementService::canAccessFullReport($userId, (int)$test['id']);

        // If multiple modalities exist and user hasn't picked one yet, show the Freemium modality selector
        if (count($modalities) > 1 && $requestedSlug === '') {
            $singleProd = CatalogService::findSingleProductForTest((int)$test['id']);
            $fullPricingUsd = $singleProd !== null ? BundlePricingService::calculate($singleProd, $userId, 'USD') : null;
            $fullPricingLocal = ($singleProd !== null && !empty($singleProd['price_local']))
                ? BundlePricingService::calculate($singleProd, $userId, (string)($singleProd['local_currency'] ?: 'ARS'))
                : null;

            Response::view('evaluation/select-variant', [
                'request'          => $request,
                'pageTitle'        => (string)$test['title'],
                'test'             => $test,
                'variants'         => $modalities,
                'hasFullAccess'    => $hasFullAccess,
                'fullPricingUsd'   => $fullPricingUsd,
                'fullPricingLocal' => $fullPricingLocal,
                'fullProduct'      => $singleProd,
                'inviteToken'      => $inviteToken,
                'user'             => $user,
            ]);
        }

        $modality = Test::selectVariant($test, $requestedSlug !== '' ? $requestedSlug : null);
        if ($modality === null) {
            Response::abort(404);
        }

        $modCode = (string)($modality['modality_code'] ?? $modality['slug']);

        AnalyticsService::track('modality_selected', [
            'user_id'       => $userId,
            'test_id'       => (int)$test['id'],
            'variant_id'    => (int)$modality['id'],
            'modality_code' => $modCode,
            'lang'          => $lang,
        ]);

        // Users can take both SHORT and FULL assessments without paying upfront.
        // The full report unlock gate is enforced server-side in showResult() after completion.

        $forceNew = (string)$request->query('new', '0') === '1';
        $version = Database::fetchOne('SELECT * FROM test_versions WHERE id = ?', [(int)$test['active_version_id']]);

        $attempt = AnswerRepository::findOrCreateAttempt($test, $version, $modality, $lang, $user, $forceNew);
        $questions = QuestionEngine::getVariantQuestions((int)$modality['id'], $lang);
        $answersMap = AnswerRepository::getAnswersMap((int)$attempt['id']);

        $order = !empty($attempt['question_order_json']) ? (json_decode((string)$attempt['question_order_json'], true) ?: []) : [];
        $qById = [];
        foreach ($questions as $q) {
            $qById[(int)$q['id']] = $q;
        }
        $orderedQuestions = [];
        foreach ($order as $qid) {
            if (isset($qById[(int)$qid])) {
                $orderedQuestions[] = $qById[(int)$qid];
            }
        }
        if (empty($orderedQuestions)) {
            $orderedQuestions = $questions;
        }

        $startEvent = $modCode === 'full' ? 'full_started' : 'short_started';
        AnalyticsService::track($startEvent, [
            'user_id'       => $userId,
            'test_id'       => (int)$test['id'],
            'variant_id'    => (int)$modality['id'],
            'modality_code' => $modCode,
            'lang'          => $lang,
        ]);

        Response::view('evaluation/runner', [
            'request'     => $request,
            'pageTitle'   => (string)$test['title'],
            'test'        => $test,
            'variant'     => $modality,
            'attempt'     => $attempt,
            'questions'   => $orderedQuestions,
            'answersMap'  => $answersMap,
            'user'        => $user,
            'inviteToken' => $inviteToken,
        ]);
    }

    public function confirmAge(Request $request): void
    {
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::abort(403);
        }
        $slug = (string)$request->param('slug', '');
        $lang = $request->lang();
        $test = Test::findPublishedBySlug($slug, $lang);
        if ($test === null) {
            Response::abort(404);
        }
        if ((string)$request->input('confirm_18', '') !== '1') {
            Response::redirect(App::getInstance()->url('/tests', $lang));
        }

        $_SESSION['age_confirmed_' . (int)$test['id']] = true;

        $qs = [];
        $mode = trim((string)$request->input('mode', ''));
        if ($mode !== '' && preg_match('/^[a-z0-9_-]{1,30}$/i', $mode)) {
            $qs['mode'] = $mode;
        }
        $invite = trim((string)$request->input('invite', ''));
        if ($invite !== '' && preg_match('/^[a-zA-Z0-9_-]{1,128}$/', $invite)) {
            $qs['invite'] = $invite;
        }
        if ((string)$request->input('new', '') === '1') {
            $qs['new'] = '1';
        }

        $target = App::getInstance()->url('/tests/' . $test['slug'] . '/start', $lang);
        if (!empty($qs)) {
            $target .= '?' . http_build_query($qs);
        }
        Response::redirect($target);
    }

    public function saveAnswer(Request $request): void
    {
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            error_log('[saveAnswer] 403 Invalid CSRF token');
            Response::json(['ok' => false, 'error' => 'Invalid CSRF token'], 403);
        }
        $user = AuthService::currentUser();
        $guestHash = AnswerRepository::guestSessionHash();
        Security::releaseSessionLock();

        if (!Security::checkRateLimit('quiz_ans_' . $request->ipHash(), 180, 60)) {
            error_log('[saveAnswer] 429 Rate limited');
            Response::json(['ok' => false, 'error' => 'Rate limited'], 429);
        }

        $uuid = $request->string('attempt_uuid');
        $questionId = (int)$request->input('question_id', 0);
        $optionId = $request->input('option_id') !== null && $request->input('option_id') !== '' ? (int)$request->input('option_id') : null;
        $selectedOptions = is_array($request->input('selected_options')) ? array_map('intval', $request->input('selected_options')) : null;
        $numericValue = $request->input('numeric_value') !== null && $request->input('numeric_value') !== '' ? (float)$request->input('numeric_value') : null;
        $nextIndex = (int)$request->input('next_index', 0);

        $attempt = $this->findAuthorizedAttempt($uuid, $user, $guestHash);
        if ($attempt === null) {
            error_log('[saveAnswer] 404 Attempt not found: ' . $uuid);
            Response::json(['ok' => false, 'error' => 'Attempt not found'], 404);
        }

        // Attempt ownership already verified via findAuthorizedAttempt() above.

        $validQ = Database::fetchValue(
            'SELECT id FROM test_questions WHERE id = ? AND variant_id = ? AND is_enabled = 1 LIMIT 1',
            [$questionId, (int)$attempt['variant_id']]
        );
        if (!$validQ) {
            Response::json(['ok' => false, 'error' => 'Invalid question'], 400);
        }

        if ($optionId !== null) {
            $validOpt = Database::fetchValue(
                'SELECT id FROM test_options WHERE id = ? AND question_id = ? LIMIT 1',
                [$optionId, $questionId]
            );
            if (!$validOpt) {
                Response::json(['ok' => false, 'error' => 'Invalid option'], 400);
            }
        }

        if (is_array($selectedOptions) && !empty($selectedOptions)) {
            $ph = implode(',', array_fill(0, count($selectedOptions), '?'));
            $validCount = (int)Database::fetchValue(
                "SELECT COUNT(*) FROM test_options WHERE question_id = ? AND id IN ({$ph})",
                array_merge([$questionId], $selectedOptions)
            );
            if ($validCount !== count(array_unique($selectedOptions))) {
                Response::json(['ok' => false, 'error' => 'Invalid selected options'], 400);
            }
        }

        AnswerRepository::saveAnswer((int)$attempt['id'], $questionId, $optionId, $selectedOptions, $numericValue, $nextIndex);

        AnalyticsService::track('question_answered', [
            'user_id'       => $attempt['user_id'],
            'test_id'       => (int)$attempt['test_id'],
            'variant_id'    => (int)$attempt['variant_id'],
            'modality_code' => (string)($attempt['modality_code'] ?? 'short'),
            'lang'          => (string)$attempt['lang'],
            'metadata'      => ['question_index' => $nextIndex],
        ]);

        Response::json(['ok' => true]);
    }

    public function completeAttempt(Request $request): void
    {
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            error_log('[completeAttempt] 403 Invalid CSRF token');
            Response::json(['ok' => false, 'error' => 'Invalid CSRF token'], 403);
        }
        $user = AuthService::currentUser();
        $guestHash = AnswerRepository::guestSessionHash();
        Security::releaseSessionLock();

        if (!Security::checkRateLimit('quiz_complete_' . $request->ipHash(), 20, 600)) {
            error_log('[completeAttempt] 429 Rate limited');
            Response::json(['ok' => false, 'error' => 'Rate limited'], 429);
        }

        $uuid = $request->string('attempt_uuid');
        $attempt = $this->findAuthorizedAttempt($uuid, $user, $guestHash);
        if ($attempt === null) {
            error_log('[completeAttempt] 404 Attempt not found: ' . $uuid);
            Response::json(['ok' => false, 'error' => 'Attempt not found'], 404);
        }

        $ansCount = (int)Database::fetchValue('SELECT COUNT(*) FROM attempt_answers WHERE attempt_id = ?', [(int)$attempt['id']]);
        if ($ansCount < 1) {
            error_log('[completeAttempt] 400 No answers recorded for attempt_id=' . $attempt['id']);
            Response::json(['ok' => false, 'error' => 'No answers recorded'], 400);
        }

        try {
            $result = AnswerRepository::finalizeAttempt($attempt);
        } catch (\Throwable $e) {
            error_log(sprintf('[completeAttempt] finalizeAttempt failed (attempt=%d): %s in %s:%d', (int)$attempt['id'], $e->getMessage(), $e->getFile(), $e->getLine()));
            Response::json(['ok' => false, 'error' => 'Calculation error'], 500);
        }
        $modCode = (string)($attempt['modality_code'] ?? 'short');

        AnalyticsService::track($modCode === 'full' ? 'full_completed' : 'short_completed', [
            'user_id'       => $attempt['user_id'],
            'test_id'       => (int)$attempt['test_id'],
            'variant_id'    => (int)$attempt['variant_id'],
            'modality_code' => $modCode,
            'lang'          => (string)$attempt['lang'],
        ]);

        $redirect = App::getInstance()->url('/results/' . $result['result_token'], (string)$attempt['lang']);
        $inviteToken = $request->string('invite_token');
        if ($inviteToken !== '') {
            $redirect .= '?invite=' . urlencode($inviteToken);
        }

        Response::json([
            'ok'           => true,
            'result_token' => (string)$result['result_token'],
            'redirect_url' => $redirect,
        ]);
    }

    public function showResult(Request $request): void
    {
        // Private results must NEVER be indexed by search engines
        if (!headers_sent()) {
            header('X-Robots-Tag: noindex, nofollow');
        }

        $token = (string)$request->param('token', '');
        $result = Database::fetchOne('SELECT * FROM test_results WHERE result_token = ? LIMIT 1', [$token]);
        if ($result === null) {
            Response::abort(404);
        }

        $user = AuthService::currentUser();
        $guestHash = AnswerRepository::guestSessionHash();

        $isOwner = ($user !== null && $result['user_id'] !== null && (int)$result['user_id'] === (int)$user['id'])
            || ($user !== null && $user['role'] === 'admin')
            || ($result['user_id'] === null && $result['guest_session_hash'] === $guestHash);

        if (!$isOwner) {
            if ($user !== null) {
                Security::flash('error', $request->lang() === 'es'
                    ? 'Este resultado pertenece a otra cuenta y no está disponible en tu sesión.'
                    : 'This result belongs to another account and is not accessible in your session.');
                Response::redirect(App::getInstance()->url('/account', $request->lang()));
            }
            Response::abort(403);
        }

        $lang = $request->lang();
        $test = Database::fetchOne(
            'SELECT t.*, tt.title, tt.disclaimer_text
             FROM tests t
             LEFT JOIN test_translations tt ON tt.test_version_id = ? AND tt.lang = ?
             WHERE t.id = ? LIMIT 1',
            [(int)$result['test_version_id'], $lang, (int)$result['test_id']]
        );

        $userId = $user !== null ? (int)$user['id'] : null;
        $hasFullAccess = EntitlementService::canAccessFullReport($userId, (int)$result['test_id']);
        $modalityCode = (string)($result['modality_code'] ?? 'short');

        // SERVER-SIDE SECURITY GATE: Full report unlocks immediately when the user holds an active entitlement
        // for this test, using the answers already stored in the original completed attempt (no quiz retake needed).
        $presented = ResultPresenter::present($result, $lang, $hasFullAccess);

        if (!$hasFullAccess) {
            AnalyticsService::track('free_result_viewed', [
                'user_id'       => $userId,
                'test_id'       => (int)$result['test_id'],
                'modality_code' => $modalityCode,
                'lang'          => $lang,
            ]);

            $products = CatalogService::getProductsForTest((int)$result['test_id'], $lang);
            $pricedProducts = [];
            foreach ($products as $p) {
                $p['pricing_usd']   = BundlePricingService::calculate($p, $userId, 'USD');
                $p['pricing_local'] = !empty($p['price_local']) ? BundlePricingService::calculate($p, $userId, (string)$p['local_currency']) : null;
                $pricedProducts[] = $p;
            }

            if (!empty($pricedProducts) && !$hasFullAccess) {
                AnalyticsService::track('full_offer_viewed', [
                    'user_id'       => $userId,
                    'test_id'       => (int)$result['test_id'],
                    'modality_code' => 'full',
                    'lang'          => $lang,
                ]);
            }

            $fullModality = Database::fetchOne(
                "SELECT * FROM test_modalities WHERE test_version_id = ? AND modality_code = 'full' AND is_active = 1 LIMIT 1",
                [(int)$result['test_version_id']]
            );

            Response::view('evaluation/result-short', [
                'request'       => $request,
                'pageTitle'     => ($test['title'] ?? 'Result') . ' — ' . $presented['primary']['name'],
                'noindex'       => true,
                'test'          => $test,
                'result'        => $presented,
                'modalityCode'  => $modalityCode,
                'fullModality'  => $fullModality,
                'hasFullAccess' => $hasFullAccess,
                'products'      => $pricedProducts,
                'user'          => $user,
            ]);
        }

        // Full unlocked report (permanent)
        $ownedTestIds = $userId !== null ? EntitlementService::ownedTestIds($userId) : [];
        $recommendations = Test::getRecommendations((int)$result['test_id'], $lang, $ownedTestIds);
        $dailyTasks = Test::getDailyTasks((int)$result['test_id'], $lang);

        Response::view('evaluation/result-full', [
            'request'         => $request,
            'pageTitle'       => ($test['title'] ?? 'Full Report') . ' — ' . $presented['primary']['name'],
            'noindex'         => true,
            'test'            => $test,
            'result'          => $presented,
            'dailyTasks'      => $dailyTasks,
            'recommendations' => $recommendations,
            'user'            => $user,
        ]);
    }

    private function findAuthorizedAttempt(string $uuid, ?array $user = null, ?string $guestHash = null): ?array
    {
        if ($uuid === '') {
            return null;
        }
        $attempt = Database::fetchOne('SELECT * FROM test_attempts WHERE attempt_uuid = ? LIMIT 1', [$uuid]);
        if ($attempt === null) {
            return null;
        }
        if ($user === null && session_status() === PHP_SESSION_ACTIVE) {
            $user = AuthService::currentUser();
        }
        if ($guestHash === null) {
            $guestHash = AnswerRepository::guestSessionHash();
        }

        if ($attempt['user_id'] !== null) {
            if ($user === null || ((int)$attempt['user_id'] !== (int)$user['id'] && $user['role'] !== 'admin')) {
                return null;
            }
        } elseif ($attempt['guest_session_hash'] !== $guestHash) {
            return null;
        }

        return $attempt;
    }
}
