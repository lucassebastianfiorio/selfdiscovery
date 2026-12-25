<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Commerce\BundlePricingService;
use App\Commerce\CatalogService;
use App\Commerce\Gateways\BankTransferGateway;
use App\Commerce\Gateways\MercadoPagoProGateway;
use App\Commerce\Gateways\StripeCheckoutGateway;
use App\Commerce\OrderService;
use App\Core\App;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Engine\AnswerRepository;
use App\Services\AnalyticsService;
use App\Services\AuditService;
use App\Services\AuthService;

final class CheckoutController
{
    public function show(Request $request): void
    {
        $lang = $request->lang();
        $slug = (string)$request->query('product', '');
        $resultToken = trim((string)$request->query('result', ''));
        $coupleLinkId = (int)$request->query('couple_link', '0');
        if ($coupleLinkId <= 0) {
            $coupleLinkId = null;
        }
        $product = CatalogService::findBySlug($slug);
        if ($product === null) {
            Response::abort(404);
        }

        $user = AuthService::currentUser();
        $userId = $user !== null ? (int)$user['id'] : null;

        // Validate couple_link ownership, active status, and mutual consent when purchasing a couple report
        if ($coupleLinkId !== null) {
            if ($userId === null) {
                $nextUrl = '/checkout?product=' . urlencode($slug) . '&couple_link=' . $coupleLinkId;
                Response::redirect(App::getInstance()->url('/login?next=' . urlencode($nextUrl), $lang));
            }
            $cl = Database::fetchOne(
                "SELECT id, user_a_id, user_b_id, status, consent_a, consent_b
                 FROM couple_links
                 WHERE id = ? AND status = 'active' AND consent_a = 1 AND consent_b = 1
                 LIMIT 1",
                [$coupleLinkId]
            );
            if ($cl === null || ((int)$cl['user_a_id'] !== $userId && (int)$cl['user_b_id'] !== $userId)) {
                Security::flash('error', $lang === 'es'
                    ? 'El vínculo de pareja no es válido o no pertenece a tu cuenta.'
                    : 'This couple link is invalid or does not belong to your account.');
                Response::redirect(App::getInstance()->url('/account', $lang));
            }
        }

        // Validate result_token ownership (prevents accessing or buying against another user's attempt)
        if ($resultToken !== '') {
            $resRow = Database::fetchOne(
                'SELECT r.id, r.user_id, r.guest_session_hash, ta.status AS attempt_status
                 FROM test_results r
                 INNER JOIN test_attempts ta ON ta.id = r.attempt_id
                 WHERE r.result_token = ? LIMIT 1',
                [$resultToken]
            );
            $guestHash = AnswerRepository::guestSessionHash();
            $validOwner = $resRow !== null && (
                ($userId !== null && (int)($resRow['user_id'] ?? 0) === $userId)
                || ($resRow['user_id'] === null && (string)$resRow['guest_session_hash'] === $guestHash)
            );
            if ($resRow === null || !$validOwner) {
                unset($_SESSION['_pending_checkout']);
                Security::flash('error', $lang === 'es'
                    ? 'No se pudo recuperar ese intento o pertenece a otra cuenta. Puedes revisar tus evaluaciones desde tu cuenta.'
                    : 'Could not recover that assessment attempt or it belongs to another account. Check your assessments in your account.');
                Response::redirect(App::getInstance()->url($userId !== null ? '/account' : '/tests', $lang));
            }
            if (($resRow['attempt_status'] ?? '') !== 'completed') {
                Security::flash('error', $lang === 'es'
                    ? 'Debes finalizar el test antes de desbloquear el informe completo.'
                    : 'Please finish the assessment before unlocking the full report.');
                Response::redirect(App::getInstance()->url('/tests', $lang));
            }
        }

        // Persist checkout context in server session so login/register/refresh/back-button never lose it
        if ($userId === null) {
            $_SESSION['_pending_checkout'] = [
                'product' => $slug,
                'result'  => $resultToken,
                'ts'      => time(),
            ];
        }

        $pricingUsd = BundlePricingService::calculate($product, $userId, 'USD');

        // If authenticated user already owns this product/test, unlock directly without double purchase
        if ($userId !== null && !empty($pricingUsd['already_owned_all'])) {
            unset($_SESSION['_pending_checkout']);
            $target = $resultToken !== '' ? '/results/' . $resultToken : '/account';
            Security::flash('success', $lang === 'es' ? 'Ya tienes acceso permanente a este informe completo.' : 'You already own permanent access to this full report.');
            Response::redirect(App::getInstance()->url($target, $lang));
        }

        $pricingLocal = !empty($product['price_local'])
            ? BundlePricingService::calculate($product, $userId, (string)$product['local_currency'])
            : null;

        $stripe = new StripeCheckoutGateway();
        $mp = new MercadoPagoProGateway();
        $bt = new BankTransferGateway();

        $checkoutNext = '/checkout?product=' . urlencode($slug)
            . ($resultToken !== '' ? '&result=' . urlencode($resultToken) : '')
            . ($coupleLinkId !== null ? '&couple_link=' . $coupleLinkId : '');

        Response::view('checkout/checkout', [
            'request'             => $request,
            'pageTitle'           => $lang === 'es' ? 'Finalizar Compra' : 'Checkout',
            'product'             => $product,
            'pricingUsd'          => $pricingUsd,
            'pricingLocal'        => $pricingLocal,
            'resultToken'         => $resultToken,
            'coupleLinkId'        => $coupleLinkId,
            'checkoutNext'        => $checkoutNext,
            'stripeEnabled'       => $stripe->isConfigured(),
            'mpEnabled'           => $mp->isConfigured() && $pricingLocal !== null,
            'bankTransferEnabled' => $bt->isConfigured(),
            'user'                => $user,
        ]);
    }

