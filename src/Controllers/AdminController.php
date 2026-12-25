<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Commerce\EntitlementService;
use App\Commerce\Gateways\MercadoPagoProGateway;
use App\Commerce\Gateways\StripeCheckoutGateway;
use App\Commerce\OrderService;
use App\Commerce\PricingResolverService;
use App\Core\App;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Schema;
use App\Core\Security;
use App\Core\Settings;
use App\Engine\QuestionEngine;
use App\Engine\ScoringEngine;
use App\Engine\VersionManager;
use App\Services\AnalyticsService;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\EmailService;
use App\Services\PermissionService;

final class AdminController
{
    public function dashboard(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.dashboard');

        $commercial = AnalyticsService::commercialSummary(null, 30, null);
        $kpis = [
            'users'      => (int)Database::fetchValue('SELECT COUNT(*) FROM users WHERE deleted_at IS NULL'),
            'tests'      => (int)Database::fetchValue('SELECT COUNT(*) FROM tests'),
            'attempts'   => (int)Database::fetchValue('SELECT COUNT(*) FROM test_attempts WHERE is_admin_test = 0'),
            'completed'  => (int)Database::fetchValue("SELECT COUNT(*) FROM test_attempts WHERE is_admin_test = 0 AND status = 'completed'"),
            'orders'     => (int)Database::fetchValue("SELECT COUNT(*) FROM orders WHERE status = 'paid'"),
            'by_currency'=> $commercial['by_currency'],
        ];
        $recentOrders = Database::fetchAll(
            'SELECT o.*, u.email FROM orders o INNER JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC LIMIT 10'
        );

        Response::view('admin/dashboard', [
            'request'      => $request,
            'pageTitle'    => 'Admin Dashboard',
            'admin'        => $admin,
            'kpis'         => $kpis,
            'recentOrders' => $recentOrders,
        ], 'layouts/admin');
    }

    public function tests(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.tests.manage');

        $q        = trim((string)$request->query('q', ''));
        $category = trim((string)$request->query('category', ''));
        $status   = trim((string)$request->query('status', 'all'));
        $page     = max(1, (int)$request->query('page', 1));
        $perPage  = self::resolvePerPage($request, 'tests', 15);
        $offset   = ($page - 1) * $perPage;

        $where  = ['1=1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(t.slug LIKE ? OR EXISTS (SELECT 1 FROM test_translations tt INNER JOIN test_versions tv ON tv.id = tt.test_version_id WHERE tv.test_id = t.id AND tt.title LIKE ?))';
            $like = '%' . $q . '%';
            array_push($params, $like, $like);
        }
        if ($category !== '') {
            $where[] = 't.category = ?';
            $params[] = $category;
        }
        if ($status === 'active') {
            $where[] = 't.is_active = 1';
        } elseif ($status === 'draft') {
            $where[] = 't.is_active = 0';
        }
        $whereSql = implode(' AND ', $where);

        $total = (int)Database::fetchValue("SELECT COUNT(*) FROM tests t WHERE {$whereSql}", $params);
        $lang = $request->lang();

        $tests = Database::fetchAll(
            "SELECT t.*,
                    (SELECT tt.title FROM test_translations tt
                     INNER JOIN test_versions tv ON tv.id = tt.test_version_id
                     WHERE tv.test_id = t.id AND tt.lang = ?
                     ORDER BY (tv.id = t.active_version_id) DESC, tv.version_number DESC LIMIT 1) AS display_title,
                    (SELECT COUNT(*) FROM test_versions tv WHERE tv.test_id = t.id) AS version_count,
                    (SELECT id FROM test_versions tv WHERE tv.test_id = t.id ORDER BY tv.version_number DESC LIMIT 1) AS latest_version_id,
                    (SELECT status FROM test_versions tv WHERE tv.test_id = t.id ORDER BY tv.version_number DESC LIMIT 1) AS latest_status,
                    (SELECT COUNT(*) FROM test_attempts ta WHERE ta.test_id = t.id) AS attempts_count
             FROM tests t
             WHERE {$whereSql}
             ORDER BY t.is_active DESC, t.sort_order ASC, t.id ASC
             LIMIT {$perPage} OFFSET {$offset}",
            array_merge([$lang], $params)
        );

        Response::view('admin/tests', [
            'request'    => $request,
            'pageTitle'  => $lang === 'es' ? 'Tests y Versiones' : 'Tests & Versions',
            'admin'      => $admin,
            'tests'      => $tests,
            'q'          => $q,
            'category'   => $category,
            'status'     => $status,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => max(1, (int)ceil($total / $perPage)),
            'total'      => $total,
        ], 'layouts/admin');
    }

    public function bulkTests(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.tests.manage');
        $this->assertCsrf($request);

        $lang = $request->lang();
        $action = $request->string('bulk_action');
        $ids = is_array($request->input('ids')) ? array_values(array_unique(array_filter(array_map('intval', $request->input('ids'))))) : [];

        if (empty($ids) || !in_array($action, ['publish', 'unpublish'], true)) {
            Security::flash('error', $lang === 'es' ? 'Selecciona al menos un test y una acción válida.' : 'Select at least one test and a valid action.');
            Response::redirect(App::getInstance()->url('/admin/tests', $lang));
        }

        $okCount = 0;
        $failDetails = [];
        $now = gmdate('Y-m-d H:i:s');

        foreach ($ids as $tid) {
            if ($action === 'publish') {
                $vid = (int)Database::fetchValue('SELECT id FROM test_versions WHERE test_id = ? ORDER BY version_number DESC LIMIT 1', [$tid]);
                if ($vid <= 0) {
                    $failDetails[] = "#{$tid}";
                    continue;
                }
                $res = VersionManager::publish($vid);
                if ($res['ok']) {
                    Database::query("UPDATE tests SET availability_status = 'active', is_active = 1, updated_at = ? WHERE id = ?", [$now, $tid]);
                    $this->invalidateTestCaches($tid);
                    $okCount++;
                } else {
                    $slug = (string)Database::fetchValue('SELECT slug FROM tests WHERE id = ?', [$tid]);
                    $failDetails[] = ($slug ?: "#{$tid}") . ': ' . ($res['errors'][0] ?? 'invalid');
                }
            } else {
                Database::query("UPDATE tests SET is_active = 0, availability_status = 'inactive', updated_at = ? WHERE id = ?", [$now, $tid]);
                $this->invalidateTestCaches($tid);
                $okCount++;
            }
        }

        AuditService::log((int)$admin['id'], 'tests_bulk_' . $action, 'test', null, $request->ipHash(), ['ids' => $ids, 'ok' => $okCount]);

        if ($okCount > 0) {
            $msg = $action === 'publish'
                ? ($lang === 'es' ? "Se publicaron {$okCount} tests correctamente." : "Published {$okCount} tests successfully.")
                : ($lang === 'es' ? "Se desactivaron {$okCount} tests correctamente." : "Deactivated {$okCount} tests successfully.");
            Security::flash('success', $msg);
        }
        if (!empty($failDetails)) {
            Security::flash('error', ($lang === 'es' ? 'Algunos tests no pudieron publicarse: ' : 'Some tests could not be published: ') . implode(' | ', array_slice($failDetails, 0, 4)));
        }

        Response::redirect(App::getInstance()->url('/admin/tests', $lang));
    }

    public function newTestForm(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.tests.manage');

        Response::view('admin/test-form', [
            'request'   => $request,
            'pageTitle' => $request->lang() === 'es' ? 'Nuevo Test' : 'New Test',
            'admin'     => $admin,
        ], 'layouts/admin');
    }

    public function createTest(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.tests.manage');
        $this->assertCsrf($request);

        $lang = $request->lang();
        $slug = strtolower(preg_replace('/[^a-z0-9\-]/', '-', $request->string('slug')));
        $slug = trim($slug, '-');
        $titleEn = $request->string('title_en');
        $titleEs = $request->string('title_es');
        $category = $request->string('category', 'personality');
        $iconName = $request->string('icon_name', 'sparkles');
        $supportsPartner = (string)$request->input('supports_partner', '0') === '1' ? 1 : 0;
        $requiresAgeGate = (string)$request->input('requires_age_gate', '0') === '1' ? 1 : 0;
        $clinicalWarning = (string)$request->input('clinical_warning', '0') === '1' ? 1 : 0;
        $algorithm = $request->string('scoring_algorithm', 'dimension_percentage');

        if ($slug === '' || $titleEn === '' || $titleEs === '') {
            Security::flash('error', $lang === 'es' ? 'Slug y títulos en EN/ES son obligatorios.' : 'Slug, English title, and Spanish title are required.');
            Response::redirect(App::getInstance()->url('/admin/tests/new', $lang));
        }

        $exists = Database::fetchValue('SELECT id FROM tests WHERE slug = ? LIMIT 1', [$slug]);
        if ($exists) {
            Security::flash('error', $lang === 'es' ? 'Ya existe un test con ese slug.' : 'A test with that slug already exists.');
            Response::redirect(App::getInstance()->url('/admin/tests/new', $lang));
        }

        $now = gmdate('Y-m-d H:i:s');
        $testId = 0;
        Database::transaction(function () use (&$testId, $slug, $category, $iconName, $supportsPartner, $requiresAgeGate, $clinicalWarning, $titleEn, $titleEs, $algorithm, $admin, $request, $now): void {
            Database::query(
                "INSERT INTO tests (slug, category, icon_name, requires_age_gate, clinical_warning, is_active, availability_status, is_featured, supports_partner, result_template, theme_preset, ab_mode, sort_order, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, 0, 'draft', 0, ?, 'dimensions_donut', 'indigo', 'fixed', 50, ?, ?)",
                [$slug, $category, $iconName, $requiresAgeGate, $clinicalWarning, $supportsPartner, $now, $now]
            );
            $testId = Database::lastInsertId();

            Database::query(
                "INSERT INTO test_versions (test_id, version_number, status, scoring_algorithm, scoring_config_json, created_by, created_at)
                 VALUES (?, 1, 'draft', ?, '{}', ?, ?)",
                [$testId, $algorithm, (int)$admin['id'], $now]
            );
            $vid = Database::lastInsertId();

            Database::query(
                "INSERT INTO test_translations (test_version_id, lang, title, subtitle, h1, seo_title, seo_description, objective_text, instructions_text, cta_label) VALUES (?, 'en', ?, ?, ?, ?, ?, ?, ?, 'Start Assessment')",
                [$vid, $titleEn, $request->string('subtitle_en'), $titleEn, $titleEn, $request->string('subtitle_en'), $request->string('objective_en'), $request->string('instructions_en')]
            );
            Database::query(
                "INSERT INTO test_translations (test_version_id, lang, title, subtitle, h1, seo_title, seo_description, objective_text, instructions_text, cta_label) VALUES (?, 'es', ?, ?, ?, ?, ?, ?, ?, 'Comenzar Evaluación')",
                [$vid, $titleEs, $request->string('subtitle_es'), $titleEs, $titleEs, $request->string('subtitle_es'), $request->string('objective_es'), $request->string('instructions_es')]
            );
            Database::query(
                "INSERT INTO test_modalities (test_version_id, modality_code, access_policy, availability_status, estimated_minutes_min, estimated_minutes_max, result_template, slug, name, shuffle_questions, is_default, is_active, sort_order)
                 VALUES (?, 'short', 'free', 'draft', 2, 4, 'summary_card', 'short', 'Free Assessment', 1, 1, 1, 1)",
                [$vid]
            );
            Database::query(
                "INSERT INTO test_modalities (test_version_id, modality_code, access_policy, availability_status, estimated_minutes_min, estimated_minutes_max, result_template, slug, name, shuffle_questions, is_default, is_active, sort_order)
                 VALUES (?, 'full', 'paid', 'draft', 8, 15, 'dimensions_donut', 'full', 'Complete Analysis', 1, 0, 1, 2)",
                [$vid]
            );
        });

        AuditService::log((int)$admin['id'], 'test_created', 'test', $testId, $request->ipHash(), ['slug' => $slug, 'category' => $category]);
        Security::flash('success', $lang === 'es' ? 'Borrador de test creado correctamente.' : 'Draft test created successfully.');
        Response::redirect(App::getInstance()->url('/admin/tests/' . $testId, $lang));
    }

