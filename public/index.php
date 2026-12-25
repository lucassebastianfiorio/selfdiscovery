<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Core/App.php';

use App\Controllers\AdminBankTransferController;
use App\Controllers\AdminController;
use App\Controllers\AdminUsersController;
use App\Controllers\AuthController;
use App\Controllers\CheckoutController;
use App\Controllers\EvaluationController;
use App\Controllers\PartnerController;
use App\Controllers\PortalController;
use App\Controllers\PublicController;
use App\Controllers\ShareController;
use App\Core\App;
use App\Core\Cache;
use App\Core\CatalogContentSeeder;
use App\Core\CatalogSeeder;
use App\Core\Database;
use App\Core\EnneagramSeeder;
use App\Core\I18n;
use App\Core\InterpretationSeeder;
use App\Core\Request;
use App\Core\Router;
use App\Core\Schema;
use App\Core\Security;
use App\Core\Settings;
use App\Core\TestsMarkdownSeeder;

$app = App::boot(dirname(__DIR__));

if (!$app->isInstalled()) {
    $installFile = $app->rootPath('install.php');
    if (is_file($installFile)) {
        header('Location: ' . $app->basePath() . '/install.php');
        exit;
    }
    http_response_code(503);
    exit('Application not configured.');
}

$reqUri = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$isStatelessRoute = str_contains($reqUri, '/api/v1/webhooks/') || str_ends_with($reqUri, '/sitemap.xml');
if (!$isStatelessRoute) {
    Security::startSession();
}

// Auto-upgrade DB schema once when a new schema version is deployed (zero overhead afterwards via file cache)
if (Settings::get('schema_version', '1.0.0') !== '5.5.1') {
    $pdo = Database::connection();
    Schema::migrate($pdo);
    Schema::seedLoveLanguageContent($pdo);
    CatalogSeeder::seedAll($pdo);
    CatalogContentSeeder::seedAll($pdo);
    EnneagramSeeder::seed($pdo);
    // Integrate all 32 bilingual Likert tests from tests.md (idempotent, preserves historical attempts/results)
    TestsMarkdownSeeder::seedAll($pdo, $app->rootPath());
    // Repair any existing test_dimensions rows where code leaked as name (FL, NO, GF, RF) across all versions
    $pdo->exec("UPDATE test_dimensions SET name_es = 'Flexibilidad', name_en = 'Flexibility', short_label_es = 'Flexibilidad', short_label_en = 'Flexibility' WHERE code = 'FL' AND (name_es = 'FL' OR name_en = 'FL')");
    $pdo->exec("UPDATE test_dimensions SET name_es = 'Nostalgia y rigidez', name_en = 'Rigidity & Nostalgia', short_label_es = 'Nostalgia y rigidez', short_label_en = 'Rigidity & Nostalgia' WHERE code = 'NO' AND (name_es = 'NO' OR name_en = 'NO')");
    $pdo->exec("UPDATE test_dimensions SET name_es = 'Banderas verdes', name_en = 'Green Flags', short_label_es = 'Banderas verdes', short_label_en = 'Green Flags' WHERE code = 'GF' AND (name_es = 'GF' OR name_en = 'GF')");
    $pdo->exec("UPDATE test_dimensions SET name_es = 'Banderas rojas', name_en = 'Red Flags', short_label_es = 'Banderas rojas', short_label_en = 'Red Flags' WHERE code = 'RF' AND (name_es = 'RF' OR name_en = 'RF')");
    // Seed dynamic interpretation rules (bands, combinations, profiles, 7-day action items)
    InterpretationSeeder::seedAll($pdo);
    // Clean any legacy "(SHORT)" / "(FULL)" labels from seeded FAQs
    $pdo->exec("UPDATE test_translations SET faq_json = REPLACE(REPLACE(faq_json, ' (SHORT)', ''), ' (FULL)', '') WHERE faq_json LIKE '%(SHORT)%' OR faq_json LIKE '%(FULL)%'");
    // Normalize any remaining Argentine voseo in seeded Spanish test titles/options to neutral Spanish
    $pdo->exec("UPDATE test_translations SET title = REPLACE(REPLACE(REPLACE(title, '¿Qué personaje de ficción sos?', '¿Qué personaje de ficción eres?'), '¿Qué edad mental tenés?', '¿Qué edad mental tienes?'), '¿Qué tan difícil es convivir con vos?', '¿Qué tan difícil es convivir contigo?'), h1 = REPLACE(REPLACE(REPLACE(h1, '¿Qué personaje de ficción sos?', '¿Qué personaje de ficción eres?'), '¿Qué edad mental tenés?', '¿Qué edad mental tienes?'), '¿Qué tan difícil es convivir con vos?', '¿Qué tan difícil es convivir contigo?'), seo_title = REPLACE(REPLACE(REPLACE(seo_title, '¿Qué personaje de ficción sos?', '¿Qué personaje de ficción eres?'), '¿Qué edad mental tenés?', '¿Qué edad mental tienes?'), '¿Qué tan difícil es convivir con vos?', '¿Qué tan difícil es convivir contigo?') WHERE lang = 'es'");
    $pdo->exec("UPDATE test_options SET text_es = REPLACE(REPLACE(text_es, 'de vos\"', 'de ti\"'), '\"acá estoy\"', '\"aquí estoy\"') WHERE text_es LIKE '%de vos\"%' OR text_es LIKE '%\"acá estoy\"%'");
    // Ensure every active paid product has an ARS local price configured so all plans show USD + ARS
    $pdo->exec("UPDATE products SET local_currency = 'ARS', price_local = ROUND(price_usd * 1000, 2) WHERE price_local IS NULL AND price_usd > 0");
    Settings::set('schema_version', '5.5.1');
    Cache::deleteFile('published_tests_en');
    Cache::deleteFile('published_tests_es');
    Cache::deleteFile('sitemap_xml');
}