    public function start(Request $request): void
    {
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::abort(403);
        }

        $user = AuthService::requireAuth($request);
        if (!Security::checkRateLimit('checkout_start_' . (int)$user['id'], 15, 600)) {
            Response::abort(429, 'Too many requests', $request->lang() === 'es' ? 'Demasiados intentos de pago. Intenta en unos minutos.' : 'Too many checkout attempts. Please try again in a few minutes.');
        }
        $slug = $request->string('product_slug');
        $gatewayCode = $request->string('gateway');
        $resultToken = $request->string('result_token');
        $rawCoupleLinkId = (int)$request->input('couple_link_id', '0');
        $contextCoupleLinkId = $rawCoupleLinkId > 0 ? $rawCoupleLinkId : null;
        $lang = $request->lang();

        if (!in_array($gatewayCode, ['stripe', 'mercadopago', 'bank_transfer'], true)) {
            Response::abort(400);
        }

        $product = CatalogService::findBySlug($slug);
        if ($product === null) {
            Response::abort(404);
        }

        if ($gatewayCode === 'mercadopago' && empty($product['price_local'])) {
            Security::flash('error', $lang === 'es' ? 'Este producto no tiene precio local configurado para MercadoPago.' : 'This product does not have a local price configured for MercadoPago.');
            Response::redirect(App::getInstance()->url('/checkout?product=' . urlencode($slug) . '&result=' . urlencode($resultToken), $lang));
        }

        $contextResultId = null;
        if ($resultToken !== '') {
            // Anti-IDOR + completed-attempt guard: only attach if owned by the authenticated user and finalized
            $resRow = Database::fetchOne(
                "SELECT r.id, r.user_id, ta.status AS attempt_status
                 FROM test_results r
                 INNER JOIN test_attempts ta ON ta.id = r.attempt_id
                 WHERE r.result_token = ? LIMIT 1",
                [$resultToken]
            );
            if ($resRow === null || (int)($resRow['user_id'] ?? 0) !== (int)$user['id']) {
                Security::flash('error', $lang === 'es' ? 'El intento asociado no pertenece a tu cuenta.' : 'The referenced attempt does not belong to your account.');
                Response::redirect(App::getInstance()->url('/account', $lang));
            }
            if (($resRow['attempt_status'] ?? '') !== 'completed') {
                Security::flash('error', $lang === 'es' ? 'El intento aún no está finalizado.' : 'This assessment attempt is not completed yet.');
                Response::redirect(App::getInstance()->url('/tests', $lang));
            }
            $contextResultId = (int)$resRow['id'];
        }