    public function deleteTest(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.tests.manage');
        $this->assertCsrf($request);

        $testId = (int)$request->param('id', '0');
        $lang = $request->lang();
        $test = Database::fetchOne('SELECT id, slug FROM tests WHERE id = ? LIMIT 1', [$testId]);
        if ($test === null) {
            Response::abort(404);
        }

        $attempts = (int)Database::fetchValue('SELECT COUNT(*) FROM test_attempts WHERE test_id = ?', [$testId]);
        if ($attempts > 0) {
            Database::query("UPDATE tests SET is_active = 0, availability_status = 'inactive', updated_at = ? WHERE id = ?", [gmdate('Y-m-d H:i:s'), $testId]);
            $this->invalidateTestCaches($testId);
            AuditService::log((int)$admin['id'], 'test_deactivated', 'test', $testId, $request->ipHash(), ['reason' => 'has_attempts']);
            Security::flash('success', $lang === 'es' ? 'El test tiene intentos históricos: se desactivó para preservar los resultados.' : 'Test has historical attempts: deactivated to preserve results.');
            Response::redirect(App::getInstance()->url('/admin/tests', $lang));
        }

        Database::transaction(function () use ($testId): void {
            Database::query('UPDATE tests SET active_version_id = NULL WHERE id = ?', [$testId]);
            Database::query('DELETE FROM test_versions WHERE test_id = ?', [$testId]);
            Database::query('DELETE FROM tests WHERE id = ?', [$testId]);
        });

        $this->invalidateTestCaches($testId);
        AuditService::log((int)$admin['id'], 'test_deleted', 'test', $testId, $request->ipHash(), ['slug' => $test['slug']]);
        Security::flash('success', $lang === 'es' ? 'Test eliminado.' : 'Test deleted.');
        Response::redirect(App::getInstance()->url('/admin/tests', $lang));
    }

    public function editVersion(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.tests.manage');
        $versionId = (int)$request->param('id', '0');
        $version = Database::fetchOne(
            'SELECT tv.*, t.slug, t.is_active AS test_active, t.supports_partner
             FROM test_versions tv INNER JOIN tests t ON t.id = tv.test_id WHERE tv.id = ? LIMIT 1',
            [$versionId]
        );
        if ($version === null) {
            Response::abort(404);
        }

        $translations = [];
        foreach (Database::fetchAll('SELECT * FROM test_translations WHERE test_version_id = ?', [$versionId]) as $tr) {
            $translations[$tr['lang']] = $tr;
        }
        $dimensions = Database::fetchAll('SELECT * FROM test_dimensions WHERE test_version_id = ? ORDER BY sort_order ASC', [$versionId]);
        $variants = Database::fetchAll('SELECT * FROM test_modalities WHERE test_version_id = ? ORDER BY sort_order ASC, id ASC', [$versionId]);
        $questionsByVariant = [];
        foreach ($variants as $v) {
            $questionsByVariant[(int)$v['id']] = Database::fetchAll(
                'SELECT q.*, (SELECT COUNT(*) FROM test_options o WHERE o.question_id = q.id) AS option_count
                 FROM test_questions q WHERE q.variant_id = ? ORDER BY q.sort_order ASC LIMIT 120',
                [(int)$v['id']]
            );
        }
        $validationErrors = VersionManager::validateForPublish($versionId);
        $algorithms = (new ScoringEngine())->availableAlgorithms();

        Response::view('admin/version-builder', [
            'request'            => $request,
            'pageTitle'          => 'Version Builder: ' . $version['slug'] . ' v' . $version['version_number'],
            'admin'              => $admin,
            'version'            => $version,
            'translations'       => $translations,
            'dimensions'         => $dimensions,
            'variants'           => $variants,
            'questionsByVariant' => $questionsByVariant,
            'validationErrors'   => $validationErrors,
            'algorithms'         => $algorithms,
        ], 'layouts/admin');
    }

    public function addDimension(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.methodology.manage');
        $this->assertCsrf($request);
        $versionId = (int)$request->param('id', '0');

        $version = Database::fetchOne("SELECT id FROM test_versions WHERE id = ? AND status = 'draft'", [$versionId]);
        if ($version === null) {
            Security::flash('error', 'Only draft versions can be modified. Clone a new draft first.');
            Response::redirect(App::getInstance()->url('/admin/versions/' . $versionId));
        }

        $code = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', $request->string('code')));
        Database::query(
            'INSERT INTO test_dimensions (test_version_id, code, color_hex, name_en, name_es, short_label_en, short_label_es, teaser_en, teaser_es, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 10)',
            [
                $versionId,
                $code,
                $request->string('color_hex', '#FD4439'),
                $request->string('name_en'),
                $request->string('name_es'),
                $request->string('short_label_en', $code),
                $request->string('short_label_es', $code),
                $request->string('teaser_en'),
                $request->string('teaser_es'),
            ]
        );
        Security::flash('success', "Dimension '{$code}' added.");
        Response::redirect(App::getInstance()->url('/admin/versions/' . $versionId));
    }

    public function addQuestion(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.questions.manage');
        $this->assertCsrf($request);
        $versionId = (int)$request->param('id', '0');

        $version = Database::fetchOne("SELECT id FROM test_versions WHERE id = ? AND status = 'draft'", [$versionId]);
        if ($version === null) {
            Security::flash('error', 'Only draft versions can be modified.');
            Response::redirect(App::getInstance()->url('/admin/versions/' . $versionId));
        }

        $variantId = (int)$request->input('variant_id', 0);
        $qType = $request->string('question_type', 'single_choice');
        $maxExt = (int)Database::fetchValue('SELECT COALESCE(MAX(external_id), 0) FROM test_questions WHERE variant_id = ?', [$variantId]);

        Database::transaction(function () use ($variantId, $maxExt, $qType, $request): void {
            Database::query(
                'INSERT INTO test_questions (variant_id, external_id, question_type, is_required, text_en, text_es, sort_order)
                 VALUES (?, ?, ?, 1, ?, ?, ?)',
                [$variantId, $maxExt + 1, $qType, $request->string('text_en'), $request->string('text_es'), $maxExt + 1]
            );
            $qId = Database::lastInsertId();

            $optAEn = $request->string('opt_a_en');
            $optAEs = $request->string('opt_a_es');
            $dimA   = strtoupper($request->string('dim_a'));
            $optBEn = $request->string('opt_b_en');
            $optBEs = $request->string('opt_b_es');
            $dimB   = strtoupper($request->string('dim_b'));

            if ($optAEn !== '') {
                Database::query(
                    "INSERT INTO test_options (question_id, option_label, text_en, text_es, dimension_code, weight, sort_order) VALUES (?, 'A', ?, ?, ?, 1.00, 1)",
                    [$qId, $optAEn, $optAEs ?: $optAEn, $dimA ?: null]
                );
            }
            if ($optBEn !== '') {
                Database::query(
                    "INSERT INTO test_options (question_id, option_label, text_en, text_es, dimension_code, weight, sort_order) VALUES (?, 'B', ?, ?, ?, 1.00, 2)",
                    [$qId, $optBEn, $optBEs ?: $optBEn, $dimB ?: null]
                );
            }
        });

        QuestionEngine::invalidateVariantCache($variantId);
        Security::flash('success', 'Question added to draft.');
        Response::redirect(App::getInstance()->url('/admin/versions/' . $versionId));
    }

    public function setDefaultVariant(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.modalities.manage');
        $this->assertCsrf($request);
        $versionId = (int)$request->param('id', '0');
        $variantId = (int)$request->input('variant_id', 0);

        $valid = Database::fetchValue(
            'SELECT id FROM test_modalities WHERE id = ? AND test_version_id = ? LIMIT 1',
            [$variantId, $versionId]
        );
        if (!$valid) {
            Security::flash('error', 'Modality not found.');
            Response::redirect(App::getInstance()->url('/admin/versions/' . $versionId));
        }

        Database::transaction(function () use ($versionId, $variantId): void {
            Database::query('UPDATE test_modalities SET is_default = 0 WHERE test_version_id = ?', [$versionId]);
            Database::query('UPDATE test_modalities SET is_default = 1 WHERE id = ?', [$variantId]);
        });

        Cache::deleteFile('test_variants_' . $versionId);
        AuditService::log((int)$admin['id'], 'default_variant_updated', 'test_variant', $variantId, $request->ipHash(), ['version_id' => $versionId]);
        Security::flash('success', 'Default variant updated.');
        Response::redirect(App::getInstance()->url('/admin/versions/' . $versionId));
    }

    public function cloneDraft(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.tests.manage');
        $this->assertCsrf($request);
        $sourceId = (int)$request->param('id', '0');
        $newId = VersionManager::cloneToDraft($sourceId, (int)$admin['id']);
        AuditService::log((int)$admin['id'], 'version_cloned', 'test_version', $newId, $request->ipHash(), ['from' => $sourceId]);
        Security::flash('success', 'New draft version created. Historical results remain untouched.');
        Response::redirect(App::getInstance()->url('/admin/versions/' . $newId));
    }

    public function publishVersion(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.tests.manage');
        $this->assertCsrf($request);
        $versionId = (int)$request->param('id', '0');

        $res = VersionManager::publish($versionId);
        if (!$res['ok']) {
            Security::flash('error', 'Cannot publish: ' . implode(' | ', $res['errors']));
        } else {
            AuditService::log((int)$admin['id'], 'version_published', 'test_version', $versionId, $request->ipHash());
            Cache::deleteFile('sitemap_xml');
            Security::flash('success', 'Version published successfully.');
        }
        Response::redirect(App::getInstance()->url('/admin/versions/' . $versionId));
    }