$request = new Request();
I18n::getInstance()->setLang($request->lang());

$router = new Router();

// --- Web Pública & SEO (soportan / y /es/) ---
$router->get('/', [PublicController::class, 'home']);
$router->get('/tests', [PublicController::class, 'testsIndex']);
$router->get('/tests/{slug}', [PublicController::class, 'testLanding']);
$router->get('/terms', [PublicController::class, 'terms']);
$router->get('/privacy', [PublicController::class, 'privacy']);
$router->get('/sitemap.xml', [PublicController::class, 'sitemap']);

// --- Autenticación ---
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/forgot-password', [AuthController::class, 'showForgot']);
$router->post('/forgot-password', [AuthController::class, 'sendReset']);
$router->get('/reset-password', [AuthController::class, 'showReset']);
$router->post('/reset-password', [AuthController::class, 'resetPassword']);

// --- Motor Universal de Evaluación ---
$router->get('/tests/{slug}/start', [EvaluationController::class, 'start']);
$router->post('/tests/{slug}/age-confirm', [EvaluationController::class, 'confirmAge']);
$router->post('/api/v1/attempts/answer', [EvaluationController::class, 'saveAnswer']);
$router->post('/api/v1/attempts/complete', [EvaluationController::class, 'completeAttempt']);
$router->get('/results/{token}', [EvaluationController::class, 'showResult']);
$router->get('/share/{token}', [ShareController::class, 'show']);

// --- Compras, Checkout Oficial, Transferencias y Webhooks ---
$router->get('/checkout', [CheckoutController::class, 'show']);
$router->post('/checkout/start', [CheckoutController::class, 'start']);
$router->get('/checkout/bank-transfer', [CheckoutController::class, 'bankTransferShow']);
$router->post('/checkout/bank-transfer', [CheckoutController::class, 'bankTransferSubmit']);
$router->get('/checkout/success', [CheckoutController::class, 'success']);
$router->get('/checkout/cancel', [CheckoutController::class, 'cancel']);
$router->get('/api/v1/orders/status', [CheckoutController::class, 'orderStatus']);
$router->post('/api/v1/webhooks/stripe', [CheckoutController::class, 'stripeWebhook']);
$router->post('/api/v1/webhooks/mercadopago', [CheckoutController::class, 'mercadopagoWebhook']);

// --- Portal de Usuario y Privacidad ---
$router->get('/account', [PortalController::class, 'dashboard']);
$router->get('/account/privacy/export', [PortalController::class, 'exportData']);
$router->post('/account/privacy/delete', [PortalController::class, 'deleteAccount']);

// --- Invitaciones de Pareja y Compatibilidad ---
$router->post('/partner/invite', [PartnerController::class, 'createInvite']);
$router->get('/invite/{token}', [PartnerController::class, 'showInvite']);
$router->post('/invite/{token}', [PartnerController::class, 'acceptInvite']);
$router->get('/couple/{id}', [PartnerController::class, 'showCouple']);
$router->post('/couple/{id}/unlink', [PartnerController::class, 'unlink']);

// --- Panel Administrativo ---
$router->get('/admin', [AdminController::class, 'dashboard']);

