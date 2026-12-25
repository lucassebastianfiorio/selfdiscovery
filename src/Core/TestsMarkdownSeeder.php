<?php
declare(strict_types=1);

namespace App\Core;

use App\Engine\QuestionEngine;
use PDO;

/**
 * Idempotent, version-safe seeder that integrates all 32 bilingual (neutral ES / EN)
 * assessments defined in tests.md into the Multi-Test engine.
 *
 * - Preserves love-language and enneagram untouched.
 * - Parses exact SHORT and FULL (SHORT + additional LONG) Likert 1-5 items, custom scales,
 *   reverse-scored items (-, inv), dimensions, and scoring strategies.
 * - Never destroys historical attempts or results: if a version already has attempts,
 *   archives the old version and publishes a clean new version.
 * - Ensures a single_test product (USD + ARS) exists for every test.
 */
final class TestsMarkdownSeeder
{
    private const PALETTE = [
        '#6258E8', '#8B5CF6', '#06B6D4', '#16A36A',
        '#D99022', '#DC4C64', '#2689D8', '#EC4899',
        '#14B8A6', '#F59E0B', '#6366F1', '#10B981',
    ];

    private const DEFAULT_SCALE = [
        ['label' => '1', 'weight' => 1.00, 'es' => 'Totalmente en desacuerdo', 'en' => 'Strongly disagree'],
        ['label' => '2', 'weight' => 2.00, 'es' => 'En desacuerdo',            'en' => 'Disagree'],
        ['label' => '3', 'weight' => 3.00, 'es' => 'Neutral',                  'en' => 'Neutral'],
        ['label' => '4', 'weight' => 4.00, 'es' => 'De acuerdo',               'en' => 'Agree'],
        ['label' => '5', 'weight' => 5.00, 'es' => 'Totalmente de acuerdo',    'en' => 'Strongly agree'],
    ];