        if ($contextCoupleLinkId !== null) {
            $cl = Database::fetchOne(
                "SELECT id, user_a_id, user_b_id, status, consent_a, consent_b
                 FROM couple_links
                 WHERE id = ? AND status = 'active' AND consent_a = 1 AND consent_b = 1
                 LIMIT 1",
                [$contextCoupleLinkId]
            );
            if ($cl === null || ((int)$cl['user_a_id'] !== (int)$user['id'] && (int)$cl['user_b_id'] !== (int)$user['id'])) {
                Security::flash('error', $lang === 'es'
                    ? 'El vínculo de pareja no es válido o no tiene consentimiento activo.'
                    : 'The couple link is invalid or does not have active mutual consent.');
                Response::redirect(App::getInstance()->url('/account', $lang));
            }
        }

        $btCurrency = strtoupper($request->string('bt_currency', ''));
        if ($gatewayCode === 'mercadopago') {
            $currency = (string)$product['local_currency'];
        } elseif ($gatewayCode === 'bank_transfer') {
            $currency = ($btCurrency === 'USD' || empty($product['price_local'])) ? 'USD' : (string)$product['local_currency'];
        } else {
            $currency = 'USD';
        }
        $pricing = BundlePricingService::calculate($product, (int)$user['id'], $currency);

        if ($pricing['already_owned_all']) {
            unset($_SESSION['_pending_checkout']);
            Security::flash('success', $lang === 'es' ? 'Ya tienes acceso permanente a este contenido.' : 'You already own permanent access to this content.');
            $target = $resultToken !== '' ? '/results/' . $resultToken : '/account';
            Response::redirect(App::getInstance()->url($target, $lang));
        }

        // Prevent duplicate pending orders on rapid double-submit (reuse recent identical pending order within 15 min)
        $recentCutoff = gmdate('Y-m-d H:i:s', time() - 900);
        $existingPending = Database::fetchOne(
            "SELECT o.id, o.order_number, o.total_amount, o.currency
             FROM orders o
             INNER JOIN order_items oi ON oi.order_id = o.id
             WHERE o.user_id = ? AND oi.product_id = ? AND o.gateway = ? AND o.status = 'pending'
               AND o.currency = ? AND o.total_amount = ?
               AND COALESCE(o.context_result_id, 0) = ?
               AND COALESCE(o.context_couple_link_id, 0) = ?
               AND o.created_at >= ?
             ORDER BY o.id DESC LIMIT 1",
            [(int)$user['id'], (int)$product['id'], $gatewayCode, $currency, $pricing['final_amount'], (int)($contextResultId ?? 0), (int)($contextCoupleLinkId ?? 0), $recentCutoff]
        );

        $order = $existingPending !== null
            ? [
                'id'           => (int)$existingPending['id'],
                'order_number' => (string)$existingPending['order_number'],
                'total_amount' => (float)$existingPending['total_amount'],
                'currency'     => (string)$existingPending['currency'],
            ]
            : OrderService::createOrder((int)$user['id'], $product, $pricing, $gatewayCode, $contextResultId, $contextCoupleLinkId);

        unset($_SESSION['_pending_checkout']);

        AnalyticsService::track('checkout_started', [
            'user_id'    => (int)$user['id'],
            'product_id' => (int)$product['id'],
            'gateway'    => $gatewayCode,
            'lang'       => $lang,
        ]);

        // If 100% covered by bundle credit (final_amount == 0), grant immediately
        if ($order['total_amount'] <= 0.0) {
            OrderService::markPaid((int)$order['id'], 'CREDIT_COVERED_' . $order['order_number']);
            $target = $contextCoupleLinkId !== null
                ? '/couple/' . $contextCoupleLinkId
                : ($resultToken !== '' ? '/results/' . $resultToken : '/account');
            Response::redirect(App::getInstance()->url($target, $lang));
        }

        $app = App::getInstance();
        $successUrl = $app->url('/checkout/success?order=' . urlencode($order['order_number']), $lang);
        $cancelUrl  = $app->url('/checkout/cancel?order=' . urlencode($order['order_number']), $lang);

        $gateway = match ($gatewayCode) {
            'mercadopago'   => new MercadoPagoProGateway(),
            'bank_transfer' => new BankTransferGateway(),
            default         => new StripeCheckoutGateway(),
        };
        $res = $gateway->createCheckout($order, $product, $user, $successUrl, $cancelUrl, $lang);

        if (!$res['ok'] || empty($res['redirect_url'])) {
            Security::flash('error', $res['error'] ?? 'Payment gateway error.');
            Response::redirect($app->url('/checkout?product=' . urlencode($slug) . '&result=' . urlencode($resultToken), $lang));
        }