// Tests (listado + creación/edición dedicada + ficha 8 pestañas)
$router->get('/admin/tests', [AdminController::class, 'tests']);
$router->get('/admin/tests/new', [AdminController::class, 'newTestForm']);
$router->post('/admin/tests/create', [AdminController::class, 'createTest']);
$router->post('/admin/tests/bulk', [AdminController::class, 'bulkTests']);
$router->get('/admin/tests/{id}', [AdminController::class, 'testSheet']);
$router->post('/admin/tests/{id}/delete', [AdminController::class, 'deleteTest']);
$router->post('/admin/tests/{id}/general', [AdminController::class, 'saveTestGeneral']);
$router->post('/admin/tests/{id}/modalities/save', [AdminController::class, 'saveModality']);
$router->post('/admin/tests/{id}/modalities/create', [AdminController::class, 'createModality']);
$router->post('/admin/tests/{id}/pricing/save', [AdminController::class, 'saveTestPricing']);
$router->post('/admin/tests/{id}/seo/save', [AdminController::class, 'saveTestSeo']);
$router->post('/admin/tests/{id}/questions/toggle', [AdminController::class, 'toggleQuestion']);
$router->post('/admin/tests/{id}/questions/save', [AdminController::class, 'saveQuestion']);
$router->post('/admin/tests/{id}/dimensions/save', [AdminController::class, 'saveDimension']);
$router->post('/admin/tests/{id}/scoring/save', [AdminController::class, 'saveVersionScoring']);
$router->post('/admin/tests/{id}/bands/save', [AdminController::class, 'saveDimensionBand']);
$router->post('/admin/tests/{id}/combinations/save', [AdminController::class, 'saveCombinationRule']);
$router->post('/admin/tests/{id}/actions/save', [AdminController::class, 'saveActionItem']);
$router->post('/admin/tests/{id}/rules/delete', [AdminController::class, 'deleteInterpretationRule']);
$router->get('/admin/versions/{id}', [AdminController::class, 'editVersion']);
$router->post('/admin/versions/{id}/dimensions', [AdminController::class, 'addDimension']);
$router->post('/admin/versions/{id}/questions', [AdminController::class, 'addQuestion']);
$router->post('/admin/versions/{id}/variants/default', [AdminController::class, 'setDefaultVariant']);
$router->post('/admin/versions/{id}/clone', [AdminController::class, 'cloneDraft']);
$router->post('/admin/versions/{id}/publish', [AdminController::class, 'publishVersion']);

// Productos (listado + páginas independientes crear/editar)
$router->get('/admin/products', [AdminController::class, 'products']);
$router->get('/admin/products/new', [AdminController::class, 'productForm']);
$router->get('/admin/products/{id}/edit', [AdminController::class, 'productForm']);
$router->post('/admin/products/save', [AdminController::class, 'saveProduct']);
$router->post('/admin/products/bulk', [AdminController::class, 'bulkProducts']);
$router->post('/admin/products/{id}/delete', [AdminController::class, 'deleteProduct']);

// Órdenes y Transferencias Bancarias
$router->get('/admin/orders', [AdminController::class, 'orders']);
$router->post('/admin/orders/{id}/refund', [AdminController::class, 'refundOrder']);
$router->get('/admin/bank-transfers', [AdminBankTransferController::class, 'index']);
$router->get('/api/v1/admin/notifications', [AdminBankTransferController::class, 'notificationsPoll']);
$router->get('/admin/bank-transfers/{id}/receipt', [AdminBankTransferController::class, 'receipt']);
$router->post('/admin/bank-transfers/{id}/approve', [AdminBankTransferController::class, 'approve']);
$router->post('/admin/bank-transfers/{id}/reject', [AdminBankTransferController::class, 'reject']);

// Entitlements (listado + páginas independientes otorgar/editar)
$router->get('/admin/entitlements', [AdminController::class, 'entitlements']);
$router->get('/admin/entitlements/new', [AdminController::class, 'entitlementForm']);
$router->get('/admin/entitlements/{id}/edit', [AdminController::class, 'entitlementForm']);
$router->post('/admin/entitlements/grant', [AdminController::class, 'grantEntitlement']);
$router->post('/admin/entitlements/bulk', [AdminController::class, 'bulkEntitlements']);
$router->post('/admin/entitlements/{id}/update', [AdminController::class, 'updateEntitlement']);
$router->post('/admin/entitlements/{id}/revoke', [AdminController::class, 'revokeEntitlement']);

// Usuarios
$router->get('/admin/users', [AdminUsersController::class, 'index']);
$router->get('/admin/users/new', [AdminUsersController::class, 'createForm']);
$router->post('/admin/users/create', [AdminUsersController::class, 'create']);
$router->post('/admin/users/bulk', [AdminUsersController::class, 'bulkUsers']);
$router->get('/admin/users/{id}', [AdminUsersController::class, 'show']);
$router->get('/admin/users/{id}/edit', [AdminUsersController::class, 'editForm']);
$router->post('/admin/users/{id}/edit', [AdminUsersController::class, 'update']);
$router->post('/admin/users/{id}/toggle-status', [AdminUsersController::class, 'toggleStatus']);

// Analítica y Configuración
$router->get('/admin/analytics', [AdminController::class, 'analytics']);
$router->get('/admin/analytics/csv', [AdminController::class, 'exportAnalyticsCsv']);
$router->get('/admin/settings', [AdminController::class, 'settings']);
$router->post('/admin/settings/save', [AdminController::class, 'saveSettings']);
$router->post('/admin/settings/test', [AdminController::class, 'testGateways']);

$router->dispatch($request);