    /**
     * Pure parser: reads tests.md and returns structured definitions for all 32 tests.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function parseMarkdown(string $filePath): array
    {
        if (!is_file($filePath)) {
            return [];
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES);
        if (!is_array($lines)) {
            return [];
        }

        $tests = [];
        $curSlug = null;
        $mode = 'header';

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);
            if ($line === '') {
                continue;
            }

            if (preg_match('/^(\d+)\.\s+([a-z0-9\-]+)\s+—\s+(.+)$/u', $line, $m)) {
                $curSlug = $m[2];
                $titleParts = explode(' / ', $m[3], 2);
                $tests[$curSlug] = [
                    'slug'        => $curSlug,
                    'name_es'     => trim($titleParts[0]),
                    'name_en'     => trim($titleParts[1] ?? $titleParts[0]),
                    'raw_algo'    => 'weighted_trait',
                    'scale'       => self::DEFAULT_SCALE,
                    'dimensions'  => [],
                    'short_items' => [],
                    'long_extra'  => [],
                    'criteria'    => [],
                ];
                $mode = 'header';
                continue;
            }

            if ($curSlug === null) {
                continue;
            }

            if (str_starts_with($line, 'Algoritmo:')) {
                $tests[$curSlug]['raw_algo'] = trim(substr($line, strlen('Algoritmo:')));
                continue;
            }

            if (str_starts_with($line, 'Escala')) {
                $parsedScale = self::parseScaleLine($line);
                if (count($parsedScale) === 5) {
                    $tests[$curSlug]['scale'] = $parsedScale;
                }
                continue;
            }

            if (preg_match('/^(Ejes|Dimensiones|Subescalas|Categorías|Perfiles|Estilos|Áreas|Tipos|Arquetipos|Factores|Indicadores)/u', $line)) {
                $colonPos = strpos($line, ':');
                if ($colonPos !== false) {
                    $rest = trim(substr($line, $colonPos + 1));
                    if ($rest !== '') {
                        $tests[$curSlug]['dimensions'] = self::parseDimensionList($rest);
                    }
                }
                $mode = 'dims';
                continue;
            }

            if (str_starts_with($line, 'Test corto')) {
                $mode = 'short';
                continue;
            }

            if (str_starts_with($line, 'Test largo')) {
                $mode = 'long';
                continue;
            }

            if (str_starts_with($line, 'Criterios de evaluación')) {
                $mode = 'criteria';
                continue;
            }

            if ($mode === 'dims' && preg_match('/^([A-Z0-9_]+):\s+(.+)$/', $line, $dm)) {
                $code = strtoupper($dm[1]);
                $tests[$curSlug]['dimensions'][$code] = [
                    'code'    => $code,
                    'name_es' => trim($dm[2]),
                    'name_en' => trim($dm[2]),
                ];
                continue;
            }

            if ($mode === 'short' || $mode === 'long') {
                $item = self::parseQuestionLine($line);
                if ($item !== null) {
                    if ($mode === 'short') {
                        $tests[$curSlug]['short_items'][] = $item;
                    } else {
                        $tests[$curSlug]['long_extra'][] = $item;
                    }
                }
                continue;
            }

            if ($mode === 'criteria') {
                $tests[$curSlug]['criteria'][] = $line;
            }
        }

        // Normalize algorithms, configs, and derived dimensions (16-personalities, attachment-style, etc.)
        foreach ($tests as $slug => &$t) {
            self::finalizeTestDefinition($slug, $t);
        }
        unset($t);

        return $tests;
    }

    public static function seedAll(PDO $pdo, string $rootDir): void
    {
        $mdPath = rtrim($rootDir, '/') . '/tests.md';
        $parsed = self::parseMarkdown($mdPath);
        if (empty($parsed)) {
            return;
        }

        $now = gmdate('Y-m-d H:i:s');

        foreach ($parsed as $slug => $def) {
            if (in_array($slug, ['love-language', 'enneagram'], true)) {
                continue;
            }
            if (empty($def['short_items']) || empty($def['dimensions'])) {
                continue;
            }
            self::seedSingleTest($pdo, $def, $now);
        }

        Cache::deleteFile('published_tests_en');
        Cache::deleteFile('published_tests_es');
        Cache::deleteFile('sitemap_xml');
    }

    private static function seedSingleTest(PDO $pdo, array $def, string $now): void
    {
        $slug = (string)$def['slug'];
        $stmt = $pdo->prepare('SELECT id, active_version_id FROM tests WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $test = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$test) {
            return;
        }

        $testId = (int)$test['id'];
        $activeVersionId = (int)($test['active_version_id'] ?? 0);

        // Determine target version safely (never overwrite a version that has historical attempts)
        $targetVersionId = 0;
        $candidateId = $activeVersionId;
        if ($candidateId <= 0) {
            $stLatest = $pdo->prepare('SELECT id FROM test_versions WHERE test_id = ? ORDER BY version_number DESC LIMIT 1');
            $stLatest->execute([$testId]);
            $candidateId = (int)$stLatest->fetchColumn();
        }
        if ($candidateId > 0) {
            $stAtt = $pdo->prepare('SELECT COUNT(*) FROM test_attempts WHERE test_version_id = ?');
            $stAtt->execute([$candidateId]);
            if ((int)$stAtt->fetchColumn() === 0) {
                $targetVersionId = $candidateId;
            }
        }

        $algo = (string)$def['algorithm'];
        $cfgJson = json_encode($def['scoring_config'], JSON_UNESCAPED_UNICODE);

        if ($targetVersionId === 0) {
            $stMax = $pdo->prepare('SELECT COALESCE(MAX(version_number), 0) FROM test_versions WHERE test_id = ?');
            $stMax->execute([$testId]);
            $nextVer = (int)$stMax->fetchColumn() + 1;

            if ($activeVersionId > 0) {
                $pdo->prepare("UPDATE test_versions SET status = 'archived' WHERE id = ?")->execute([$activeVersionId]);
            }

            $pdo->prepare(
                "INSERT INTO test_versions (test_id, version_number, status, scoring_algorithm, scoring_config_json, published_at, created_at)
                 VALUES (?, ?, 'published', ?, ?, ?, ?)"
            )->execute([$testId, $nextVer, $algo, $cfgJson, $now, $now]);
            $targetVersionId = (int)$pdo->lastInsertId();

            // Copy translations from previous version if available
            if ($candidateId > 0) {
                $stTr = $pdo->prepare('SELECT * FROM test_translations WHERE test_version_id = ?');
                $stTr->execute([$candidateId]);
                $insTr = $pdo->prepare(
                    'INSERT INTO test_translations (test_version_id, lang, title, subtitle, h1, seo_title, seo_description, intro_html, objective_text, instructions_text, benefits_json, faq_json, cta_label, hero_image, disclaimer_text)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                foreach ($stTr->fetchAll(PDO::FETCH_ASSOC) as $tr) {
                    $insTr->execute([
                        $targetVersionId, $tr['lang'], $tr['title'], $tr['subtitle'], $tr['h1'],
                        $tr['seo_title'], $tr['seo_description'], $tr['intro_html'],
                        $tr['objective_text'], $tr['instructions_text'], $tr['benefits_json'],
                        $tr['faq_json'], $tr['cta_label'], $tr['hero_image'], $tr['disclaimer_text'],
                    ]);
                }
            }
        } else {
            $pdo->prepare(
                "UPDATE test_versions
                 SET status = 'published', scoring_algorithm = ?, scoring_config_json = ?, published_at = COALESCE(published_at, ?)
                 WHERE id = ?"
            )->execute([$algo, $cfgJson, $now, $targetVersionId]);
        }

        // Replace dimensions for this version
        $pdo->prepare('DELETE FROM test_dimensions WHERE test_version_id = ?')->execute([$targetVersionId]);
        $dimStmt = $pdo->prepare(
            'INSERT INTO test_dimensions (test_version_id, code, color_hex, name_en, name_es, short_label_en, short_label_es, teaser_en, teaser_es, full_report_json_en, full_report_json_es, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $dIdx = 0;
        foreach ($def['dimensions'] as $dim) {
            $color = self::PALETTE[$dIdx % count(self::PALETTE)];
            $dIdx++;
            $dimStmt->execute([
                $targetVersionId,
                (string)$dim['code'],
                $color,
                (string)$dim['name_en'],
                (string)$dim['name_es'],
                (string)($dim['short_en'] ?? $dim['name_en']),
                (string)($dim['short_es'] ?? $dim['name_es']),
                (string)$dim['teaser_en'],
                (string)$dim['teaser_es'],
                json_encode($dim['full_en'], JSON_UNESCAPED_UNICODE),
                json_encode($dim['full_es'], JSON_UNESCAPED_UNICODE),
                $dIdx,
            ]);
        }

        // Ensure SHORT & FULL modalities exist and populate exact questions + 5 Likert options
        $shortItems = $def['short_items'];
        $fullItems  = array_merge($def['short_items'], $def['long_extra']);
        $scale      = $def['scale'];

        $shortMin = max(2, (int)ceil(count($shortItems) * 0.25));
        $shortMax = max($shortMin + 1, (int)ceil(count($shortItems) * 0.4));
        $fullMin  = max($shortMax + 1, (int)ceil(count($fullItems) * 0.25));
        $fullMax  = max($fullMin + 2, (int)ceil(count($fullItems) * 0.45));

        $shortModId = self::upsertModality($pdo, $targetVersionId, 'short', 'free', $shortMin, $shortMax, 'summary_card', 1, 1);
        $fullModId  = self::upsertModality($pdo, $targetVersionId, 'full', 'paid', $fullMin, $fullMax, 'dimensions_donut', 0, 2);

        self::replaceQuestions($pdo, $shortModId, $shortItems, $scale);
        self::replaceQuestions($pdo, $fullModId, $fullItems, $scale);

        // Activate & publish test
        $pdo->prepare(
            "UPDATE tests
             SET active_version_id = ?, is_active = 1, availability_status = 'active', updated_at = ?
             WHERE id = ?"
        )->execute([$targetVersionId, $now, $testId]);

        // Ensure single_test product exists (USD + ARS)
        self::ensureProduct($pdo, $testId, $slug, (string)$def['name_en'], (string)$def['name_es'], $now);

        QuestionEngine::invalidateVariantCache($shortModId);
        QuestionEngine::invalidateVariantCache($fullModId);
        Cache::deleteFile('test_variants_' . $targetVersionId);
        $safe = preg_replace('/[^a-z0-9_\-]/', '_', strtolower($slug));
        Cache::deleteFile('test_slug_' . $safe . '_en');
        Cache::deleteFile('test_slug_' . $safe . '_es');
    }

    private static function upsertModality(
        PDO $pdo,
        int $versionId,
        string $code,
        string $policy,
        int $minM,
        int $maxM,
        string $template,
        int $isDefault,
        int $sortOrder
    ): int {
        $st = $pdo->prepare('SELECT id FROM test_modalities WHERE test_version_id = ? AND modality_code = ? LIMIT 1');
        $st->execute([$versionId, $code]);
        $existingId = (int)$st->fetchColumn();

        if ($existingId > 0) {
            $pdo->prepare(
                "UPDATE test_modalities
                 SET access_policy = ?, availability_status = 'active', estimated_minutes_min = ?, estimated_minutes_max = ?,
                     result_template = ?, shuffle_questions = 1, is_default = ?, is_active = 1, sort_order = ?,
                     scoring_algorithm = NULL, scoring_config_json = NULL
                 WHERE id = ?"
            )->execute([$policy, $minM, $maxM, $template, $isDefault, $sortOrder, $existingId]);
            return $existingId;
        }

        $name = $code === 'short' ? 'Free Assessment' : 'Complete Analysis';
        $pdo->prepare(
            "INSERT INTO test_modalities (test_version_id, modality_code, access_policy, availability_status, estimated_minutes_min, estimated_minutes_max, result_template, slug, name, shuffle_questions, is_default, is_active, sort_order)
             VALUES (?, ?, ?, 'active', ?, ?, ?, ?, ?, 1, ?, 1, ?)"
        )->execute([$versionId, $code, $policy, $minM, $maxM, $template, $code, $name, $isDefault, $sortOrder]);
        return (int)$pdo->lastInsertId();
    }

    private static function replaceQuestions(PDO $pdo, int $modalityId, array $items, array $scale): void
    {
        $pdo->prepare('DELETE FROM test_questions WHERE variant_id = ?')->execute([$modalityId]);

        $qStmt = $pdo->prepare(
            "INSERT INTO test_questions (variant_id, external_id, question_type, is_required, is_enabled, text_en, text_es, config_json, sort_order)
             VALUES (?, ?, 'single_choice', 1, 1, ?, ?, ?, ?)"
        );
        $oStmt = $pdo->prepare(
            'INSERT INTO test_options (question_id, option_label, text_en, text_es, dimension_code, weight, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ($items as $idx => $item) {
            $cfgJson = !empty($item['reverse']) ? json_encode(['reverse' => true]) : null;
            $qStmt->execute([
                $modalityId,
                $idx + 1,
                (string)$item['en'],
                (string)$item['es'],
                $cfgJson,
                $idx + 1,
            ]);
            $qId = (int)$pdo->lastInsertId();

            foreach ($scale as $sIdx => $opt) {
                $oStmt->execute([
                    $qId,
                    (string)$opt['label'],
                    (string)$opt['en'],
                    (string)$opt['es'],
                    (string)$item['code'],
                    (float)$opt['weight'],
                    $sIdx + 1,
                ]);
            }
        }
    }

    private static function ensureProduct(PDO $pdo, int $testId, string $slug, string $nameEn, string $nameEs, string $now): void
    {
        $st = $pdo->prepare(
            "SELECT p.id FROM products p
             INNER JOIN product_items pi ON pi.product_id = p.id
             WHERE p.product_type = 'single_test' AND pi.target_id = ? LIMIT 1"
        );
        $st->execute([$testId]);
        if ($st->fetchColumn()) {
            return;
        }

        $pSlug = $slug . '-full-report';
        $stSlug = $pdo->prepare('SELECT id FROM products WHERE slug = ? LIMIT 1');
        $stSlug->execute([$pSlug]);
        $pid = (int)$stSlug->fetchColumn();

        if ($pid <= 0) {
            $pdo->prepare(
                "INSERT INTO products (slug, product_type, name_en, name_es, description_en, description_es, price_usd, local_currency, price_local, compare_at_usd, is_active, availability_status, sort_order, created_at, updated_at)
                 VALUES (?, 'single_test', ?, ?, ?, ?, 7.90, 'ARS', 7900.00, 14.90, 1, 'active', 20, ?, ?)"
            )->execute([
                $pSlug,
                $nameEn . ' — Full Report',
                $nameEs . ' — Informe Completo',
                'Permanent access to your complete dimension breakdown, strengths, growth areas, and tailored recommendations.',
                'Acceso permanente al desglose completo de dimensiones, fortalezas, áreas de mejora y recomendaciones personalizadas.',
                $now,
                $now,
            ]);
            $pid = (int)$pdo->lastInsertId();
        }

        $pdo->prepare("INSERT INTO product_items (product_id, item_type, target_id, modality_code) VALUES (?, 'test_full_access', ?, 'full')")
            ->execute([$pid, $testId]);
    }

    private static function parseScaleLine(string $line): array
    {
        // Locate the first "1 " after the scale prefix
        if (!preg_match('/1\s+(.+)$/u', $line, $m)) {
            return self::DEFAULT_SCALE;
        }
        $parts = explode('|', '1 ' . $m[1]);
        $out = [];
        foreach ($parts as $idx => $part) {
            $p = trim($part);
            $p = preg_replace('/^\d+\s+/', '', $p) ?? $p;
            $langs = explode('/', $p, 2);
            $es = trim($langs[0]);
            $en = trim($langs[1] ?? $es);
            if ($es !== '') {
                $out[] = [
                    'label'  => (string)($idx + 1),
                    'weight' => (float)($idx + 1),
                    'es'     => $es,
                    'en'     => $en,
                ];
            }
        }
        return count($out) === 5 ? $out : self::DEFAULT_SCALE;
    }

    private static function parseDimensionList(string $text): array
    {
        // Only strip trailing commentary that starts OUTSIDE parentheses (e.g. " — mapeadas a 4 arquetipos...")
        $cleanText = preg_replace('/\)\s+—\s+.*$/u', ')', $text) ?? $text;
        $dims = [];
        if (preg_match_all('/\b([A-Z][A-Z0-9_]{0,12})\s*\(([^)]+)\)/u', $cleanText, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $code = strtoupper($m[1]);
                $inner = trim(explode(' — ', $m[2], 2)[0]);
                $parts = explode(' / ', $inner, 2);
                $es = trim($parts[0]);
                $en = trim($parts[1] ?? $es);
                $dims[$code] = [
                    'code'    => $code,
                    'name_es' => $es,
                    'name_en' => $en,
                ];
            }
        }
        return $dims;
    }

    private static function parseQuestionLine(string $line): ?array
    {
        // Matches: CODE (+): ES | EN  OR  CODE (-): ES | EN  OR  CODE (-, inv): ES | EN
        if (!preg_match('/^([A-Z][A-Z0-9_]{0,12})\s*\(([^)]+)\):\s*(.+)$/u', $line, $m)) {
            return null;
        }
        $code = strtoupper(trim($m[1]));
        $sign = strtolower(trim($m[2]));
        $body = trim($m[3]);
        if (!str_contains($body, '|')) {
            return null;
        }
        [$es, $en] = array_map('trim', explode('|', $body, 2));
        if ($es === '' || $en === '') {
            return null;
        }
        $isReverse = str_contains($sign, '-') || str_contains($sign, 'inv');

        return [
            'code'    => $code,
            'reverse' => $isReverse,
            'es'      => $es,
            'en'      => $en,
        ];
    }

    private static function finalizeTestDefinition(string $slug, array &$t): void
    {
        // Ensure every code referenced in questions exists in dimensions
        foreach (array_merge($t['short_items'], $t['long_extra']) as $it) {
            $c = $it['code'];
            if (!isset($t['dimensions'][$c])) {
                $t['dimensions'][$c] = ['code' => $c, 'name_es' => $c, 'name_en' => $c];
            }
        }

        // Strategy & scoring config mapping
        if ($slug === '16-personalities') {
            $t['algorithm'] = 'bipolar_axis';
            $t['scoring_config'] = [
                'likert_from_weight' => true,
                'min_scale'          => 1,
                'max_scale'          => 5,
                'axes'               => [
                    ['left' => 'E', 'right' => 'I'],
                    ['left' => 'S', 'right' => 'N'],
                    ['left' => 'T', 'right' => 'F'],
                    ['left' => 'J', 'right' => 'P'],
                ],
            ];
            $t['dimensions'] = self::mbtiDimensions();
        } elseif ($slug === 'introversion-extraversion') {
            $t['algorithm'] = 'bipolar_axis';
            $t['scoring_config'] = [
                'likert_from_weight' => true,
                'min_scale'          => 1,
                'max_scale'          => 5,
                'axes'               => [
                    ['left' => 'EX', 'right' => 'IN'],
                ],
            ];
        } elseif ($slug === 'attachment-style') {
            $t['algorithm'] = 'archetype_rule';
            $t['scoring_config'] = [
                'base_strategy' => 'weighted_trait',
                'min_scale'     => 1,
                'max_scale'     => 5,
                'rules'         => [
                    ['result_code' => 'SECURE',       'when' => ['AX' => ['max' => 49], 'AV' => ['max' => 49]]],
                    ['result_code' => 'ANXIOUS',      'when' => ['AX' => ['min' => 50], 'AV' => ['max' => 49]]],
                    ['result_code' => 'AVOIDANT',     'when' => ['AX' => ['max' => 49], 'AV' => ['min' => 50]]],
                    ['result_code' => 'DISORGANIZED', 'when' => ['AX' => ['min' => 50], 'AV' => ['min' => 50]]],
                ],
            ];
            $t['dimensions']['SECURE']       = ['code' => 'SECURE',       'name_es' => 'Apego Seguro',                       'name_en' => 'Secure Attachment'];
            $t['dimensions']['ANXIOUS']      = ['code' => 'ANXIOUS',      'name_es' => 'Apego Ansioso-Preocupado',           'name_en' => 'Anxious-Preoccupied Attachment'];
            $t['dimensions']['AVOIDANT']     = ['code' => 'AVOIDANT',     'name_es' => 'Apego Evitativo',                    'name_en' => 'Dismissive-Avoidant Attachment'];
            $t['dimensions']['DISORGANIZED'] = ['code' => 'DISORGANIZED', 'name_es' => 'Apego Desorganizado / Temeroso',     'name_en' => 'Fearful-Avoidant Attachment'];
        } elseif (in_array($slug, ['fictional-character', 'personality-archetype'], true)) {
            $t['algorithm'] = 'weighted_trait';
            $t['scoring_config'] = ['min_scale' => 1, 'max_scale' => 5];
        } elseif (str_contains($t['raw_algo'], 'dimension_percentage')) {
            $t['algorithm'] = 'dimension_percentage';
            $t['scoring_config'] = ['min_scale' => 1, 'max_scale' => 5, 'normalize_to_100' => true];
        } else {
            $t['algorithm'] = 'weighted_trait';
            $t['scoring_config'] = ['min_scale' => 1, 'max_scale' => 5];
        }

        // Enrich every dimension with clear, non-clinical ES/EN teasers & Full Report blocks
        $testTitleEs = (string)$t['name_es'];
        $testTitleEn = (string)$t['name_en'];
        foreach ($t['dimensions'] as $code => &$d) {
            $nEs = (string)$d['name_es'];
            $nEn = (string)$d['name_en'];
            $d['short_es'] = $nEs;
            $d['short_en'] = $nEn;
            if (empty($d['teaser_es'])) {
                $d['teaser_es'] = "En {$testTitleEs}, la dimensión {$nEs} refleja una tendencia destacada en tu perfil actual según tus respuestas.";
            }
            if (empty($d['teaser_en'])) {
                $d['teaser_en'] = "In {$testTitleEn}, {$nEn} stands out as a key dimension in your current profile based on your responses.";
            }
            if (empty($d['full_es'])) {
                $d['full_es'] = [
                    'overview'        => "Tu puntuación en {$nEs} muestra cuánto peso tiene esta dimensión dentro de tu perfil global de {$testTitleEs}. Observarla junto con el resto de tus dimensiones ayuda a comprender tus patrones cotidianos con mayor claridad.",
                    'strengths'       => [
                        "Mayor claridad sobre cómo se manifiesta {$nEs} en tus decisiones y hábitos.",
                        'Capacidad para reconocer señales tempranas y actuar con intención.',
                        'Base concreta para conversar y construir acuerdos saludables con tu entorno.',
                    ],
                    'growth_areas'    => [
                        "Identificar en qué contextos {$nEs} puede generar rigidez o desgaste si opera en piloto automático.",
                        'Equilibrar esta dimensión con tus dimensiones secundarias para ganar flexibilidad.',
                    ],
                    'recommendations' => [
                        "Observa durante una semana dos situaciones concretas donde aparezca {$nEs}.",
                        'Registra qué respuesta te dio mejores resultados y repite ese ajuste de forma gradual.',
                        'Compara esta dimensión con tus resultados secundarios para diseñar hábitos sostenibles.',
                    ],
                ];
            }
            if (empty($d['full_en'])) {
                $d['full_en'] = [
                    'overview'        => "Your score on {$nEn} highlights how strongly this dimension shapes your overall {$testTitleEn} profile. Viewing it alongside your other dimensions brings clearer context to your everyday patterns.",
                    'strengths'       => [
                        "Clearer awareness of how {$nEn} shows up in your daily choices and habits.",
                        'Ability to spot early cues and respond intentionally.',
                        'Practical foundation for clearer conversations and healthy boundaries.',
                    ],
                    'growth_areas'    => [
                        "Noticing contexts where {$nEn} may create friction or fatigue when running on autopilot.",
                        'Balancing this dimension with your secondary dimensions for greater flexibility.',
                    ],
                    'recommendations' => [
                        "Track two concrete situations this week where {$nEn} plays a central role.",
                        'Note which response worked best and reinforce that small adjustment consistently.',
                        'Review this dimension alongside your lower-scoring areas to build balanced habits.',
                    ],
                ];
            }
        }
        unset($d);
    }

    private static function mbtiDimensions(): array
    {
        $defs = [
            'EI'   => ['Extroversión / Introversión', 'Extraversion / Introversion'],
            'SN'   => ['Sensación / Intuición',       'Sensing / Intuition'],
            'TF'   => ['Pensamiento / Sentimiento',   'Thinking / Feeling'],
            'JP'   => ['Juicio / Percepción',         'Judging / Perceiving'],
            'INTJ' => ['INTJ — Estratega',            'INTJ — The Architect'],
            'INTP' => ['INTP — Analista',             'INTP — The Logician'],
            'ENTJ' => ['ENTJ — Director',             'ENTJ — The Commander'],
            'ENTP' => ['ENTP — Innovador',            'ENTP — The Debater'],
            'INFJ' => ['INFJ — Consejero',            'INFJ — The Advocate'],
            'INFP' => ['INFP — Mediador',             'INFP — The Mediator'],
            'ENFJ' => ['ENFJ — Protagonista',         'ENFJ — The Protagonist'],
            'ENFP' => ['ENFP — Inspirador',           'ENFP — The Campaigner'],
            'ISTJ' => ['ISTJ — Logístico',            'ISTJ — The Logistician'],
            'ISFJ' => ['ISFJ — Defensor',             'ISFJ — The Defender'],
            'ESTJ' => ['ESTJ — Ejecutivo',            'ESTJ — The Executive'],
            'ESFJ' => ['ESFJ — Cónsul',               'ESFJ — The Consul'],
            'ISTP' => ['ISTP — Virtuoso',             'ISTP — The Virtuoso'],
            'ISFP' => ['ISFP — Aventurero',           'ISFP — The Adventurer'],
            'ESTP' => ['ESTP — Emprendedor',          'ESTP — The Entrepreneur'],
            'ESFP' => ['ESFP — Animador',             'ESFP — The Entertainer'],
        ];
        $out = [];
        foreach ($defs as $code => [$es, $en]) {
            $out[$code] = ['code' => $code, 'name_es' => $es, 'name_en' => $en];
        }
        return $out;
    }
}