        Database::query(
            'UPDATE payments SET external_session_id = ?, updated_at = ? WHERE order_id = ?',
            [$res['session_id'] ?? null, gmdate('Y-m-d H:i:s'), (int)$order['id']]
        );

        Response::redirect($res['redirect_url']);
    }

    public function success(Request $request): void
    {
        $user = AuthService::requireAuth($request);
        $orderNumber = (string)$request->query('order', '');
        $order = Database::fetchOne(
            'SELECT * FROM orders WHERE order_number = ? AND user_id = ? LIMIT 1',
            [$orderNumber, (int)$user['id']]
        );
        if ($order === null) {
            Response::abort(404);
        }

        // Active verification fallback if webhook hasn't arrived yet
        if ($order['status'] === 'pending') {
            $stripeSessionId = (string)$request->query('session_id', '');
            $mpPaymentId = (string)$request->query('payment_id', '');

            if ($order['gateway'] === 'stripe' && $stripeSessionId !== '') {
                $gw = new StripeCheckoutGateway();
                $res = $gw->retrieveSession($stripeSessionId);
                if ($res['ok'] && ($res['body']['payment_status'] ?? '') === 'paid') {
                    $sBody = $res['body'];
                    $sOrderId = (int)($sBody['metadata']['order_id'] ?? $sBody['client_reference_id'] ?? 0);
                    $sCurrency = strtoupper((string)($sBody['currency'] ?? ''));
                    $sAmount = isset($sBody['amount_total']) ? ((float)$sBody['amount_total'] / 100.0) : -1.0;

                    if ($sOrderId === (int)$order['id']
                        && $sCurrency === strtoupper((string)$order['currency'])
                        && abs($sAmount - (float)$order['total_amount']) <= 0.01) {
                        OrderService::markPaid((int)$order['id'], (string)($sBody['payment_intent'] ?? $stripeSessionId));
                        $order['status'] = 'paid';
                    } else {
                        AuditService::log((int)$user['id'], 'payment_mismatch_rejected', 'order', (int)$order['id'], $request->ipHash(), [
                            'gateway' => 'stripe_success', 'expected_order' => (int)$order['id'], 'got_order' => $sOrderId,
                            'expected_amount' => (float)$order['total_amount'], 'got_amount' => $sAmount, 'got_currency' => $sCurrency,
                        ]);
                    }
                }
            } elseif ($order['gateway'] === 'mercadopago' && $mpPaymentId !== '') {
                $gw = new MercadoPagoProGateway();
                $res = $gw->getPayment($mpPaymentId);
                if ($res['ok'] && ($res['body']['status'] ?? '') === 'approved') {
                    $pBody = $res['body'];
                    $pOrderId = (int)($pBody['external_reference'] ?? 0);
                    $pCurrency = strtoupper((string)($pBody['currency_id'] ?? ''));
                    $pAmount = isset($pBody['transaction_amount']) ? (float)$pBody['transaction_amount'] : -1.0;

                    if ($pOrderId === (int)$order['id']
                        && $pCurrency === strtoupper((string)$order['currency'])
                        && abs($pAmount - (float)$order['total_amount']) <= 0.01) {
                        OrderService::markPaid((int)$order['id'], $mpPaymentId);
                        $order['status'] = 'paid';
                    } else {
                        AuditService::log((int)$user['id'], 'payment_mismatch_rejected', 'order', (int)$order['id'], $request->ipHash(), [
                            'gateway' => 'mp_success', 'expected_order' => (int)$order['id'], 'got_order' => $pOrderId,
                            'expected_amount' => (float)$order['total_amount'], 'got_amount' => $pAmount, 'got_currency' => $pCurrency,
                        ]);
                    }
                }
            }
        }

        $resultToken = '';
        if (!empty($order['context_result_id'])) {
            $resultToken = (string)Database::fetchValue('SELECT result_token FROM test_results WHERE id = ?', [(int)$order['context_result_id']]);
        }

        // Once payment is confirmed, redirect straight to the unlocked couple report or Full report
        if ($order['status'] === 'paid' && !empty($order['context_couple_link_id'])) {
            Security::flash('success', $request->lang() === 'es'
                ? '¡Pago confirmado! El informe conjunto de pareja está desbloqueado para ambos.'
                : 'Payment confirmed! Your joint couple report is now unlocked for both partners.');
            Response::redirect(App::getInstance()->url('/couple/' . (int)$order['context_couple_link_id'], $request->lang()));
        }
        if ($order['status'] === 'paid' && $resultToken !== '') {
            Security::flash('success', $request->lang() === 'es'
                ? '¡Pago confirmado! Tu informe completo permanente ya está desbloqueado.'
                : 'Payment confirmed! Your permanent full report is now unlocked.');
            Response::redirect(App::getInstance()->url('/results/' . $resultToken, $request->lang()));
        }

        Response::view('checkout/success', [
            'request'     => $request,
            'pageTitle'   => $request->lang() === 'es' ? 'Compra Confirmada' : 'Purchase Confirmed',
            'order'       => $order,
            'resultToken' => $resultToken,
            'user'        => $user,
        ]);
    }

    public function cancel(Request $request): void
    {
        $lang = $request->lang();
        $orderNumber = (string)$request->query('order', '');
        $user = AuthService::currentUser();
        Security::flash('error', $lang === 'es'
            ? 'El pago fue cancelado. Tus respuestas siguen guardadas y puedes reintentar cuando desees.'
            : 'Payment was cancelled. Your answers are safely saved and you can retry anytime.');

        if ($user !== null && $orderNumber !== '') {
            $row = Database::fetchOne(
                'SELECT r.result_token, p.slug AS product_slug
                 FROM orders o
                 LEFT JOIN test_results r ON r.id = o.context_result_id
                 LEFT JOIN order_items oi ON oi.order_id = o.id
                 LEFT JOIN products p ON p.id = oi.product_id
                 WHERE o.order_number = ? AND o.user_id = ? LIMIT 1',
                [$orderNumber, (int)$user['id']]
            );
            if ($row !== null && !empty($row['product_slug'])) {
                $qs = 'product=' . urlencode((string)$row['product_slug'])
                    . (!empty($row['result_token']) ? '&result=' . urlencode((string)$row['result_token']) : '');
                Response::redirect(App::getInstance()->url('/checkout?' . $qs, $lang));
            }
        }

        Response::redirect(App::getInstance()->url('/account', $lang));
    }

    public function stripeWebhook(Request $request): void
    {
        $payload = (string)file_get_contents('php://input');
        $sigHeader = (string)($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '');
        $gw = new StripeCheckoutGateway();

        if (!$gw->verifyWebhookSignature($payload, $sigHeader)) {
            Response::json(['ok' => false, 'error' => 'Invalid signature'], 401);
        }

        $event = json_decode($payload, true);
        if (!is_array($event) || empty($event['type'])) {
            Response::json(['ok' => false], 400);
        }

        $eventId = (string)($event['id'] ?? '');
        $type = (string)$event['type'];
        $obj = $event['data']['object'] ?? [];

        if ($type === 'checkout.session.completed' && ($obj['payment_status'] ?? '') === 'paid') {
            $orderId = (int)($obj['metadata']['order_id'] ?? $obj['client_reference_id'] ?? 0);
            if ($orderId > 0) {
                $orderRow = Database::fetchOne('SELECT id, currency, total_amount FROM orders WHERE id = ? LIMIT 1', [$orderId]);
                $paidCurr = strtoupper((string)($obj['currency'] ?? ''));
                $paidAmt  = isset($obj['amount_total']) ? ((float)$obj['amount_total'] / 100.0) : -1.0;

                if ($orderRow !== null
                    && $paidCurr === strtoupper((string)$orderRow['currency'])
                    && abs($paidAmt - (float)$orderRow['total_amount']) <= 0.01) {
                    OrderService::markPaid($orderId, (string)($obj['payment_intent'] ?? $obj['id'] ?? ''), $eventId);
                } else {
                    AuditService::log(null, 'payment_mismatch_rejected', 'order', $orderId, $request->ipHash(), [
                        'gateway' => 'stripe_webhook', 'got_amount' => $paidAmt, 'got_currency' => $paidCurr,
                    ]);
                }
            }
        } elseif ($type === 'charge.refunded') {
            $pi = (string)($obj['payment_intent'] ?? '');
            if ($pi !== '') {
                $orderId = (int)Database::fetchValue('SELECT order_id FROM payments WHERE external_payment_id = ? LIMIT 1', [$pi]);
                if ($orderId > 0) {
                    OrderService::markRefunded($orderId, null, 'Stripe charge refunded', null, $request->ipHash());
                }
            }
        }

        Response::json(['ok' => true]);
    }

    public function mercadopagoWebhook(Request $request): void
    {
        if (!Security::checkRateLimit('mp_webhook_' . $request->ipHash(), 60, 60)) {
            Response::json(['ok' => false, 'error' => 'Rate limited'], 429);
        }

        $raw = (string)file_get_contents('php://input');
        $body = json_decode($raw, true) ?: [];
        $dataId = (string)($body['data']['id'] ?? $request->query('data.id', $request->query('id', '')));

        $gw = new MercadoPagoProGateway();
        $xSig = (string)($_SERVER['HTTP_X_SIGNATURE'] ?? '');
        $xReqId = (string)($_SERVER['HTTP_X_REQUEST_ID'] ?? '');

        if ($dataId !== '' && !$gw->verifyWebhookSignature($xSig, $xReqId, $dataId)) {
            Response::json(['ok' => false, 'error' => 'Invalid signature'], 401);
        }

        if ($dataId !== '') {
            // Always verify real status directly with MercadoPago API
            $paymentRes = $gw->getPayment($dataId);
            if ($paymentRes['ok']) {
                $p = $paymentRes['body'];
                $orderId = (int)($p['external_reference'] ?? 0);
                $status = (string)($p['status'] ?? '');
                if ($orderId > 0) {
                    if ($status === 'approved') {
                        $orderRow = Database::fetchOne('SELECT id, currency, total_amount FROM orders WHERE id = ? LIMIT 1', [$orderId]);
                        $paidCurr = strtoupper((string)($p['currency_id'] ?? ''));
                        $paidAmt  = isset($p['transaction_amount']) ? (float)$p['transaction_amount'] : -1.0;

                        if ($orderRow !== null
                            && $paidCurr === strtoupper((string)$orderRow['currency'])
                            && abs($paidAmt - (float)$orderRow['total_amount']) <= 0.01) {
                            OrderService::markPaid($orderId, $dataId, 'mp_' . $dataId);
                        } else {
                            AuditService::log(null, 'payment_mismatch_rejected', 'order', $orderId, $request->ipHash(), [
                                'gateway' => 'mp_webhook', 'got_amount' => $paidAmt, 'got_currency' => $paidCurr,
                            ]);
                        }
                    } elseif (in_array($status, ['refunded', 'charged_back'], true)) {
                        OrderService::markRefunded($orderId, null, 'MercadoPago ' . $status, null, $request->ipHash());
                    }
                }
            }
        }

        Response::json(['ok' => true]);
    }

    public function bankTransferShow(Request $request): void
    {
        $user = AuthService::requireAuth($request);
        $lang = $request->lang();
        $orderNumber = (string)$request->query('order', '');

        $order = Database::fetchOne(
            "SELECT * FROM orders WHERE order_number = ? AND user_id = ? AND gateway = 'bank_transfer' LIMIT 1",
            [$orderNumber, (int)$user['id']]
        );
        if ($order === null) {
            Response::abort(404);
        }

        $transfer = Database::fetchOne(
            'SELECT * FROM bank_transfer_requests WHERE order_id = ? LIMIT 1',
            [(int)$order['id']]
        );

        $resultToken = '';
        if (!empty($order['context_result_id'])) {
            $resultToken = (string)Database::fetchValue('SELECT result_token FROM test_results WHERE id = ?', [(int)$order['context_result_id']]);
        }

        $bt = new BankTransferGateway();
        Response::view('checkout/bank-transfer', [
            'request'     => $request,
            'pageTitle'   => $lang === 'es' ? 'Pago por Transferencia Bancaria' : 'Bank Transfer Payment',
            'order'       => $order,
            'transfer'    => $transfer,
            'bankDetails' => $bt->getBankDetails($lang),
            'resultToken' => $resultToken,
            'user'        => $user,
        ]);
    }

    public function bankTransferSubmit(Request $request): void
    {
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::abort(403);
        }
        $user = AuthService::requireAuth($request);
        $lang = $request->lang();
        $orderNumber = $request->string('order_number');
        $redirectUrl = App::getInstance()->url('/checkout/bank-transfer?order=' . urlencode($orderNumber), $lang);

        if (!Security::checkRateLimit('bt_upload_' . (int)$user['id'], 10, 3600)) {
            Security::flash('error', $lang === 'es' ? 'Demasiados intentos de subida de comprobante. Intenta más tarde.' : 'Too many receipt upload attempts. Please try again later.');
            Response::redirect($redirectUrl);
        }

        $order = Database::fetchOne(
            "SELECT * FROM orders WHERE order_number = ? AND user_id = ? AND gateway = 'bank_transfer' LIMIT 1",
            [$orderNumber, (int)$user['id']]
        );
        if ($order === null) {
            Response::abort(404);
        }
        if ($order['status'] === 'paid') {
            Security::flash('success', $lang === 'es' ? 'Esta orden ya se encuentra aprobada.' : 'This order is already approved.');
            Response::redirect($redirectUrl);
        }

        $existing = Database::fetchOne('SELECT id, status FROM bank_transfer_requests WHERE order_id = ? LIMIT 1', [(int)$order['id']]);
        if ($existing !== null && $existing['status'] === 'pending') {
            Security::flash('error', $lang === 'es' ? 'Ya enviaste un comprobante y está pendiente de revisión.' : 'You already submitted a receipt pending review.');
            Response::redirect($redirectUrl);
        }

        $payerName = substr($request->string('payer_name'), 0, 150);
        $refCode   = substr($request->string('reference_code'), 0, 120);
        $txDate    = $request->string('transfer_date');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $txDate)) {
            $txDate = gmdate('Y-m-d');
        }

        if ($payerName === '' || $refCode === '') {
            Security::flash('error', $lang === 'es' ? 'Completa el titular y el número de referencia.' : 'Please fill in the payer name and reference number.');
            Response::redirect($redirectUrl);
        }

        // Strict file validation (never trust client filename or extension)
        $file = $_FILES['receipt'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Security::flash('error', $lang === 'es' ? 'Debes adjuntar un comprobante válido.' : 'Please attach a valid receipt file.');
            Response::redirect($redirectUrl);
        }
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > 5 * 1024 * 1024) {
            Security::flash('error', $lang === 'es' ? 'El archivo supera el tamaño máximo permitido (5 MB).' : 'File exceeds maximum allowed size (5 MB).');
            Response::redirect($redirectUrl);
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            Security::flash('error', $lang === 'es' ? 'Carga de archivo inválida.' : 'Invalid file upload.');
            Response::redirect($redirectUrl);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $realMime = (string)$finfo->file($tmpPath);
        $allowedMap = [
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
            'application/pdf' => 'pdf',
        ];
        if (!isset($allowedMap[$realMime])) {
            Security::flash('error', $lang === 'es' ? 'Formato no permitido. Usa JPG, PNG, WEBP o PDF.' : 'Unsupported file format. Please upload JPG, PNG, WEBP, or PDF.');
            Response::redirect($redirectUrl);
        }

        // Deep structural verification: verify image dimensions or PDF magic header
        if ($realMime === 'application/pdf') {
            $fh = @fopen($tmpPath, 'rb');
            $head = $fh ? (string)fread($fh, 5) : '';
            if ($fh) {
                fclose($fh);
            }
            if ($head !== '%PDF-') {
                Security::flash('error', $lang === 'es' ? 'El archivo PDF está dañado o no es válido.' : 'The PDF file is invalid or corrupted.');
                Response::redirect($redirectUrl);
            }
        } else {
            $imgInfo = @getimagesize($tmpPath);
            if ($imgInfo === false || $imgInfo[0] < 10 || $imgInfo[1] < 10 || $imgInfo[0] > 6000 || $imgInfo[1] > 6000) {
                Security::flash('error', $lang === 'es' ? 'La imagen no es válida o excede las dimensiones permitidas (6000×6000).' : 'Invalid image or dimensions exceed 6000×6000px.');
                Response::redirect($redirectUrl);
            }
        }

        // Store strictly outside public/ with random filename
        $privateDir = App::getInstance()->rootPath('storage/private/receipts');
        if (!is_dir($privateDir)) {
            @mkdir($privateDir, 0750, true);
        }
        $htFile = App::getInstance()->rootPath('storage/private/.htaccess');
        if (!is_file($htFile)) {
            @file_put_contents($htFile, "Require all denied\nDeny from all\n");
        }

        $safeName = 'rcpt_' . gmdate('Ymd') . '_' . bin2hex(random_bytes(12)) . '.' . $allowedMap[$realMime];
        $destPath = $privateDir . '/' . $safeName;
        if (!move_uploaded_file($tmpPath, $destPath)) {
            Security::flash('error', $lang === 'es' ? 'No se pudo guardar el comprobante. Intenta nuevamente.' : 'Could not store receipt file. Please try again.');
            Response::redirect($redirectUrl);
        }
        @chmod($destPath, 0640);

        $now = gmdate('Y-m-d H:i:s');
        if ($existing !== null) {
            Database::query(
                "UPDATE bank_transfer_requests
                 SET reference_code = ?, payer_name = ?, transfer_date = ?, receipt_path = ?, receipt_mime = ?, receipt_size = ?,
                     status = 'pending', rejection_reason = NULL, reviewed_by = NULL, reviewed_at = NULL, updated_at = ?
                 WHERE id = ?",
                [$refCode, $payerName, $txDate, $safeName, $realMime, $size, $now, (int)$existing['id']]
            );
            $reqId = (int)$existing['id'];
        } else {
            Database::query(
                "INSERT INTO bank_transfer_requests (order_id, user_id, reference_code, payer_name, transfer_date, amount, currency, receipt_path, receipt_mime, receipt_size, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?)",
                [(int)$order['id'], (int)$user['id'], $refCode, $payerName, $txDate, (float)$order['total_amount'], (string)$order['currency'], $safeName, $realMime, $size, $now, $now]
            );
            $reqId = Database::lastInsertId();
        }

        Database::query("UPDATE orders SET status = 'pending' WHERE id = ?", [(int)$order['id']]);
        Database::query("UPDATE payments SET status = 'pending', updated_at = ? WHERE order_id = ?", [$now, (int)$order['id']]);

        AuditService::log((int)$user['id'], 'bank_transfer_submitted', 'bank_transfer', $reqId, $request->ipHash(), ['order_id' => (int)$order['id'], 'ref' => $refCode]);

        Security::flash('success', $lang === 'es' ? '¡Comprobante enviado! Revisaremos tu transferencia y te notificaremos pronto.' : 'Receipt submitted! We will review your transfer and notify you soon.');
        Response::redirect($redirectUrl);
    }

    /**
     * Lightweight authenticated JSON endpoint so pending checkout / bank-transfer screens
     * auto-activate and redirect the user as soon as payment is approved (no manual reload needed).
     */
    public function orderStatus(Request $request): void
    {
        $user = AuthService::currentUser();
        Security::releaseSessionLock();
        if ($user === null) {
            Response::json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }
        if (!Security::checkRateLimit('order_status_' . (int)$user['id'], 120, 60)) {
            Response::json(['ok' => false, 'error' => 'Rate limited'], 429);
        }

        $orderNumber = trim((string)$request->query('order', ''));
        if ($orderNumber === '') {
            Response::json(['ok' => false, 'error' => 'Missing order'], 400);
        }

        $order = Database::fetchOne(
            'SELECT id, status, context_result_id, context_couple_link_id FROM orders WHERE order_number = ? AND user_id = ? LIMIT 1',
            [$orderNumber, (int)$user['id']]
        );
        if ($order === null) {
            Response::json(['ok' => false, 'error' => 'Not found'], 404);
        }

        $bt = Database::fetchOne(
            'SELECT status, rejection_reason FROM bank_transfer_requests WHERE order_id = ? LIMIT 1',
            [(int)$order['id']]
        );

        $redirectUrl = null;
        if ($order['status'] === 'paid') {
            $lang = $request->lang();
            if (!empty($order['context_couple_link_id'])) {
                $redirectUrl = App::getInstance()->url('/couple/' . (int)$order['context_couple_link_id'], $lang);
            } else {
                $resultToken = !empty($order['context_result_id'])
                    ? (string)Database::fetchValue('SELECT result_token FROM test_results WHERE id = ?', [(int)$order['context_result_id']])
                    : '';
                $redirectUrl = App::getInstance()->url($resultToken !== '' ? '/results/' . $resultToken : '/account', $lang);
            }
        }

        Response::json([
            'ok'               => true,
            'order_status'     => (string)$order['status'],
            'bt_status'        => $bt !== null ? (string)$bt['status'] : null,
            'rejection_reason' => $bt !== null ? ($bt['rejection_reason'] ?? null) : null,
            'redirect_url'     => $redirectUrl,
        ]);
    }
}