    public function products(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.products.manage');

        $q       = trim((string)$request->query('q', ''));
        $type    = trim((string)$request->query('type', ''));
        $status  = trim((string)$request->query('status', 'all'));
        $page    = max(1, (int)$request->query('page', 1));
        $perPage = self::resolvePerPage($request, 'products', 15);
        $offset  = ($page - 1) * $perPage;

        $where = ['1=1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(slug LIKE ? OR name_en LIKE ? OR name_es LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        if ($type !== '') {
            $where[] = 'product_type = ?';
            $params[] = $type;
        }
        if ($status === 'active') {
            $where[] = 'is_active = 1';
        } elseif ($status === 'inactive') {
            $where[] = 'is_active = 0';
        }
        $whereSql = implode(' AND ', $where);

        $total = (int)Database::fetchValue("SELECT COUNT(*) FROM products WHERE {$whereSql}", $params);
        $products = Database::fetchAll(
            "SELECT * FROM products WHERE {$whereSql} ORDER BY sort_order ASC, id DESC LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        Response::view('admin/products', [
            'request'    => $request,
            'pageTitle'  => $request->lang() === 'es' ? 'Productos y Bundles' : 'Products & Bundles',
            'admin'      => $admin,
            'products'   => $products,
            'q'          => $q,
            'type'       => $type,
            'status'     => $status,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => max(1, (int)ceil($total / $perPage)),
            'total'      => $total,
        ], 'layouts/admin');
    }

    public function bulkProducts(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.products.manage');
        $this->assertCsrf($request);

        $lang = $request->lang();
        $action = $request->string('bulk_action');
        $ids = is_array($request->input('ids')) ? array_values(array_unique(array_filter(array_map('intval', $request->input('ids'))))) : [];

        if (empty($ids) || !in_array($action, ['activate', 'deactivate'], true)) {
            Security::flash('error', $lang === 'es' ? 'Selecciona al menos un producto.' : 'Select at least one product.');
            Response::redirect(App::getInstance()->url('/admin/products', $lang));
        }

        $active = $action === 'activate' ? 1 : 0;
        $avail  = $active === 1 ? 'active' : 'inactive';
        $ph     = implode(',', array_fill(0, count($ids), '?'));
        Database::query(
            "UPDATE products SET is_active = ?, availability_status = ?, updated_at = ? WHERE id IN ({$ph})",
            array_merge([$active, $avail, gmdate('Y-m-d H:i:s')], $ids)
        );
        AuditService::log((int)$admin['id'], 'products_bulk_' . $action, 'product', null, $request->ipHash(), ['ids' => $ids]);
        Security::flash('success', $lang === 'es' ? 'Productos actualizados (' . count($ids) . ').' : 'Products updated (' . count($ids) . ').');
        Response::redirect(App::getInstance()->url('/admin/products', $lang));
    }

    public function productForm(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.products.manage');

        $id = (int)$request->param('id', '0');
        $product = null;
        $selectedTestIds = [];
        if ($id > 0) {
            $product = Database::fetchOne('SELECT * FROM products WHERE id = ? LIMIT 1', [$id]);
            if ($product === null) {
                Response::abort(404);
            }
            $rows = Database::fetchAll('SELECT target_id FROM product_items WHERE product_id = ? AND target_id IS NOT NULL', [$id]);
            $selectedTestIds = array_map(static fn(array $r): int => (int)$r['target_id'], $rows);
        }

        $tests = Database::fetchAll('SELECT id, slug FROM tests ORDER BY slug ASC');

        Response::view('admin/product-form', [
            'request'         => $request,
            'pageTitle'       => $product ? ($request->lang() === 'es' ? 'Editar Producto' : 'Edit Product') : ($request->lang() === 'es' ? 'Nuevo Producto' : 'New Product'),
            'admin'           => $admin,
            'product'         => $product,
            'selectedTestIds' => $selectedTestIds,
            'tests'           => $tests,
        ], 'layouts/admin');
    }

    public function saveProduct(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.products.manage');
        $this->assertCsrf($request);

        $lang = $request->lang();
        $productId = (int)$request->input('product_id', 0);
        $slug = strtolower(trim(preg_replace('/[^a-z0-9\-]/', '-', $request->string('slug')), '-'));
        $type = $request->string('product_type', 'single_test');
        $priceUsd = (float)$request->input('price_usd', 0);
        $priceLocal = $request->input('price_local') !== '' ? (float)$request->input('price_local') : null;
        $localCurr = strtoupper($request->string('local_currency', 'ARS'));
        $duration = $request->input('duration_days') !== '' ? (int)$request->input('duration_days') : null;
        $isActive = (string)$request->input('is_active', '1') === '1' ? 1 : 0;
        $targetTestIds = is_array($request->input('test_ids')) ? array_map('intval', $request->input('test_ids')) : [];

        if ($slug === '' || $request->string('name_en') === '') {
            Security::flash('error', $lang === 'es' ? 'Slug y nombre son obligatorios.' : 'Slug and name are required.');
            Response::redirect(App::getInstance()->url($productId > 0 ? '/admin/products/' . $productId . '/edit' : '/admin/products/new', $lang));
        }

        $now = gmdate('Y-m-d H:i:s');
        Database::transaction(function () use (&$productId, $slug, $type, $priceUsd, $priceLocal, $localCurr, $duration, $isActive, $targetTestIds, $request, $now): void {
            if ($productId > 0) {
                Database::query(
                    'UPDATE products SET slug = ?, product_type = ?, name_en = ?, name_es = ?, description_en = ?, description_es = ?, price_usd = ?, local_currency = ?, price_local = ?, duration_days = ?, is_active = ?, updated_at = ? WHERE id = ?',
                    [
                        $slug, $type,
                        $request->string('name_en'),
                        $request->string('name_es') ?: $request->string('name_en'),
                        $request->string('description_en'),
                        $request->string('description_es'),
                        $priceUsd, $localCurr, $priceLocal, $duration, $isActive, $now, $productId,
                    ]
                );
                Database::query('DELETE FROM product_items WHERE product_id = ?', [$productId]);
                $pid = $productId;
            } else {
                Database::query(
                    'INSERT INTO products (slug, product_type, name_en, name_es, description_en, description_es, price_usd, local_currency, price_local, duration_days, is_active, sort_order, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 10, ?, ?)',
                    [
                        $slug, $type,
                        $request->string('name_en'),
                        $request->string('name_es') ?: $request->string('name_en'),
                        $request->string('description_en'),
                        $request->string('description_es'),
                        $priceUsd, $localCurr, $priceLocal, $duration, $isActive, $now, $now,
                    ]
                );
                $pid = Database::lastInsertId();
                $productId = $pid;
            }

            if ($type === 'all_access') {
                Database::query("INSERT INTO product_items (product_id, item_type, target_id) VALUES (?, 'all_tests', NULL)", [$pid]);
            } else {
                $itemType = match ($type) {
                    'couple_report' => 'couple_report',
                    'program'       => 'program',
                    'guide'         => 'guide',
                    default         => 'test_full_report',
                };
                foreach ($targetTestIds as $tid) {
                    Database::query(
                        'INSERT INTO product_items (product_id, item_type, target_id, duration_days_override) VALUES (?, ?, ?, ?)',
                        [$pid, $itemType, $tid, $itemType === 'program' ? $duration : null]
                    );
                }
            }
        });

        \App\Commerce\CatalogService::invalidateCache();
        AuditService::log((int)$admin['id'], $productId > 0 ? 'product_saved' : 'product_created', 'product', $productId, $request->ipHash(), ['slug' => $slug]);
        Security::flash('success', $lang === 'es' ? 'Producto guardado correctamente.' : 'Product saved successfully.');
        Response::redirect(App::getInstance()->url('/admin/products', $lang));
    }

    public function deleteProduct(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.products.manage');
        $this->assertCsrf($request);

        $id = (int)$request->param('id', '0');
        $lang = $request->lang();
        $used = (int)Database::fetchValue('SELECT COUNT(*) FROM order_items WHERE product_id = ?', [$id]);
        if ($used > 0) {
            Database::query("UPDATE products SET is_active = 0, availability_status = 'inactive', updated_at = ? WHERE id = ?", [gmdate('Y-m-d H:i:s'), $id]);
            AuditService::log((int)$admin['id'], 'product_deactivated', 'product', $id, $request->ipHash());
            Security::flash('success', $lang === 'es' ? 'Producto desactivado (tiene compras históricas asociadas).' : 'Product deactivated (has historical orders).');
        } else {
            Database::query('DELETE FROM products WHERE id = ?', [$id]);
            AuditService::log((int)$admin['id'], 'product_deleted', 'product', $id, $request->ipHash());
            Security::flash('success', $lang === 'es' ? 'Producto eliminado.' : 'Product deleted.');
        }
        \App\Commerce\CatalogService::invalidateCache();
        Response::redirect(App::getInstance()->url('/admin/products', $lang));
    }

    public function orders(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.orders.manage');

        $q       = trim((string)$request->query('q', ''));
        $status  = trim((string)$request->query('status', 'all'));
        $page    = max(1, (int)$request->query('page', 1));
        $perPage = self::resolvePerPage($request, 'orders', 20);
        $offset  = ($page - 1) * $perPage;

        $where = ['1=1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(o.order_number LIKE ? OR u.email LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like);
        }
        if (in_array($status, ['pending', 'paid', 'failed', 'cancelled', 'refunded'], true)) {
            $where[] = 'o.status = ?';
            $params[] = $status;
        }
        $whereSql = implode(' AND ', $where);

        $total = (int)Database::fetchValue(
            "SELECT COUNT(*) FROM orders o INNER JOIN users u ON u.id = o.user_id WHERE {$whereSql}",
            $params
        );
        $orders = Database::fetchAll(
            "SELECT o.*, u.email, p.external_payment_id, p.status AS payment_status
             FROM orders o
             INNER JOIN users u ON u.id = o.user_id
             LEFT JOIN payments p ON p.order_id = o.id
             WHERE {$whereSql}
             ORDER BY o.created_at DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        Response::view('admin/orders', [
            'request'    => $request,
            'pageTitle'  => $request->lang() === 'es' ? 'Órdenes y Pagos' : 'Orders & Payments',
            'admin'      => $admin,
            'orders'     => $orders,
            'q'          => $q,
            'status'     => $status,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => max(1, (int)ceil($total / $perPage)),
            'total'      => $total,
        ], 'layouts/admin');
    }

    public function refundOrder(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        $this->assertCsrf($request);
        $orderId = (int)$request->param('id', '0');
        OrderService::markRefunded($orderId, null, 'Admin refund', (int)$admin['id'], $request->ipHash());
        Security::flash('success', 'Order marked refunded and linked entitlements revoked.');
        Response::redirect(App::getInstance()->url('/admin/orders'));
    }

    public function entitlements(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.entitlements.manage');

        $q       = trim((string)$request->query('q', ''));
        $status  = trim((string)$request->query('status', 'all'));
        $type    = trim((string)$request->query('type', ''));
        $page    = max(1, (int)$request->query('page', 1));
        $perPage = self::resolvePerPage($request, 'entitlements', 20);
        $offset  = ($page - 1) * $perPage;

        $where = ['1=1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(u.email LIKE ? OR t.slug LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like);
        }
        if (in_array($status, ['active', 'revoked', 'expired'], true)) {
            $where[] = 'e.status = ?';
            $params[] = $status;
        }
        if ($type !== '') {
            $where[] = 'e.entitlement_type = ?';
            $params[] = $type;
        }
        $whereSql = implode(' AND ', $where);

        $total = (int)Database::fetchValue(
            "SELECT COUNT(*) FROM user_entitlements e INNER JOIN users u ON u.id = e.user_id LEFT JOIN tests t ON t.id = e.target_id WHERE {$whereSql}",
            $params
        );

        $rows = Database::fetchAll(
            "SELECT e.*, u.email, t.slug AS test_slug
             FROM user_entitlements e
             INNER JOIN users u ON u.id = e.user_id
             LEFT JOIN tests t ON t.id = e.target_id
             WHERE {$whereSql}
             ORDER BY e.created_at DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        Response::view('admin/entitlements', [
            'request'      => $request,
            'pageTitle'    => $request->lang() === 'es' ? 'Permisos de Acceso' : 'Entitlements',
            'admin'        => $admin,
            'entitlements' => $rows,
            'q'            => $q,
            'status'       => $status,
            'type'         => $type,
            'page'         => $page,
            'perPage'      => $perPage,
            'totalPages'   => max(1, (int)ceil($total / $perPage)),
            'total'        => $total,
        ], 'layouts/admin');
    }

    public function bulkEntitlements(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.entitlements.manage');
        $this->assertCsrf($request);

        $lang = $request->lang();
        $action = $request->string('bulk_action');
        $ids = is_array($request->input('ids')) ? array_values(array_unique(array_filter(array_map('intval', $request->input('ids'))))) : [];

        if (empty($ids) || $action !== 'revoke') {
            Security::flash('error', $lang === 'es' ? 'Selecciona al menos un permiso.' : 'Select at least one entitlement.');
            Response::redirect(App::getInstance()->url('/admin/entitlements', $lang));
        }

        foreach ($ids as $eid) {
            EntitlementService::revoke($eid, 'Bulk revoked by admin');
        }
        AuditService::log((int)$admin['id'], 'entitlements_bulk_revoked', 'user_entitlement', null, $request->ipHash(), ['ids' => $ids]);
        Security::flash('success', $lang === 'es' ? 'Permisos revocados (' . count($ids) . ').' : 'Entitlements revoked (' . count($ids) . ').');
        Response::redirect(App::getInstance()->url('/admin/entitlements', $lang));
    }

    public function entitlementForm(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.entitlements.manage');

        $id = (int)$request->param('id', '0');
        $ent = null;
        if ($id > 0) {
            $ent = Database::fetchOne(
                'SELECT e.*, u.email FROM user_entitlements e INNER JOIN users u ON u.id = e.user_id WHERE e.id = ? LIMIT 1',
                [$id]
            );
            if ($ent === null) {
                Response::abort(404);
            }
        }
        $tests = Database::fetchAll('SELECT id, slug FROM tests ORDER BY slug ASC');

        Response::view('admin/entitlement-form', [
            'request'      => $request,
            'pageTitle'    => $ent ? ($request->lang() === 'es' ? 'Editar Permiso' : 'Edit Entitlement') : ($request->lang() === 'es' ? 'Otorgar Permiso' : 'Grant Entitlement'),
            'admin'        => $admin,
            'entitlement'  => $ent,
            'prefillEmail' => trim((string)$request->query('email', '')),
            'tests'        => $tests,
        ], 'layouts/admin');
    }

    public function updateEntitlement(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.entitlements.manage');
        $this->assertCsrf($request);

        $id = (int)$request->param('id', '0');
        $lang = $request->lang();
        $old = Database::fetchOne('SELECT * FROM user_entitlements WHERE id = ? LIMIT 1', [$id]);
        if ($old === null) {
            Response::abort(404);
        }

        $status = in_array($request->string('status', 'active'), ['active', 'revoked', 'expired'], true) ? $request->string('status', 'active') : 'active';
        $expires = $request->string('expires_at') !== '' ? str_replace('T', ' ', $request->string('expires_at')) : null;
        $reason = $request->string('revoked_reason');

        Database::query(
            'UPDATE user_entitlements SET status = ?, expires_at = ?, revoked_reason = ? WHERE id = ?',
            [$status, $expires, $reason !== '' ? $reason : null, $id]
        );
        AuditService::log((int)$admin['id'], 'entitlement_updated', 'user_entitlement', $id, $request->ipHash(), [], ['status' => $old['status'], 'expires_at' => $old['expires_at']], ['status' => $status, 'expires_at' => $expires]);
        Security::flash('success', $lang === 'es' ? 'Permiso actualizado.' : 'Entitlement updated.');
        Response::redirect(App::getInstance()->url('/admin/entitlements', $lang));
    }

    public function grantEntitlement(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        $this->assertCsrf($request);

        $email = strtolower($request->string('email'));
        $type = $request->string('entitlement_type', 'test_full_report');
        $targetId = $request->input('target_id') !== '' ? (int)$request->input('target_id') : null;
        $duration = $request->input('duration_days') !== '' ? (int)$request->input('duration_days') : null;

        $uid = Database::fetchValue('SELECT id FROM users WHERE email = ? LIMIT 1', [$email]);
        if (!$uid) {
            Security::flash('error', 'User email not found.');
            Response::redirect(App::getInstance()->url('/admin/entitlements'));
        }

        $eid = EntitlementService::grant((int)$uid, $type, $targetId, null, 'admin_grant', $duration, (int)$admin['id']);
        AuditService::log((int)$admin['id'], 'entitlement_granted', 'user_entitlement', $eid, $request->ipHash(), ['email' => $email, 'type' => $type]);
        Security::flash('success', 'Entitlement granted.');
        Response::redirect(App::getInstance()->url('/admin/entitlements'));
    }

    public function revokeEntitlement(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        $this->assertCsrf($request);
        $eid = (int)$request->param('id', '0');
        EntitlementService::revoke($eid, 'Revoked by admin');
        AuditService::log((int)$admin['id'], 'entitlement_revoked', 'user_entitlement', $eid, $request->ipHash());
        Security::flash('success', 'Entitlement revoked.');
        Response::redirect(App::getInstance()->url('/admin/entitlements'));
    }

    public function analytics(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.analytics.view');
        $days = max(1, min(365, (int)$request->query('days', 30)));
        $testId = (int)$request->query('test_id', 0);
        $currency = strtoupper(trim((string)$request->query('currency', 'ALL')));

        $tests = Database::fetchAll('SELECT id, slug FROM tests ORDER BY id ASC');
        $commercial = AnalyticsService::commercialSummary($testId > 0 ? $testId : null, $days, $currency);
        $dropoff = $testId > 0 ? AnalyticsService::questionDropoff($testId, $days) : [];

        Response::view('admin/analytics', [
            'request'    => $request,
            'pageTitle'  => 'Commercial Analytics & Funnel',
            'admin'      => $admin,
            'days'       => $days,
            'testId'     => $testId,
            'currency'   => $currency,
            'tests'      => $tests,
            'commercial' => $commercial,
            'summary'    => $commercial['funnel'],
            'dropoff'    => $dropoff,
        ], 'layouts/admin');
    }

    public function exportAnalyticsCsv(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.analytics.view');
        Security::releaseSessionLock();
        $days = max(1, min(365, (int)$request->query('days', 30)));
        $since = gmdate('Y-m-d H:i:s', time() - ($days * 86400));
        $rows = Database::fetchAll(
            'SELECT event_name, test_id, variant_id, product_id, gateway, lang, created_at
             FROM analytics_events WHERE created_at >= ? ORDER BY id DESC LIMIT 10000',
            [$since]
        );

        $safeCsv = static function (mixed $val): string {
            $s = (string)($val ?? '');
            if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'" . $s;
            }
            return $s;
        };

        Response::sendSecurityHeaders();
        Response::sendNoCacheHeaders(true);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="analytics-' . gmdate('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['event_name', 'test_id', 'variant_id', 'product_id', 'gateway', 'lang', 'created_at']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $safeCsv($r['event_name']),
                $safeCsv($r['test_id']),
                $safeCsv($r['variant_id']),
                $safeCsv($r['product_id']),
                $safeCsv($r['gateway']),
                $safeCsv($r['lang']),
                $safeCsv($r['created_at']),
            ]);
        }
        fclose($out);
        exit;
    }

    public function settings(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.settings.manage');
        $section = (string)$request->query('section', 'stripe');
        if (!in_array($section, ['stripe', 'mercadopago', 'bank_transfer', 'smtp', 'system', 'audit'], true)) {
            $section = 'stripe';
        }
        $auditLogs = Database::fetchAll('SELECT * FROM audit_logs ORDER BY id DESC LIMIT 50');

        Response::view('admin/settings', [
            'request'   => $request,
            'pageTitle' => $request->lang() === 'es' ? 'Configuración' : 'Settings',
            'admin'     => $admin,
            'section'   => $section,
            'auditLogs' => $auditLogs,
        ], 'layouts/admin');
    }

    public function saveSettings(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.settings.manage');
        $this->assertCsrf($request);

        $plainKeys = [
            'stripe_mode', 'mp_mode', 'smtp_enabled', 'smtp_host', 'smtp_port',
            'smtp_encryption', 'smtp_username', 'smtp_from_email', 'smtp_from_name',
            'bank_transfer_enabled', 'bank_transfer_holder', 'bank_transfer_bank_name',
            'bank_transfer_account', 'bank_transfer_alias', 'bank_transfer_tax_id',
            'bank_transfer_usd_details', 'bank_transfer_instructions_es', 'bank_transfer_instructions_en',
        ];
        foreach ($plainKeys as $k) {
            if ($request->input($k) !== null) {
                Settings::set($k, $request->string($k), false);
            }
        }

        // Encrypted secrets (only overwrite if non-empty)
        $secretKeys = [
            'stripe_secret_test', 'stripe_webhook_test', 'stripe_secret_live', 'stripe_webhook_live',
            'mp_access_token_sandbox', 'mp_webhook_secret_sandbox', 'mp_access_token_live', 'mp_webhook_secret_live',
            'smtp_password',
        ];
        foreach ($secretKeys as $sk) {
            $val = $request->string($sk);
            if ($val !== '') {
                Settings::set($sk, $val, true);
            }
        }

        $section = $request->string('section', 'stripe');
        if (!in_array($section, ['stripe', 'mercadopago', 'bank_transfer', 'smtp', 'system', 'audit'], true)) {
            $section = 'stripe';
        }
        AuditService::log((int)$admin['id'], 'settings_updated', 'settings', null, $request->ipHash(), ['section' => $section]);
        Security::flash('success', $request->lang() === 'es' ? 'Configuración guardada de forma segura.' : 'Settings saved securely.');
        Response::redirect(App::getInstance()->url('/admin/settings?section=' . urlencode($section), $request->lang()));
    }

    public function testGateways(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.settings.manage');
        $this->assertCsrf($request);
        $which = $request->string('gateway');

        if ($which === 'stripe') {
            $res = (new StripeCheckoutGateway())->testConnection();
            Security::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Stripe connection OK!' : 'Stripe error: ' . ($res['error'] ?? 'Failed'));
        } elseif ($which === 'mercadopago') {
            $res = (new MercadoPagoProGateway())->testConnection();
            Security::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'MercadoPago connection OK!' : 'MercadoPago error: ' . ($res['error'] ?? 'Failed'));
        } elseif ($which === 'smtp') {
            $to = $request->string('test_email');
            $ok = $to !== '' && EmailService::sendRaw($to, 'SMTP Test', '<p>SMTP configuration works.</p>');
            Security::flash($ok ? 'success' : 'error', $ok ? "Test email sent to {$to}." : 'SMTP test failed. Check storage/logs/app.log.');
        } elseif ($which === 'db') {
            $pdo = Database::connection();
            Schema::migrate($pdo);
            Schema::seedLoveLanguage($pdo, App::getInstance()->rootPath());
            Schema::seedLoveLanguageContent($pdo);
            \App\Core\CatalogSeeder::seedAll($pdo);
            \App\Core\CatalogContentSeeder::seedAll($pdo);
            \App\Core\EnneagramSeeder::seed($pdo);
            Security::flash('success', $request->lang() === 'es' ? 'Esquema verificado y catálogo de tests sincronizado.' : 'Database schema verified and test catalog synced.');
        }

        $section = $request->string('section', $which === 'db' ? 'system' : ($which ?: 'stripe'));
        if (!in_array($section, ['stripe', 'mercadopago', 'smtp', 'system', 'audit'], true)) {
            $section = 'stripe';
        }
        Response::redirect(App::getInstance()->url('/admin/settings?section=' . urlencode($section), $request->lang()));
    }

    /**
     * Resolves and persists admin table page size per section (session + 1-year HttpOnly cookie)
     * so reloads and POST redirects keep the admin's chosen item count.
     */
    public static function resolvePerPage(Request $request, string $scope = 'default', int $default = 15): int
    {
        $allowed = [10, 15, 20, 25, 50, 100];
        Security::startSession();

        $map = is_array($_SESSION['_admin_per_page'] ?? null) ? $_SESSION['_admin_per_page'] : [];
        if (empty($map) && !empty($_COOKIE['SDT_ADMIN_PP']) && is_string($_COOKIE['SDT_ADMIN_PP'])) {
            $decoded = json_decode($_COOKIE['SDT_ADMIN_PP'], true);
            if (is_array($decoded)) {
                foreach ($decoded as $k => $v) {
                    if (is_string($k) && in_array((int)$v, $allowed, true)) {
                        $map[$k] = (int)$v;
                    }
                }
                $_SESSION['_admin_per_page'] = $map;
            }
        }

        $rawQuery = $request->query('per_page');
        if ($rawQuery !== null && $rawQuery !== '') {
            $val = (int)$rawQuery;
            if (in_array($val, $allowed, true)) {
                $map[$scope] = $val;
                $_SESSION['_admin_per_page'] = $map;

                if (!headers_sent()) {
                    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
                    $cookiePath = App::getInstance()->basePath();
                    if ($cookiePath === '') {
                        $cookiePath = '/';
                    }
                    setcookie('SDT_ADMIN_PP', json_encode($map), [
                        'expires'  => time() + 31536000,
                        'path'     => $cookiePath,
                        'domain'   => '',
                        'secure'   => $isHttps,
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                }
                return $val;
            }
        }

        if (isset($map[$scope]) && in_array((int)$map[$scope], $allowed, true)) {
            return (int)$map[$scope];
        }

        return $default;
    }

    private function assertCsrf(Request $request): void
    {
        if (!Security::verifyCsrf((string)$request->input('_csrf', ''))) {
            Response::abort(403);
        }
    }

    /**
     * Unified 8-Tab Test Management Sheet: /admin/tests/{id}?tab=...
     */
    public function testSheet(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.tests.manage');

        $testId = (int)$request->param('id', '0');
        $test = Database::fetchOne('SELECT * FROM tests WHERE id = ? LIMIT 1', [$testId]);
        if ($test === null) {
            Response::abort(404);
        }

        $tab = (string)$request->query('tab', 'general');
        $allowedTabs = ['general', 'modalities', 'questions', 'scoring', 'results', 'pricing', 'seo', 'stats'];
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'general';
        }

        $versions = Database::fetchAll('SELECT * FROM test_versions WHERE test_id = ? ORDER BY version_number DESC', [$testId]);
        $selectedVersionId = (int)$request->query('version_id', 0);
        if ($selectedVersionId <= 0) {
            $selectedVersionId = !empty($versions[0]['id']) ? (int)$versions[0]['id'] : (int)($test['active_version_id'] ?? 0);
        }
        $version = Database::fetchOne('SELECT * FROM test_versions WHERE id = ? AND test_id = ? LIMIT 1', [$selectedVersionId, $testId]) ?: ($versions[0] ?? null);
        $vid = $version ? (int)$version['id'] : 0;

        $translations = [];
        foreach (Database::fetchAll('SELECT * FROM test_translations WHERE test_version_id = ?', [$vid]) as $tr) {
            $translations[$tr['lang']] = $tr;
        }
        $modalities = Database::fetchAll(
            'SELECT m.*, (SELECT COUNT(*) FROM test_questions q WHERE q.variant_id = m.id AND q.is_enabled = 1) AS active_q_count
             FROM test_modalities m WHERE m.test_version_id = ? ORDER BY m.sort_order ASC, m.id ASC',
            [$vid]
        );
        $dimensions = Database::fetchAll('SELECT * FROM test_dimensions WHERE test_version_id = ? ORDER BY sort_order ASC', [$vid]);

        $questionsByModality = [];
        $optionsByQuestion = [];
        if ($tab === 'questions') {
            $allQIds = [];
            foreach ($modalities as $m) {
                $qs = Database::fetchAll(
                    'SELECT q.*, (SELECT COUNT(*) FROM test_options o WHERE o.question_id = q.id) AS option_count
                     FROM test_questions q WHERE q.variant_id = ? ORDER BY q.sort_order ASC, q.id ASC LIMIT 120',
                    [(int)$m['id']]
                );
                $questionsByModality[(int)$m['id']] = $qs;
                foreach ($qs as $qRow) {
                    $allQIds[] = (int)$qRow['id'];
                }
            }
            if (!empty($allQIds) && $version && ($version['status'] ?? '') === 'draft') {
                $ph = implode(',', array_fill(0, count($allQIds), '?'));
                $optRows = Database::fetchAll(
                    "SELECT * FROM test_options WHERE question_id IN ({$ph}) ORDER BY sort_order ASC, id ASC",
                    $allQIds
                );
                foreach ($optRows as $or) {
                    $optionsByQuestion[(int)$or['question_id']][] = $or;
                }
            }
        }

        $products = Database::fetchAll(
            "SELECT DISTINCT p.* FROM products p
             INNER JOIN product_items pi ON pi.product_id = p.id
             WHERE pi.target_id = ? ORDER BY p.sort_order ASC, p.id ASC",
            [$testId]
        );
        $priceHistory = [];
        if ($tab === 'pricing' && !empty($products)) {
            $pIds = array_map(static fn(array $p): int => (int)$p['id'], $products);
            $ph = implode(',', array_fill(0, count($pIds), '?'));
            $priceHistory = Database::fetchAll(
                "SELECT ph.*, p.slug AS product_slug, u.email AS actor_email
                 FROM price_history ph
                 INNER JOIN products p ON p.id = ph.product_id
                 LEFT JOIN users u ON u.id = ph.actor_user_id
                 WHERE ph.product_id IN ({$ph})
                 ORDER BY ph.created_at DESC LIMIT 30",
                $pIds
            );
        }

        $days = max(1, min(365, (int)$request->query('days', 30)));
        $currency = strtoupper(trim((string)$request->query('currency', 'ALL')));
        $commercial = $tab === 'stats' ? AnalyticsService::commercialSummary($testId, $days, $currency) : null;
        $dropoff = $tab === 'stats' ? AnalyticsService::questionDropoff($testId, $days) : [];
        $validationErrors = $vid > 0 ? VersionManager::validateForPublish($vid) : [];
        $interpRules = ($tab === 'results' && $vid > 0)
            ? \App\Engine\InterpretationEngine::loadVersionRules($vid)
            : ['bands' => [], 'combinations' => [], 'profiles' => [], 'actions' => []];

        Response::view('admin/test-sheet', [
            'request'             => $request,
            'pageTitle'           => 'Test: ' . $test['slug'],
            'admin'               => $admin,
            'tab'                 => $tab,
            'test'                => $test,
            'versions'            => $versions,
            'version'             => $version,
            'translations'        => $translations,
            'modalities'          => $modalities,
            'dimensions'          => $dimensions,
            'questionsByModality' => $questionsByModality,
            'optionsByQuestion'   => $optionsByQuestion,
            'interpRules'         => $interpRules,
            'products'            => $products,
            'priceHistory'        => $priceHistory,
            'commercial'          => $commercial,
            'dropoff'             => $dropoff,
            'days'                => $days,
            'currency'            => $currency,
            'validationErrors'    => $validationErrors,
            'algorithms'          => (new ScoringEngine())->availableAlgorithms(),
        ], 'layouts/admin');
    }

    public function saveTestGeneral(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.tests.manage');
        $this->assertCsrf($request);

        $testId = (int)$request->param('id', '0');
        $old = Database::fetchOne('SELECT availability_status, available_from, available_until, is_active, is_featured, supports_partner, sort_order FROM tests WHERE id = ?', [$testId]);
        if ($old === null) {
            Response::abort(404);
        }

        $status = $request->string('availability_status', 'active');
        if (!in_array($status, ['draft', 'active', 'inactive', 'scheduled'], true)) {
            $status = 'active';
        }
        $from = $request->string('available_from') !== '' ? str_replace('T', ' ', $request->string('available_from')) : null;
        $until = $request->string('available_until') !== '' ? str_replace('T', ' ', $request->string('available_until')) : null;
        $isActive = ($status === 'active' || $status === 'scheduled') ? 1 : 0;
        $isFeatured = (string)$request->input('is_featured', '0') === '1' ? 1 : 0;
        $supportsPartner = (string)$request->input('supports_partner', '0') === '1' ? 1 : 0;
        $sortOrder = (int)$request->input('sort_order', 0);

        Database::query(
            'UPDATE tests SET availability_status = ?, available_from = ?, available_until = ?, is_active = ?, is_featured = ?, supports_partner = ?, sort_order = ?, updated_at = ? WHERE id = ?',
            [$status, $from, $until, $isActive, $isFeatured, $supportsPartner, $sortOrder, gmdate('Y-m-d H:i:s'), $testId]
        );

        $new = ['availability_status' => $status, 'available_from' => $from, 'available_until' => $until, 'is_active' => $isActive, 'is_featured' => $isFeatured, 'supports_partner' => $supportsPartner, 'sort_order' => $sortOrder];
        AuditService::log((int)$admin['id'], 'test_general_updated', 'test', $testId, $request->ipHash(), [], $old, $new);
        $this->invalidateTestCaches($testId);

        Security::flash('success', 'General test settings updated.');
        Response::redirect(App::getInstance()->url('/admin/tests/' . $testId . '?tab=general'));
    }

    public function saveModality(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.modalities.manage');
        $this->assertCsrf($request);

        $testId = (int)$request->param('id', '0');
        $modId = (int)$request->input('modality_id', 0);
        $old = Database::fetchOne('SELECT * FROM test_modalities WHERE id = ?', [$modId]);
        if ($old === null) {
            Response::abort(404);
        }

        $access = $request->string('access_policy', 'free') === 'paid' ? 'paid' : 'free';
        $avail = $request->string('availability_status', 'active');
        if (!in_array($avail, ['draft', 'active', 'inactive', 'scheduled'], true)) {
            $avail = 'active';
        }
        $from = $request->string('available_from') !== '' ? str_replace('T', ' ', $request->string('available_from')) : null;
        $until = $request->string('available_until') !== '' ? str_replace('T', ' ', $request->string('available_until')) : null;
        $minM = max(1, (int)$request->input('estimated_minutes_min', 3));
        $maxM = max($minM, (int)$request->input('estimated_minutes_max', 5));
        $qLimit = $request->input('question_limit') !== '' ? max(1, (int)$request->input('question_limit')) : null;
        $sortOrder = (int)$request->input('sort_order', 0);
        $isActive = ($avail === 'active' || $avail === 'scheduled') ? 1 : 0;

        $copyEn = [
            'name'               => $request->string('copy_name_en', (string)$old['name']),
            'description'        => $request->string('copy_desc_en'),
            'badge'              => $request->string('copy_badge_en'),
            'cta_label'          => $request->string('copy_cta_en'),
            'conversion_message' => $request->string('copy_conv_en'),
            'features'           => array_values(array_filter(array_map('trim', explode("\n", (string)$request->input('copy_features_en', ''))))),
        ];
        $copyEs = [
            'name'               => $request->string('copy_name_es', (string)$old['name']),
            'description'        => $request->string('copy_desc_es'),
            'badge'              => $request->string('copy_badge_es'),
            'cta_label'          => $request->string('copy_cta_es'),
            'conversion_message' => $request->string('copy_conv_es'),
            'features'           => array_values(array_filter(array_map('trim', explode("\n", (string)$request->input('copy_features_es', ''))))),
        ];

        Database::query(
            'UPDATE test_modalities
             SET access_policy = ?, availability_status = ?, available_from = ?, available_until = ?,
                 estimated_minutes_min = ?, estimated_minutes_max = ?, question_limit = ?,
                 commercial_copy_json_en = ?, commercial_copy_json_es = ?,
                 is_active = ?, sort_order = ?
             WHERE id = ?',
            [
                $access, $avail, $from, $until, $minM, $maxM, $qLimit,
                json_encode($copyEn, JSON_UNESCAPED_UNICODE),
                json_encode($copyEs, JSON_UNESCAPED_UNICODE),
                $isActive, $sortOrder, $modId,
            ]
        );

        Cache::deleteFile('test_variants_' . (int)$old['test_version_id']);
        AuditService::log(
            (int)$admin['id'],
            'modality_updated',
            'test_modality',
            $modId,
            $request->ipHash(),
            ['test_id' => $testId],
            ['access_policy' => $old['access_policy'], 'availability_status' => $old['availability_status'], 'min' => $old['estimated_minutes_min'], 'max' => $old['estimated_minutes_max']],
            ['access_policy' => $access, 'availability_status' => $avail, 'min' => $minM, 'max' => $maxM]
        );

        Security::flash('success', 'Modality commercial & availability settings saved.');
        Response::redirect(App::getInstance()->url('/admin/tests/' . $testId . '?tab=modalities&version_id=' . (int)$old['test_version_id']));
    }

    public function createModality(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.modalities.manage');
        $this->assertCsrf($request);

        $testId = (int)$request->param('id', '0');
        $versionId = (int)$request->input('version_id', 0);
        $code = strtolower(trim(preg_replace('/[^a-z0-9_]/', '_', $request->string('modality_code')), '_'));
        $access = $request->string('access_policy', 'free') === 'paid' ? 'paid' : 'free';
        $name = $request->string('name', strtoupper($code));

        if ($code === '' || $versionId <= 0) {
            Security::flash('error', 'Modality code is required.');
            Response::redirect(App::getInstance()->url('/admin/tests/' . $testId . '?tab=modalities'));
        }

        Database::query(
            "INSERT INTO test_modalities (test_version_id, modality_code, access_policy, availability_status, estimated_minutes_min, estimated_minutes_max, result_template, slug, name, shuffle_questions, is_default, is_active, sort_order)
             VALUES (?, ?, ?, 'active', ?, ?, ?, ?, ?, 1, 0, 1, 10)",
            [
                $versionId, $code, $access,
                max(1, (int)$request->input('estimated_minutes_min', 5)),
                max(1, (int)$request->input('estimated_minutes_max', 10)),
                $access === 'paid' ? 'dimensions_donut' : 'summary_card',
                $code, $name,
            ]
        );
        $newId = Database::lastInsertId();
        Cache::deleteFile('test_variants_' . $versionId);
        AuditService::log((int)$admin['id'], 'modality_created', 'test_modality', $newId, $request->ipHash(), ['code' => $code, 'access' => $access]);

        Security::flash('success', "Modality '{$code}' created.");
        Response::redirect(App::getInstance()->url('/admin/tests/' . $testId . '?tab=modalities&version_id=' . $versionId));
    }

    public function saveTestPricing(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.pricing.manage');
        $this->assertCsrf($request);

        $testId = (int)$request->param('id', '0');
        $productId = (int)$request->input('product_id', 0);
        $old = Database::fetchOne('SELECT * FROM products WHERE id = ? LIMIT 1', [$productId]);
        if ($old === null) {
            Response::abort(404);
        }

        $priceUsd = max(0.0, (float)$request->input('price_usd', 0));
        $localCurr = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $request->string('local_currency', 'ARS')), 0, 3)) ?: 'ARS';
        $priceLocal = $request->input('price_local') !== '' ? max(0.0, (float)$request->input('price_local')) : null;
        $promoActive = (string)$request->input('promo_active', '0') === '1' ? 1 : 0;
        $promoUsd = $request->input('promo_price_usd') !== '' ? max(0.0, (float)$request->input('promo_price_usd')) : null;
        $promoLocal = $request->input('promo_price_local') !== '' ? max(0.0, (float)$request->input('promo_price_local')) : null;
        $promoStart = $request->string('promo_starts_at') !== '' ? str_replace('T', ' ', $request->string('promo_starts_at')) : null;
        $promoEnd = $request->string('promo_ends_at') !== '' ? str_replace('T', ' ', $request->string('promo_ends_at')) : null;

        $now = gmdate('Y-m-d H:i:s');
        Database::transaction(function () use ($productId, $old, $priceUsd, $localCurr, $priceLocal, $promoActive, $promoUsd, $promoLocal, $promoStart, $promoEnd, $admin, $now): void {
            Database::query(
                'UPDATE products
                 SET price_usd = ?, local_currency = ?, price_local = ?,
                     promo_active = ?, promo_price_usd = ?, promo_price_local = ?,
                     promo_starts_at = ?, promo_ends_at = ?, updated_at = ?
                 WHERE id = ?',
                [$priceUsd, $localCurr, $priceLocal, $promoActive, $promoUsd, $promoLocal, $promoStart, $promoEnd, $now, $productId]
            );

            $changeType = 'base_price';
            if ($promoActive === 1 && (int)$old['promo_active'] === 0) {
                $changeType = 'promotion_created';
            } elseif ($promoActive === 0 && (int)$old['promo_active'] === 1) {
                $changeType = 'promotion_disabled';
            } elseif ($promoActive === 1) {
                $changeType = 'promotion_updated';
            }

            Database::query(
                'INSERT INTO price_history (product_id, actor_user_id, change_type, old_price_usd, new_price_usd, old_price_local, new_price_local, promo_snapshot_json, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $productId, (int)$admin['id'], $changeType,
                    $old['price_usd'], $priceUsd, $old['price_local'], $priceLocal,
                    json_encode(['active' => $promoActive, 'promo_usd' => $promoUsd, 'promo_local' => $promoLocal, 'starts' => $promoStart, 'ends' => $promoEnd]),
                    $now,
                ]
            );
        });

        \App\Commerce\CatalogService::invalidateCache();
        AuditService::log(
            (int)$admin['id'],
            'product_pricing_updated',
            'product',
            $productId,
            $request->ipHash(),
            ['test_id' => $testId],
            ['price_usd' => $old['price_usd'], 'price_local' => $old['price_local'], 'promo_active' => $old['promo_active']],
            ['price_usd' => $priceUsd, 'price_local' => $priceLocal, 'promo_active' => $promoActive, 'promo_usd' => $promoUsd, 'promo_local' => $promoLocal]
        );

        Security::flash('success', 'Pricing & promotion updated and logged in price history.');
        Response::redirect(App::getInstance()->url('/admin/tests/' . $testId . '?tab=pricing'));
    }

    public function saveTestSeo(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.tests.manage');
        $this->assertCsrf($request);

        $testId = (int)$request->param('id', '0');
        $versionId = (int)$request->input('version_id', 0);

        foreach (['en', 'es'] as $l) {
            Database::query(
                'UPDATE test_translations
                 SET title = ?, subtitle = ?, h1 = ?, seo_title = ?, seo_description = ?, disclaimer_text = ?
                 WHERE test_version_id = ? AND lang = ?',
                [
                    $request->string('title_' . $l),
                    $request->string('subtitle_' . $l),
                    $request->string('h1_' . $l),
                    $request->string('seo_title_' . $l),
                    $request->string('seo_desc_' . $l),
                    $request->string('disclaimer_' . $l),
                    $versionId,
                    $l,
                ]
            );
        }

        $this->invalidateTestCaches($testId);
        AuditService::log((int)$admin['id'], 'test_seo_updated', 'test_version', $versionId, $request->ipHash());
        Security::flash('success', 'SEO & presentation copy updated.');
        Response::redirect(App::getInstance()->url('/admin/tests/' . $testId . '?tab=seo&version_id=' . $versionId));
    }

    public function toggleQuestion(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.questions.manage');
        $this->assertCsrf($request);

        $testId = (int)$request->param('id', '0');
        $qId = (int)$request->input('question_id', 0);
        $versionId = (int)$request->input('version_id', 0);

        $ver = Database::fetchOne("SELECT id FROM test_versions WHERE id = ? AND status = 'draft'", [$versionId]);
        if ($ver === null) {
            Security::flash('error', 'Questions can only be toggled on a draft version. Clone to draft first.');
            Response::redirect(App::getInstance()->url('/admin/tests/' . $testId . '?tab=questions&version_id=' . $versionId));
        }

        $q = Database::fetchOne('SELECT id, variant_id, is_enabled FROM test_questions WHERE id = ?', [$qId]);
        if ($q !== null) {
            $next = (int)$q['is_enabled'] === 1 ? 0 : 1;
            Database::query('UPDATE test_questions SET is_enabled = ? WHERE id = ?', [$next, $qId]);
            QuestionEngine::invalidateVariantCache((int)$q['variant_id']);
            AuditService::log((int)$admin['id'], 'question_toggled', 'test_question', $qId, $request->ipHash(), [], ['is_enabled' => $q['is_enabled']], ['is_enabled' => $next]);
        }

        Response::redirect(App::getInstance()->url('/admin/tests/' . $testId . '?tab=questions&version_id=' . $versionId));
    }

    public function saveQuestion(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.questions.manage');
        $this->assertCsrf($request);

        $lang = $request->lang();
        $testId = (int)$request->param('id', '0');
        $versionId = (int)$request->input('version_id', 0);
        $qId = (int)$request->input('question_id', 0);
        $backUrl = App::getInstance()->url('/admin/tests/' . $testId . '?tab=questions&version_id=' . $versionId, $lang);

        $ver = Database::fetchOne("SELECT id FROM test_versions WHERE id = ? AND test_id = ? AND status = 'draft'", [$versionId, $testId]);
        if ($ver === null) {
            Security::flash('error', $lang === 'es' ? 'Solo se pueden editar preguntas en una versión borrador.' : 'Questions can only be edited on a draft version.');
            Response::redirect($backUrl);
        }

        $q = Database::fetchOne(
            'SELECT q.id, q.variant_id, q.config_json
             FROM test_questions q
             INNER JOIN test_modalities m ON m.id = q.variant_id
             WHERE q.id = ? AND m.test_version_id = ? LIMIT 1',
            [$qId, $versionId]
        );
        if ($q === null) {
            Response::abort(404);
        }

        $cfg = !empty($q['config_json']) ? (json_decode((string)$q['config_json'], true) ?: []) : [];
        if ((string)$request->input('is_reverse', '0') === '1') {
            $cfg['reverse'] = true;
        } else {
            unset($cfg['reverse']);
        }
        $cfgJson = !empty($cfg) ? json_encode($cfg, JSON_UNESCAPED_UNICODE) : null;

        $optIds    = is_array($request->input('opt_id')) ? $request->input('opt_id') : [];
        $optTextEs = is_array($request->input('opt_text_es')) ? $request->input('opt_text_es') : [];
        $optTextEn = is_array($request->input('opt_text_en')) ? $request->input('opt_text_en') : [];
        $optDims   = is_array($request->input('opt_dim')) ? $request->input('opt_dim') : [];
        $optWeights = is_array($request->input('opt_weight')) ? $request->input('opt_weight') : [];

        Database::transaction(function () use ($qId, $request, $cfgJson, $optIds, $optTextEs, $optTextEn, $optDims, $optWeights): void {
            Database::query(
                'UPDATE test_questions SET text_en = ?, text_es = ?, config_json = ? WHERE id = ?',
                [$request->string('text_en'), $request->string('text_es'), $cfgJson, $qId]
            );

            foreach ($optIds as $idx => $rawOid) {
                $oid = (int)$rawOid;
                if ($oid <= 0) {
                    continue;
                }
                $tEs = trim((string)($optTextEs[$idx] ?? ''));
                $tEn = trim((string)($optTextEn[$idx] ?? ''));
                $dim = strtoupper(trim((string)($optDims[$idx] ?? '')));
                $w   = is_numeric($optWeights[$idx] ?? null) ? (float)$optWeights[$idx] : 1.00;
                Database::query(
                    'UPDATE test_options SET text_en = ?, text_es = ?, dimension_code = ?, weight = ? WHERE id = ? AND question_id = ?',
                    [$tEn, $tEs, $dim !== '' ? $dim : null, $w, $oid, $qId]
                );
            }
        });

        QuestionEngine::invalidateVariantCache((int)$q['variant_id']);
        AuditService::log((int)$admin['id'], 'question_updated', 'test_question', $qId, $request->ipHash(), ['version_id' => $versionId]);
        Security::flash('success', $lang === 'es' ? 'Pregunta y opciones actualizadas en el borrador.' : 'Question and options updated in draft.');
        Response::redirect($backUrl);
    }

    public function saveDimension(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.methodology.manage');
        $this->assertCsrf($request);

        $lang = $request->lang();
        $testId = (int)$request->param('id', '0');
        $versionId = (int)$request->input('version_id', 0);
        $dimId = (int)$request->input('dimension_id', 0);
        $backUrl = App::getInstance()->url('/admin/tests/' . $testId . '?tab=results&version_id=' . $versionId, $lang);

        $ver = Database::fetchOne("SELECT id FROM test_versions WHERE id = ? AND test_id = ? AND status = 'draft'", [$versionId, $testId]);
        if ($ver === null) {
            Security::flash('error', $lang === 'es' ? 'Solo se pueden editar dimensiones en una versión borrador.' : 'Dimensions can only be edited on a draft version.');
            Response::redirect($backUrl);
        }

        $dim = Database::fetchOne('SELECT id FROM test_dimensions WHERE id = ? AND test_version_id = ? LIMIT 1', [$dimId, $versionId]);
        if ($dim === null) {
            Response::abort(404);
        }

        $lines = static fn(string $raw): array => array_values(array_filter(array_map('trim', explode("\n", $raw)), static fn(string $s): bool => $s !== ''));
        $color = trim($request->string('color_hex', '#6258E8'));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = '#6258E8';
        }

        $fullEs = [
            'overview'        => $request->string('full_overview_es'),
            'strengths'       => $lines((string)$request->input('full_strengths_es', '')),
            'growth_areas'    => $lines((string)$request->input('full_growth_es', '')),
            'recommendations' => $lines((string)$request->input('full_recs_es', '')),
        ];
        $fullEn = [
            'overview'        => $request->string('full_overview_en'),
            'strengths'       => $lines((string)$request->input('full_strengths_en', '')),
            'growth_areas'    => $lines((string)$request->input('full_growth_en', '')),
            'recommendations' => $lines((string)$request->input('full_recs_en', '')),
        ];

        Database::query(
            'UPDATE test_dimensions
             SET color_hex = ?, name_en = ?, name_es = ?, teaser_en = ?, teaser_es = ?, full_report_json_en = ?, full_report_json_es = ?
             WHERE id = ?',
            [
                $color,
                $request->string('name_en'),
                $request->string('name_es'),
                $request->string('teaser_en'),
                $request->string('teaser_es'),
                json_encode($fullEn, JSON_UNESCAPED_UNICODE),
                json_encode($fullEs, JSON_UNESCAPED_UNICODE),
                $dimId,
            ]
        );

        AuditService::log((int)$admin['id'], 'dimension_updated', 'test_dimension', $dimId, $request->ipHash(), ['version_id' => $versionId]);
        Security::flash('success', $lang === 'es' ? 'Dimensión e informe completo actualizados en el borrador.' : 'Dimension and full report updated in draft.');
        Response::redirect($backUrl);
    }

    public function saveVersionScoring(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.methodology.manage');
        $this->assertCsrf($request);

        $lang = $request->lang();
        $testId = (int)$request->param('id', '0');
        $versionId = (int)$request->input('version_id', 0);
        $backUrl = App::getInstance()->url('/admin/tests/' . $testId . '?tab=scoring&version_id=' . $versionId, $lang);

        $ver = Database::fetchOne("SELECT id FROM test_versions WHERE id = ? AND test_id = ? AND status = 'draft'", [$versionId, $testId]);
        if ($ver === null) {
            Security::flash('error', $lang === 'es' ? 'Solo se puede modificar la metodología en una versión borrador.' : 'Scoring methodology can only be changed on a draft version.');
            Response::redirect($backUrl);
        }

        $algo = $request->string('scoring_algorithm', 'dimension_percentage');
        $available = (new ScoringEngine())->availableAlgorithms();
        if (!in_array($algo, $available, true)) {
            Security::flash('error', $lang === 'es' ? 'Algoritmo de puntuación inválido.' : 'Invalid scoring algorithm.');
            Response::redirect($backUrl);
        }

        $rawCfg = trim((string)$request->input('scoring_config_json', '{}'));
        if ($rawCfg === '') {
            $rawCfg = '{}';
        }
        $decoded = json_decode($rawCfg, true);
        if (!is_array($decoded)) {
            Security::flash('error', $lang === 'es' ? 'El JSON de configuración no es válido.' : 'Scoring config JSON is invalid.');
            Response::redirect($backUrl);
        }

        Database::query(
            'UPDATE test_versions SET scoring_algorithm = ?, scoring_config_json = ? WHERE id = ?',
            [$algo, json_encode($decoded, JSON_UNESCAPED_UNICODE), $versionId]
        );

        AuditService::log((int)$admin['id'], 'version_scoring_updated', 'test_version', $versionId, $request->ipHash(), ['algorithm' => $algo]);
        Security::flash('success', $lang === 'es' ? 'Metodología de puntuación guardada en el borrador.' : 'Scoring methodology saved to draft.');
        Response::redirect($backUrl);
    }

    public function saveDimensionBand(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.methodology.manage');
        $this->assertCsrf($request);

        $lang = $request->lang();
        $testId = (int)$request->param('id', '0');
        $versionId = (int)$request->input('version_id', 0);
        $backUrl = App::getInstance()->url('/admin/tests/' . $testId . '?tab=results&version_id=' . $versionId, $lang);

        if (!Database::fetchOne("SELECT id FROM test_versions WHERE id = ? AND test_id = ? AND status = 'draft'", [$versionId, $testId])) {
            Security::flash('error', $lang === 'es' ? 'Solo se pueden agregar rangos en una versión borrador.' : 'Bands can only be added on a draft version.');
            Response::redirect($backUrl);
        }

        $dimCode = strtoupper(trim($request->string('dimension_code')));
        $minPct  = max(0, min(100, (int)$request->input('min_pct', 0)));
        $maxPct  = max(0, min(100, (int)$request->input('max_pct', 100)));
        $level   = in_array($request->string('level_code'), ['low', 'moderate', 'high'], true) ? $request->string('level_code') : 'moderate';
        $titleEs = $request->string('title_es');
        $titleEn = $request->string('title_en');

        if ($minPct > $maxPct || $titleEs === '' || $titleEn === '') {
            Security::flash('error', $lang === 'es' ? 'Rango inválido o faltan títulos ES/EN.' : 'Invalid range or missing ES/EN titles.');
            Response::redirect($backUrl);
        }
        if (!Database::fetchValue('SELECT id FROM test_dimensions WHERE test_version_id = ? AND code = ? LIMIT 1', [$versionId, $dimCode])) {
            Security::flash('error', $lang === 'es' ? 'Dimensión inexistente en esta versión.' : 'Dimension does not exist in this version.');
            Response::redirect($backUrl);
        }

        // Prevent overlapping ranges on the same dimension
        $overlap = Database::fetchValue(
            'SELECT id FROM test_dimension_bands WHERE test_version_id = ? AND dimension_code = ? AND NOT (max_pct < ? OR min_pct > ?) LIMIT 1',
            [$versionId, $dimCode, $minPct, $maxPct]
        );
        if ($overlap) {
            Security::flash('error', $lang === 'es' ? 'El rango se superpone con otro rango existente para esta dimensión.' : 'Range overlaps with an existing band for this dimension.');
            Response::redirect($backUrl);
        }

        $lines = static fn(string $raw): string => json_encode(array_values(array_filter(array_map('trim', explode("\n", $raw)))), JSON_UNESCAPED_UNICODE);
        Database::query(
            'INSERT INTO test_dimension_bands (test_version_id, dimension_code, min_pct, max_pct, level_code, title_es, title_en, summary_es, summary_en, strengths_json_es, strengths_json_en, frictions_json_es, frictions_json_en, recommendations_json_es, recommendations_json_en, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 10)',
            [
                $versionId, $dimCode, $minPct, $maxPct, $level, $titleEs, $titleEn,
                $request->string('summary_es'), $request->string('summary_en'),
                $lines((string)$request->input('strengths_es', '')), $lines((string)$request->input('strengths_en', '')),
                $lines((string)$request->input('frictions_es', '')), $lines((string)$request->input('frictions_en', '')),
                $lines((string)$request->input('recs_es', '')), $lines((string)$request->input('recs_en', '')),
            ]
        );

        AuditService::log((int)$admin['id'], 'dimension_band_created', 'test_version', $versionId, $request->ipHash(), ['dim' => $dimCode, 'min' => $minPct, 'max' => $maxPct]);
        Security::flash('success', $lang === 'es' ? 'Rango interpretativo guardado.' : 'Dimension interpretation band saved.');
        Response::redirect($backUrl);
    }

    public function saveCombinationRule(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.methodology.manage');
        $this->assertCsrf($request);

        $lang = $request->lang();
        $testId = (int)$request->param('id', '0');
        $versionId = (int)$request->input('version_id', 0);
        $backUrl = App::getInstance()->url('/admin/tests/' . $testId . '?tab=results&version_id=' . $versionId, $lang);

        if (!Database::fetchOne("SELECT id FROM test_versions WHERE id = ? AND test_id = ? AND status = 'draft'", [$versionId, $testId])) {
            Security::flash('error', $lang === 'es' ? 'Solo se pueden agregar combinaciones en una versión borrador.' : 'Combinations can only be added on a draft version.');
            Response::redirect($backUrl);
        }

        $dimA = strtoupper(trim($request->string('dim_a_code')));
        $dimB = strtoupper(trim($request->string('dim_b_code')));
        $minA = max(0, min(100, (int)$request->input('min_a', 0)));
        $maxA = max(0, min(100, (int)$request->input('max_a', 100)));
        $minB = max(0, min(100, (int)$request->input('min_b', 0)));
        $maxB = max(0, min(100, (int)$request->input('max_b', 100)));
        $titleEs = $request->string('title_es');
        $titleEn = $request->string('title_en');

        if ($dimA === '' || $dimB === '' || $dimA === $dimB || $minA > $maxA || $minB > $maxB || $titleEs === '' || $titleEn === '') {
            Security::flash('error', $lang === 'es' ? 'Combinación inválida: selecciona dos dimensiones distintas, rangos válidos y títulos ES/EN.' : 'Invalid combination: pick two distinct dimensions, valid ranges, and ES/EN titles.');
            Response::redirect($backUrl);
        }

        $validCount = (int)Database::fetchValue(
            'SELECT COUNT(*) FROM test_dimensions WHERE test_version_id = ? AND code IN (?, ?)',
            [$versionId, $dimA, $dimB]
        );
        if ($validCount < 2) {
            Security::flash('error', $lang === 'es' ? 'Alguna de las dimensiones no existe en esta versión.' : 'One or both dimensions do not exist in this version.');
            Response::redirect($backUrl);
        }

        $lines = static fn(string $raw): string => json_encode(array_values(array_filter(array_map('trim', explode("\n", $raw)))), JSON_UNESCAPED_UNICODE);
        Database::query(
            'INSERT INTO test_combination_rules (test_version_id, dim_a_code, min_a, max_a, dim_b_code, min_b, max_b, priority, title_es, title_en, interpretation_es, interpretation_en, strengths_json_es, strengths_json_en, frictions_json_es, frictions_json_en, recommendations_json_es, recommendations_json_en)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $versionId, $dimA, $minA, $maxA, $dimB, $minB, $maxB, (int)$request->input('priority', 10),
                $titleEs, $titleEn, $request->string('interpretation_es'), $request->string('interpretation_en'),
                $lines((string)$request->input('strengths_es', '')), $lines((string)$request->input('strengths_en', '')),
                $lines((string)$request->input('frictions_es', '')), $lines((string)$request->input('frictions_en', '')),
                $lines((string)$request->input('recs_es', '')), $lines((string)$request->input('recs_en', '')),
            ]
        );

        AuditService::log((int)$admin['id'], 'combination_rule_created', 'test_version', $versionId, $request->ipHash(), ['a' => $dimA, 'b' => $dimB]);
        Security::flash('success', $lang === 'es' ? 'Regla de combinación guardada.' : 'Combination rule saved.');
        Response::redirect($backUrl);
    }

    public function saveActionItem(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.methodology.manage');
        $this->assertCsrf($request);

        $lang = $request->lang();
        $testId = (int)$request->param('id', '0');
        $versionId = (int)$request->input('version_id', 0);
        $backUrl = App::getInstance()->url('/admin/tests/' . $testId . '?tab=results&version_id=' . $versionId, $lang);

        if (!Database::fetchOne("SELECT id FROM test_versions WHERE id = ? AND test_id = ? AND status = 'draft'", [$versionId, $testId])) {
            Security::flash('error', $lang === 'es' ? 'Solo se pueden agregar acciones en una versión borrador.' : 'Action items can only be added on a draft version.');
            Response::redirect($backUrl);
        }

        $dimCode = strtoupper(trim($request->string('dimension_code')));
        if ($dimCode !== '' && !Database::fetchValue('SELECT id FROM test_dimensions WHERE test_version_id = ? AND code = ? LIMIT 1', [$versionId, $dimCode])) {
            Security::flash('error', $lang === 'es' ? 'Dimensión inexistente.' : 'Unknown dimension.');
            Response::redirect($backUrl);
        }
        $lvl = in_array($request->string('trigger_level'), ['any', 'low', 'moderate', 'high'], true) ? $request->string('trigger_level') : 'any';
        $goalEs = $request->string('goal_es');
        $goalEn = $request->string('goal_en');
        if ($goalEs === '' || $goalEn === '') {
            Security::flash('error', $lang === 'es' ? 'Objetivo ES y EN son obligatorios.' : 'ES and EN goals are required.');
            Response::redirect($backUrl);
        }

        Database::query(
            'INSERT INTO test_action_items (test_version_id, dimension_code, trigger_level, priority, est_minutes, goal_es, goal_en, activity_es, activity_en, observe_es, observe_en, reflection_es, reflection_en)
             VALUES (?, ?, ?, 10, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $versionId, $dimCode !== '' ? $dimCode : null, $lvl, max(1, (int)$request->input('est_minutes', 10)),
                $goalEs, $goalEn, $request->string('activity_es'), $request->string('activity_en'),
                $request->string('observe_es'), $request->string('observe_en'),
                $request->string('reflection_es'), $request->string('reflection_en'),
            ]
        );

        AuditService::log((int)$admin['id'], 'action_item_created', 'test_version', $versionId, $request->ipHash());
        Security::flash('success', $lang === 'es' ? 'Actividad del plan de 7 días guardada.' : '7-day plan action item saved.');
        Response::redirect($backUrl);
    }

    public function deleteInterpretationRule(Request $request): void
    {
        $admin = AuthService::requireAdmin($request);
        PermissionService::requireCapability($admin, 'admin.methodology.manage');
        $this->assertCsrf($request);

        $lang = $request->lang();
        $testId = (int)$request->param('id', '0');
        $versionId = (int)$request->input('version_id', 0);
        $ruleType = $request->string('rule_type');
        $ruleId = (int)$request->input('rule_id', 0);
        $backUrl = App::getInstance()->url('/admin/tests/' . $testId . '?tab=results&version_id=' . $versionId, $lang);

        if (!Database::fetchOne("SELECT id FROM test_versions WHERE id = ? AND test_id = ? AND status = 'draft'", [$versionId, $testId])) {
            Security::flash('error', $lang === 'es' ? 'Solo se pueden eliminar reglas en una versión borrador.' : 'Rules can only be deleted on a draft version.');
            Response::redirect($backUrl);
        }

        $table = match ($ruleType) {
            'band'        => 'test_dimension_bands',
            'combination' => 'test_combination_rules',
            'action'      => 'test_action_items',
            default       => null,
        };
        if ($table !== null && $ruleId > 0) {
            Database::query("DELETE FROM {$table} WHERE id = ? AND test_version_id = ?", [$ruleId, $versionId]);
            AuditService::log((int)$admin['id'], 'interpretation_rule_deleted', $table, $ruleId, $request->ipHash(), ['version_id' => $versionId]);
            Security::flash('success', $lang === 'es' ? 'Regla eliminada del borrador.' : 'Rule deleted from draft.');
        }

        Response::redirect($backUrl);
    }

    private function invalidateTestCaches(int $testId): void
    {
        $slug = (string)Database::fetchValue('SELECT slug FROM tests WHERE id = ?', [$testId]);
        Cache::deleteFile('published_tests_en');
        Cache::deleteFile('published_tests_es');
        if ($slug !== '') {
            $safe = preg_replace('/[^a-z0-9_\-]/', '_', strtolower($slug));
            Cache::deleteFile('test_slug_' . $safe . '_en');
            Cache::deleteFile('test_slug_' . $safe . '_es');
        }
    }
}

