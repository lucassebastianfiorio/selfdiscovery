<?php
declare(strict_types=1);

namespace App\Core;

use App\Engine\QuestionEngine;
use PDO;

/**
 * Complete bilingual (neutral ES / EN) seeder & upgrader for the Enneagram Personality Test (slug: enneagram).
 * - Category: personality ("Personalidad y autoconocimiento" / "Personality & Self-Discovery")
 * - Modalities:
 *     * short (Free): 27 [SHORT] items (3 per Enneatype, score range 3..15), shuffled per session
 *     * full  (Paid): 54 items (6 per Enneatype, score range 6..30), shuffled per session
 * - Scoring algorithm: 'enneagram' (EnneagramStrategy with 5-count tie-breaker + dominant adjacent Wing)
 * - Version-safe: preserves existing historical attempts/results if any exist by creating a new published version.
 */
final class EnneagramSeeder
{
    private const LIKERT_OPTIONS = [
        ['label' => '1', 'weight' => 1.00, 'es' => 'Totalmente en desacuerdo', 'en' => 'Strongly disagree'],
        ['label' => '2', 'weight' => 2.00, 'es' => 'En desacuerdo',            'en' => 'Disagree'],
        ['label' => '3', 'weight' => 3.00, 'es' => 'Neutral',                  'en' => 'Neutral'],
        ['label' => '4', 'weight' => 4.00, 'es' => 'De acuerdo',               'en' => 'Agree'],
        ['label' => '5', 'weight' => 5.00, 'es' => 'Totalmente de acuerdo',    'en' => 'Strongly agree'],
    ];

    public static function seed(PDO $pdo): void
    {
        $now = gmdate('Y-m-d H:i:s');

        // 1. Find or create root test (slug: enneagram)
        $test = $pdo->query("SELECT id, active_version_id FROM tests WHERE slug = 'enneagram' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (!$test) {
            $pdo->prepare(
                "INSERT INTO tests (slug, category, icon_name, requires_age_gate, clinical_warning, is_active, availability_status, is_featured, supports_partner, result_template, theme_preset, ab_mode, sort_order, created_at, updated_at)
                 VALUES ('enneagram', 'personality', 'compass', 0, 0, 1, 'active', 1, 0, 'dimensions_donut', 'indigo', 'fixed', 2, ?, ?)"
            )->execute([$now, $now]);
            $testId = (int)$pdo->lastInsertId();
            $activeVersionId = 0;
        } else {
            $testId = (int)$test['id'];
            $activeVersionId = (int)($test['active_version_id'] ?? 0);
            $pdo->prepare(
                "UPDATE tests
                 SET category = 'personality', icon_name = 'compass', is_active = 1, availability_status = 'active',
                     is_featured = 1, result_template = 'dimensions_donut', updated_at = ?
                 WHERE id = ?"
            )->execute([$now, $testId]);
        }

        // Check if active version already has the full Enneagram setup (algorithm='enneagram', 9 dims T1..T9, 27 short + 54 full)
        if ($activeVersionId > 0 && self::isAlreadySeeded($pdo, $activeVersionId)) {
            self::ensureProduct($pdo, $testId, $now);
            return;
        }

        // 2. Decide whether to update existing version in-place (if no attempts exist) or publish a clean new version
        $targetVersionId = 0;
        if ($activeVersionId > 0) {
            $stmtAtt = $pdo->prepare('SELECT COUNT(*) FROM test_attempts WHERE test_version_id = ?');
            $stmtAtt->execute([$activeVersionId]);
            $hasAttempts = (int)$stmtAtt->fetchColumn() > 0;
            if (!$hasAttempts) {
                $targetVersionId = $activeVersionId;
            }
        } else {
            $stmtLatest = $pdo->prepare('SELECT id FROM test_versions WHERE test_id = ? ORDER BY version_number DESC LIMIT 1');
            $stmtLatest->execute([$testId]);
            $latestId = (int)$stmtLatest->fetchColumn();
            if ($latestId > 0) {
                $stmtAtt = $pdo->prepare('SELECT COUNT(*) FROM test_attempts WHERE test_version_id = ?');
                $stmtAtt->execute([$latestId]);
                if ((int)$stmtAtt->fetchColumn() === 0) {
                    $targetVersionId = $latestId;
                }
            }
        }

        if ($targetVersionId === 0) {
            $stmtMax = $pdo->prepare('SELECT COALESCE(MAX(version_number), 0) FROM test_versions WHERE test_id = ?');
            $stmtMax->execute([$testId]);
            $nextVer = (int)$stmtMax->fetchColumn() + 1;

            if ($activeVersionId > 0) {
                $pdo->prepare("UPDATE test_versions SET status = 'archived' WHERE id = ?")->execute([$activeVersionId]);
            }

            $pdo->prepare(
                "INSERT INTO test_versions (test_id, version_number, status, scoring_algorithm, scoring_config_json, published_at, created_at)
                 VALUES (?, ?, 'published', 'enneagram', ?, ?, ?)"
            )->execute([$testId, $nextVer, json_encode(['max_scale' => 5]), $now, $now]);
            $targetVersionId = (int)$pdo->lastInsertId();
        } else {
            $pdo->prepare(
                "UPDATE test_versions SET status = 'published', scoring_algorithm = 'enneagram', scoring_config_json = ?, published_at = COALESCE(published_at, ?) WHERE id = ?"
            )->execute([json_encode(['max_scale' => 5]), $now, $targetVersionId]);
        }

        $pdo->prepare('UPDATE tests SET active_version_id = ?, updated_at = ? WHERE id = ?')
            ->execute([$targetVersionId, $now, $testId]);

        // 3. Upsert bilingual test_translations (ES / EN)
        self::seedTranslations($pdo, $targetVersionId);

        // 4. Replace dimensions (T1..T9) for this version
        $pdo->prepare('DELETE FROM test_dimensions WHERE test_version_id = ?')->execute([$targetVersionId]);
        self::seedDimensions($pdo, $targetVersionId);

        // 5. Upsert SHORT (27 items) & FULL (54 items) modalities and their exact questions
        self::seedModalitiesAndQuestions($pdo, $targetVersionId);

        // 6. Ensure single_test product exists (USD + ARS)
        self::ensureProduct($pdo, $testId, $now);

        // 7. Invalidate relevant file caches
        Cache::deleteFile('published_tests_en');
        Cache::deleteFile('published_tests_es');
        Cache::deleteFile('test_slug_enneagram_en');
        Cache::deleteFile('test_slug_enneagram_es');
        Cache::deleteFile('test_variants_' . $targetVersionId);
        Cache::deleteFile('sitemap_xml');
    }

    private static function isAlreadySeeded(PDO $pdo, int $versionId): bool
    {
        $stmt = $pdo->prepare('SELECT scoring_algorithm FROM test_versions WHERE id = ? LIMIT 1');
        $stmt->execute([$versionId]);
        if ((string)$stmt->fetchColumn() !== 'enneagram') {
            return false;
        }
        $stmtDim = $pdo->prepare("SELECT COUNT(*) FROM test_dimensions WHERE test_version_id = ? AND code LIKE 'T%'");
        $stmtDim->execute([$versionId]);
        if ((int)$stmtDim->fetchColumn() !== 9) {
            return false;
        }
        $stmtShort = $pdo->prepare(
            "SELECT COUNT(q.id) FROM test_questions q
             INNER JOIN test_modalities m ON m.id = q.variant_id
             WHERE m.test_version_id = ? AND m.modality_code = 'short' AND q.is_enabled = 1"
        );
        $stmtShort->execute([$versionId]);
        $stmtFull = $pdo->prepare(
            "SELECT COUNT(q.id) FROM test_questions q
             INNER JOIN test_modalities m ON m.id = q.variant_id
             WHERE m.test_version_id = ? AND m.modality_code = 'full' AND q.is_enabled = 1"
        );
        $stmtFull->execute([$versionId]);

        return (int)$stmtShort->fetchColumn() === 27 && (int)$stmtFull->fetchColumn() === 54;
    }

    private static function seedTranslations(PDO $pdo, int $versionId): void
    {
        $upsert = $pdo->prepare(
            "INSERT INTO test_translations (test_version_id, lang, title, subtitle, h1, seo_title, seo_description, intro_html, objective_text, instructions_text, benefits_json, faq_json, cta_label, disclaimer_text)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                title = VALUES(title), subtitle = VALUES(subtitle), h1 = VALUES(h1),
                seo_title = VALUES(seo_title), seo_description = VALUES(seo_description),
                intro_html = VALUES(intro_html), objective_text = VALUES(objective_text),
                instructions_text = VALUES(instructions_text), benefits_json = VALUES(benefits_json),
                faq_json = VALUES(faq_json), cta_label = VALUES(cta_label), disclaimer_text = VALUES(disclaimer_text)"
        );

        $esBenefits = [
            'Identifica cuál de los 9 eneatipos predomina en tu forma de pensar, sentir y actuar.',
            'Descubre tu ala dominante (wing) para comprender los matices únicos de tu personalidad.',
            'Conoce tu centro de inteligencia (Instintivo, Emocional o Mental) y tu motivación central.',
            'Recibe fortalezas clave, desafíos habituales y recomendaciones prácticas de desarrollo.',
        ];
        $enBenefits = [
            'Identify which of the 9 Enneatypes predominates in how you think, feel, and act.',
            'Discover your dominant wing to understand the unique nuances of your personality.',
            'Learn your intelligence center (Instinctive, Emotional, or Mental) and core motivation.',
            'Receive key strengths, common challenges, and practical personal growth guidance.',
        ];

        $esFaq = [
            [
                'q' => '¿Cuál es la diferencia entre la versión corta y la larga?',
                'a' => 'La versión corta tiene 27 preguntas (3 por eneatipo) y ofrece una orientación rápida gratuita. La versión larga incluye las 54 preguntas completas (6 por eneatipo) para una mayor precisión en los porcentajes y el cálculo del ala dominante.',
            ],
            [
                'q' => '¿Qué es el ala (wing) en el Eneagrama?',
                'a' => 'El ala corresponde al eneatipo adyacente con mayor puntaje en el círculo del 1 al 9 (por ejemplo, para el Tipo 1 las alas posibles son 9 o 2; para el Tipo 9 son 8 o 1) y aporta matices complementarios a tu tipo principal.',
            ],
            [
                'q' => '¿Este test es un diagnóstico psicológico?',
                'a' => 'No. Es una herramienta orientativa de autoconocimiento y reflexión personal. No constituye un diagnóstico médico ni psicológico.',
            ],
        ];
        $enFaq = [
            [
                'q' => 'What is the difference between the short and full versions?',
                'a' => 'The short version includes 27 items (3 per Enneatype) for a quick free overview. The full version includes all 54 items (6 per Enneatype) for higher precision across all 9 types and wing calculation.',
            ],
            [
                'q' => 'What is a wing in the Enneagram?',
                'a' => 'Your wing is the higher-scoring adjacent type on the 1–9 Enneagram circle (for example, Type 1 has wings 9 or 2; Type 9 has wings 8 or 1), adding nuance to your primary type.',
            ],
            [
                'q' => 'Is this test a clinical or psychological diagnosis?',
                'a' => 'No. It is a self-discovery and personal reflection tool and does not constitute a medical or clinical diagnosis.',
            ],
        ];

        $upsert->execute([
            $versionId,
            'es',
            'Eneagrama de Personalidad',
            'Identifica cuál de los 9 eneatipos predomina en tu personalidad, conoce tu ala dominante y comprende tus motivaciones centrales.',
            'Test de Eneagrama de Personalidad',
            'Test de Eneagrama de Personalidad — Descubre tu eneatipo y tu ala',
            'Realiza el Test de Eneagrama de Personalidad gratis (27 preguntas) o completo (54 preguntas) para descubrir tu eneatipo predominante, centro y ala dominante.',
            '<p>El <strong>Eneagrama de Personalidad</strong> describe nueve patrones profundos de motivación, percepción y comportamiento. Esta evaluación te ayuda a identificar tu eneatipo predominante, tu centro (Instintivo, Emocional o Mental) y tu ala dominante.</p>',
            'Explorar tus motivaciones centrales, patrones emocionales y tendencias de comportamiento a través de los 9 eneatipos.',
            'Responde cada afirmación con sinceridad en una escala de 1 (Totalmente en desacuerdo) a 5 (Totalmente de acuerdo). Las preguntas se presentan en orden aleatorio en cada sesión.',
            json_encode($esBenefits, JSON_UNESCAPED_UNICODE),
            json_encode($esFaq, JSON_UNESCAPED_UNICODE),
            'Comenzar Test',
            'Aviso: Esta evaluación está diseñada con fines de autoconocimiento y reflexión personal. No constituye un diagnóstico médico ni psicológico.',
        ]);

        $upsert->execute([
            $versionId,
            'en',
            'Enneagram Personality Test',
            'Identify which of the 9 Enneatypes predominates in your personality, discover your dominant wing, and understand your core motivations.',
            'Enneagram Personality Test',
            'Enneagram Personality Test — Discover Your Type & Dominant Wing',
            'Take the free (27 items) or complete (54 items) Enneagram Personality Test to uncover your primary Enneatype, intelligence center, and dominant wing.',
            '<p>The <strong>Enneagram Personality Test</strong> explores nine distinct patterns of core motivation, perception, and behavior. This assessment helps you identify your primary Enneatype, intelligence center (Instinctive, Emotional, or Mental), and dominant wing.</p>',
            'Explore your core motivations, emotional patterns, and behavioral tendencies across all 9 Enneatypes.',
            'Rate each statement honestly on a 1 (Strongly disagree) to 5 (Strongly agree) scale. Questions are shuffled on every session.',
            json_encode($enBenefits, JSON_UNESCAPED_UNICODE),
            json_encode($enFaq, JSON_UNESCAPED_UNICODE),
            'Start Test',
            'Notice: This assessment is designed for self-awareness and personal reflection. It does not constitute a medical or clinical diagnosis.',
        ]);
    }

    private static function seedDimensions(PDO $pdo, int $versionId): void
    {
        $ins = $pdo->prepare(
            'INSERT INTO test_dimensions (test_version_id, code, color_hex, icon_svg, name_en, name_es, short_label_en, short_label_es, teaser_en, teaser_es, full_report_json_en, full_report_json_es, sort_order)
             VALUES (?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        foreach (self::enneatypes() as $idx => $t) {
            $fullEs = [
                'center'          => $t['center_es'],
                'overview'        => $t['summary_es'],
                'core_motivation' => $t['motivation_es'],
                'strengths'       => $t['strengths_es'],
                'growth_areas'    => $t['challenges_es'],
                'recommendations' => $t['recs_es'],
            ];
            $fullEn = [
                'center'          => $t['center_en'],
                'overview'        => $t['summary_en'],
                'core_motivation' => $t['motivation_en'],
                'strengths'       => $t['strengths_en'],
                'growth_areas'    => $t['challenges_en'],
                'recommendations' => $t['recs_en'],
            ];

            $ins->execute([
                $versionId,
                $t['code'],
                $t['color'],
                $t['name_en'],
                $t['name_es'],
                $t['short_en'],
                $t['short_es'],
                $t['summary_en'],
                $t['summary_es'],
                json_encode($fullEn, JSON_UNESCAPED_UNICODE),
                json_encode($fullEs, JSON_UNESCAPED_UNICODE),
                $idx + 1,
            ]);
        }
    }

    private static function seedModalitiesAndQuestions(PDO $pdo, int $versionId): void
    {
        $shortCopyEs = json_encode([
            'name'        => 'Versión Corta (Gratis)',
            'description' => '27 afirmaciones clave (3 por eneatipo) para descubrir tu tipo predominante y ala dominante en pocos minutos.',
            'badge'       => 'GRATIS',
            'cta_label'   => 'Comenzar gratis',
            'features'    => [
                '27 preguntas en escala Likert de 5 puntos',
                'Identificación de tu eneatipo principal y ala dominante',
                'Resumen inicial y centro de inteligencia',
            ],
        ], JSON_UNESCAPED_UNICODE);

        $shortCopyEn = json_encode([
            'name'        => 'Short Version (Free)',
            'description' => '27 core statements (3 per Enneatype) to uncover your primary type and dominant wing in just a few minutes.',
            'badge'       => 'FREE',
            'cta_label'   => 'Start free',
            'features'    => [
                '27 items on a 5-point Likert scale',
                'Primary Enneatype and dominant wing identification',
                'Initial summary and intelligence center',
            ],
        ], JSON_UNESCAPED_UNICODE);

        $fullCopyEs = json_encode([
            'name'               => 'Versión Larga (Completa)',
            'description'        => 'Las 54 afirmaciones completas (6 por eneatipo) para una medición precisa de los 9 tipos, tu ala dominante e informe permanente.',
            'badge'              => 'ANÁLISIS COMPLETO',
            'cta_label'          => 'Comenzar versión larga',
            'conversion_message' => 'Desbloquea tu informe completo permanente con el desglose de los 9 eneatipos, tu ala dominante, motivación central, fortalezas, desafíos y recomendaciones prácticas.',
            'features'           => [
                '54 preguntas completas (6 por eneatipo) con mayor precisión',
                'Distribución porcentual de los 9 eneatipos',
                'Cálculo de ala dominante y centro de inteligencia',
                'Motivación central, fortalezas, desafíos y guía práctica',
                'Acceso permanente e informe imprimible / PDF',
            ],
        ], JSON_UNESCAPED_UNICODE);

        $fullCopyEn = json_encode([
            'name'               => 'Full Version (Complete)',
            'description'        => 'All 54 statements (6 per Enneatype) for higher precision across all 9 types, dominant wing calculation, and a permanent report.',
            'badge'              => 'COMPLETE ANALYSIS',
            'cta_label'          => 'Start full version',
            'conversion_message' => 'Unlock your permanent complete report with all 9 Enneatypes ranked, your dominant wing, core motivation, strengths, challenges, and practical guidance.',
            'features'           => [
                'All 54 statements (6 per Enneatype) for higher precision',
                'Percentage breakdown across all 9 Enneatypes',
                'Dominant wing and intelligence center analysis',
                'Core motivation, strengths, challenges, and practical tips',
                'Permanent access and printable / PDF report',
            ],
        ], JSON_UNESCAPED_UNICODE);

        $shortId = self::upsertModality($pdo, $versionId, 'short', [
            'access_policy'         => 'free',
            'estimated_minutes_min' => 4,
            'estimated_minutes_max' => 6,
            'question_limit'        => 27,
            'result_template'       => 'summary_card',
            'name'                  => 'Short (27 items)',
            'copy_en'               => $shortCopyEn,
            'copy_es'               => $shortCopyEs,
            'is_default'            => 1,
            'sort_order'            => 1,
        ]);

        $fullId = self::upsertModality($pdo, $versionId, 'full', [
            'access_policy'         => 'paid',
            'estimated_minutes_min' => 8,
            'estimated_minutes_max' => 12,
            'question_limit'        => 54,
            'result_template'       => 'dimensions_donut',
            'name'                  => 'Full (54 items)',
            'copy_en'               => $fullCopyEn,
            'copy_es'               => $fullCopyEs,
            'is_default'            => 0,
            'sort_order'            => 2,
        ]);

        // Clear existing questions for both modalities on this version and insert exact bank
        $pdo->prepare('DELETE FROM test_questions WHERE variant_id IN (?, ?)')->execute([$shortId, $fullId]);

        $insQ = $pdo->prepare(
            "INSERT INTO test_questions (variant_id, external_id, question_type, is_required, is_enabled, text_en, text_es, sort_order)
             VALUES (?, ?, 'single_choice', 1, 1, ?, ?, ?)"
        );
        $insO = $pdo->prepare(
            'INSERT INTO test_options (question_id, option_label, text_en, text_es, dimension_code, weight, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        $shortSort = 0;
        $fullSort = 0;
        foreach (self::questions() as $q) {
            // Insert into FULL modality (all 54 items)
            $fullSort++;
            $insQ->execute([$fullId, $fullSort, $q['en'], $q['es'], $fullSort]);
            $fullQId = (int)$pdo->lastInsertId();
            foreach (self::LIKERT_OPTIONS as $oi => $opt) {
                $insO->execute([$fullQId, $opt['label'], $opt['en'], $opt['es'], $q['type'], $opt['weight'], $oi + 1]);
            }

            // Insert into SHORT modality (only the 27 [SHORT] items)
            if ($q['short']) {
                $shortSort++;
                $insQ->execute([$shortId, $shortSort, $q['en'], $q['es'], $shortSort]);
                $shortQId = (int)$pdo->lastInsertId();
                foreach (self::LIKERT_OPTIONS as $oi => $opt) {
                    $insO->execute([$shortQId, $opt['label'], $opt['en'], $opt['es'], $q['type'], $opt['weight'], $oi + 1]);
                }
            }
        }

        QuestionEngine::invalidateVariantCache($shortId);
        QuestionEngine::invalidateVariantCache($fullId);
    }

    private static function upsertModality(PDO $pdo, int $versionId, string $code, array $m): int
    {
        $stmt = $pdo->prepare('SELECT id FROM test_modalities WHERE test_version_id = ? AND slug = ? LIMIT 1');
        $stmt->execute([$versionId, $code]);
        $existingId = (int)$stmt->fetchColumn();

        $scoringCfg = json_encode(['max_scale' => 5]);
        if ($existingId > 0) {
            $pdo->prepare(
                "UPDATE test_modalities
                 SET modality_code = ?, access_policy = ?, availability_status = 'active',
                     estimated_minutes_min = ?, estimated_minutes_max = ?, question_limit = ?,
                     scoring_algorithm = 'enneagram', scoring_config_json = ?, result_template = ?,
                     commercial_copy_json_en = ?, commercial_copy_json_es = ?,
                     name = ?, shuffle_questions = 1, is_default = ?, is_active = 1, sort_order = ?
                 WHERE id = ?"
            )->execute([
                $code, $m['access_policy'], $m['estimated_minutes_min'], $m['estimated_minutes_max'],
                $m['question_limit'], $scoringCfg, $m['result_template'], $m['copy_en'], $m['copy_es'],
                $m['name'], $m['is_default'], $m['sort_order'], $existingId,
            ]);
            return $existingId;
        }

        $pdo->prepare(
            "INSERT INTO test_modalities (test_version_id, modality_code, access_policy, availability_status, estimated_minutes_min, estimated_minutes_max, question_limit, scoring_algorithm, scoring_config_json, result_template, commercial_copy_json_en, commercial_copy_json_es, slug, name, shuffle_questions, is_default, is_active, sort_order)
             VALUES (?, ?, ?, 'active', ?, ?, ?, 'enneagram', ?, ?, ?, ?, ?, ?, 1, ?, 1, ?)"
        )->execute([
            $versionId, $code, $m['access_policy'], $m['estimated_minutes_min'], $m['estimated_minutes_max'],
            $m['question_limit'], $scoringCfg, $m['result_template'], $m['copy_en'], $m['copy_es'],
            $code, $m['name'], $m['is_default'], $m['sort_order'],
        ]);
        return (int)$pdo->lastInsertId();
    }

    private static function ensureProduct(PDO $pdo, int $testId, string $now): void
    {
        $stmt = $pdo->prepare(
            "SELECT p.id FROM products p
             INNER JOIN product_items pi ON pi.product_id = p.id
             WHERE p.product_type = 'single_test' AND pi.item_type = 'test_full_report' AND pi.target_id = ?
             LIMIT 1"
        );
        $stmt->execute([$testId]);
        if ($stmt->fetchColumn()) {
            return;
        }

        $pdo->prepare(
            "INSERT INTO products (slug, product_type, name_en, name_es, description_en, description_es, price_usd, local_currency, price_local, is_active, availability_status, sort_order, created_at, updated_at)
             VALUES ('enneagram-full-report', 'single_test', 'Enneagram Complete Report', 'Informe Completo de Eneagrama',
                     'Permanent access to your full 9-type Enneagram profile, dominant wing, core motivation, strengths, challenges, and growth guide.',
                     'Acceso permanente a tu perfil completo de 9 eneatipos, ala dominante, motivación central, fortalezas, desafíos y guía práctica.',
                     9.99, 'ARS', 9990.00, 1, 'active', 2, ?, ?)"
        )->execute([$now, $now]);
        $pid = (int)$pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO product_items (product_id, item_type, target_id, modality_code) VALUES (?, 'test_full_report', ?, 'full')"
        )->execute([$pid, $testId]);
    }

    private static function enneatypes(): array
    {
        return [
            [
                'code' => 'T1', 'color' => '#6258E8',
                'name_es' => 'Tipo 1 - El Reformador', 'name_en' => 'Type 1 - The Reformer',
                'short_es' => 'Tipo 1', 'short_en' => 'Type 1',
                'center_es' => 'Instintivo', 'center_en' => 'Instinctive (Gut)',
                'summary_es' => 'Persona íntegra, organizada y con un fuerte sentido ético. Busca mejorar el mundo y hacer las cosas con excelencia y coherencia.',
                'summary_en' => 'Principled, organized, and driven by a strong ethical compass. Seeks to improve the world and do things with excellence and integrity.',
                'motivation_es' => 'Ser íntegro, correcto y vivir de acuerdo con sus principios.',
                'motivation_en' => 'To be ethical, right, and live in alignment with personal principles.',
                'strengths_es' => ['Responsabilidad', 'Sentido de justicia', 'Disciplina'],
                'strengths_en' => ['Responsibility', 'Sense of justice', 'Discipline'],
                'challenges_es' => ['Perfeccionismo excesivo', 'Autocrítica severa', 'Rigidez ante los errores'],
                'challenges_en' => ['Excessive perfectionism', 'Harsh self-criticism', 'Rigidity toward mistakes'],
                'recs_es' => ['Practica la autocompasión cuando algo no salga perfecto.', 'Distingue entre estándares saludables y autoexigencia rígida.', 'Reserva espacios de descanso sin sensación de culpa.'],
                'recs_en' => ['Practice self-compassion when things are imperfect.', 'Distinguish healthy standards from rigid self-demand.', 'Schedule guilt-free rest and unstructured time.'],
            ],
            [
                'code' => 'T2', 'color' => '#8B5CF6',
                'name_es' => 'Tipo 2 - El Ayudador', 'name_en' => 'Type 2 - The Helper',
                'short_es' => 'Tipo 2', 'short_en' => 'Type 2',
                'center_es' => 'Emocional', 'center_en' => 'Emotional (Heart)',
                'summary_es' => 'Empático, cálido y generoso. Encuentra satisfacción profunda al acompañar, sostener y responder a las necesidades de quienes lo rodean.',
                'summary_en' => 'Empathetic, warm, and generous. Finds deep fulfillment in supporting, caring for, and responding to the needs of others.',
                'motivation_es' => 'Sentirse querido, valorado y necesario para los demás.',
                'motivation_en' => 'To feel loved, appreciated, and needed by others.',
                'strengths_es' => ['Empatía', 'Generosidad', 'Calidez interpersonal'],
                'strengths_en' => ['Empathy', 'Generosity', 'Interpersonal warmth'],
                'challenges_es' => ['Dificultad para poner límites', 'Descuidar sus propias necesidades'],
                'challenges_en' => ['Difficulty setting boundaries', 'Neglecting personal needs'],
                'recs_es' => ['Pregúntate cada día qué necesitas tú antes de ayudar a otros.', 'Practica decir que no con serenidad y sin culpa.', 'Permite que los demás también te cuiden y apoyen.'],
                'recs_en' => ['Ask yourself daily what you need before stepping in for others.', 'Practice saying no calmly without guilt.', 'Allow others to care for and support you as well.'],
            ],
            [
                'code' => 'T3', 'color' => '#06B6D4',
                'name_es' => 'Tipo 3 - El Triunfador', 'name_en' => 'Type 3 - The Achiever',
                'short_es' => 'Tipo 3', 'short_en' => 'Type 3',
                'center_es' => 'Emocional', 'center_en' => 'Emotional (Heart)',
                'summary_es' => 'Orientado a objetivos, adaptable y pragmático. Canaliza su energía en lograr metas concretas, superarse y proyectar eficacia.',
                'summary_en' => 'Goal-oriented, adaptable, and pragmatic. Channels energy into hitting concrete milestones, improving, and projecting competence.',
                'motivation_es' => 'Alcanzar el éxito, ser admirable y sentirse valioso por sus logros.',
                'motivation_en' => 'To succeed, be admired, and feel valuable through accomplishments.',
                'strengths_es' => ['Enfoque en resultados', 'Adaptabilidad', 'Motivación'],
                'strengths_en' => ['Results focus', 'Adaptability', 'Drive'],
                'challenges_es' => ['Exceso de trabajo', 'Preocupación excesiva por la imagen externa'],
                'challenges_en' => ['Overworking', 'Excessive concern with external image'],
                'recs_es' => ['Separa tu valor personal de tu productividad diaria.', 'Permítete pausas reales para reconectar con lo que sientes.', 'Comparte tus dudas con personas de confianza sin filtros.'],
                'recs_en' => ['Separate your self-worth from your daily productivity.', 'Allow real pauses to reconnect with how you genuinely feel.', 'Share uncertainties openly with trusted people.'],
            ],
            [
                'code' => 'T4', 'color' => '#A855F7',
                'name_es' => 'Tipo 4 - El Individualista', 'name_en' => 'Type 4 - The Individualist',
                'short_es' => 'Tipo 4', 'short_en' => 'Type 4',
                'center_es' => 'Emocional', 'center_en' => 'Emotional (Heart)',
                'summary_es' => 'Sensible, creativo e introspectivo. Valora la autenticidad, la profundidad emocional y el significado único de cada experiencia.',
                'summary_en' => 'Sensitive, creative, and introspective. Values authenticity, emotional depth, and the unique meaning of every experience.',
                'motivation_es' => 'Encontrar su identidad auténtica y expresarse con originalidad.',
                'motivation_en' => 'To find an authentic identity and express personal uniqueness.',
                'strengths_es' => ['Creatividad', 'Profundidad emocional', 'Autenticidad'],
                'strengths_en' => ['Creativity', 'Emotional depth', 'Authenticity'],
                'challenges_es' => ['Tendencia a la melancolía', 'Compararse con lo que siente que le falta'],
                'challenges_en' => ['Tendency toward melancholy', 'Comparing oneself to what feels missing'],
                'recs_es' => ['Equilibra la introspección con hábitos cotidianos estables.', 'Reconoce lo que ya está presente y funciona en tu vida.', 'Canaliza tu intensidad emocional en proyectos creativos concretos.'],
                'recs_en' => ['Balance introspection with grounding everyday routines.', 'Acknowledge what is already present and working in your life.', 'Channel emotional intensity into tangible creative outlets.'],
            ],
            [
                'code' => 'T5', 'color' => '#2689D8',
                'name_es' => 'Tipo 5 - El Investigador', 'name_en' => 'Type 5 - The Investigator',
                'short_es' => 'Tipo 5', 'short_en' => 'Type 5',
                'center_es' => 'Mental', 'center_en' => 'Mental (Head)',
                'summary_es' => 'Analítico, observador e independiente. Necesita comprender cómo funciona el entorno y resguardar su energía personal y mental.',
                'summary_en' => 'Analytical, observant, and independent. Needs to understand how the world works while conserving personal and mental energy.',
                'motivation_es' => 'Ser competente, autosuficiente y entender el mundo en profundidad.',
                'motivation_en' => 'To be capable, self-sufficient, and deeply understand the world.',
                'strengths_es' => ['Pensamiento crítico', 'Objetividad', 'Curiosidad intelectual'],
                'strengths_en' => ['Critical thinking', 'Objectivity', 'Intellectual curiosity'],
                'challenges_es' => ['Aislamiento emocional', 'Sobreanálisis antes de actuar'],
                'challenges_en' => ['Emotional detachment', 'Overanalyzing before taking action'],
                'recs_es' => ['Da el paso a la acción aunque no tengas el 100% de la información.', 'Comparte tus ideas y sentimientos con tu círculo cercano.', 'Equilibra el tiempo de análisis con experiencias físicas o sociales.'],
                'recs_en' => ['Take action even before having 100% of the information.', 'Share your thoughts and feelings with your close circle.', 'Balance analytical time with physical and social engagement.'],
            ],
            [
                'code' => 'T6', 'color' => '#4F46E5',
                'name_es' => 'Tipo 6 - El Leal', 'name_en' => 'Type 6 - The Loyalist',
                'short_es' => 'Tipo 6', 'short_en' => 'Type 6',
                'center_es' => 'Mental', 'center_en' => 'Mental (Head)',
                'summary_es' => 'Comprometido, previsor y protector. Valora la confianza y la estabilidad, y suele anticipar riesgos para cuidar de sí mismo y su círculo.',
                'summary_en' => 'Committed, cautious, and protective. Values trust and stability, often anticipating risks to safeguard themselves and their circle.',
                'motivation_es' => 'Tener seguridad, apoyo confiable y certeza ante la incertidumbre.',
                'motivation_en' => 'To have security, reliable support, and clarity in the face of uncertainty.',
                'strengths_es' => ['Lealtad', 'Previsión estratégica', 'Sentido comunitario'],
                'strengths_en' => ['Loyalty', 'Strategic foresight', 'Community spirit'],
                'challenges_es' => ['Ansiedad anticipatoria', 'Duda excesiva al decidir'],
                'challenges_en' => ['Anticipatory anxiety', 'Excessive doubt when deciding'],
                'recs_es' => ['Diferencia entre precaución útil y preocupación repetitiva.', 'Confía progresivamente en tu propio criterio al tomar decisiones.', 'Recuerda situaciones pasadas que resolviste con éxito.'],
                'recs_en' => ['Separate useful preparation from repetitive worry.', 'Build trust in your own judgment when making decisions.', 'Recall past challenges you navigated successfully.'],
            ],
            [
                'code' => 'T7', 'color' => '#D99022',
                'name_es' => 'Tipo 7 - El Entusiasta', 'name_en' => 'Type 7 - The Enthusiast',
                'short_es' => 'Tipo 7', 'short_en' => 'Type 7',
                'center_es' => 'Mental', 'center_en' => 'Mental (Head)',
                'summary_es' => 'Espontáneo, optimista y versátil. Busca disfrutar la vida, explorar posibilidades nuevas y mantener el entusiasmo en cada etapa.',
                'summary_en' => 'Spontaneous, optimistic, and versatile. Seeks to enjoy life, explore new possibilities, and stay energized at every stage.',
                'motivation_es' => 'Ser feliz, libre y vivir experiencias variadas y estimulantes.',
                'motivation_en' => 'To be happy, free, and enjoy varied, stimulating experiences.',
                'strengths_es' => ['Optimismo', 'Ingenio', 'Energía expansiva'],
                'strengths_en' => ['Optimism', 'Resourcefulness', 'Expansive energy'],
                'challenges_es' => ['Dispersión', 'Evitar emociones incómodas o el compromiso rígido'],
                'challenges_en' => ['Scattered focus', 'Avoiding uncomfortable emotions or rigid commitments'],
                'recs_es' => ['Elige menos proyectos a la vez para disfrutar la satisfacción de concluirlos.', 'Date espacio para atravesar emociones difíciles sin distraerte de inmediato.', 'Practica la atención plena en lo que estás haciendo ahora.'],
                'recs_en' => ['Focus on fewer projects at once to enjoy seeing them through.', 'Give yourself space to process difficult feelings instead of immediately distracting.', 'Practice staying present with what you are doing right now.'],
            ],
            [
                'code' => 'T8', 'color' => '#DC4C64',
                'name_es' => 'Tipo 8 - El Desafiador', 'name_en' => 'Type 8 - The Challenger',
                'short_es' => 'Tipo 8', 'short_en' => 'Type 8',
                'center_es' => 'Instintivo', 'center_en' => 'Instinctive (Gut)',
                'summary_es' => 'Firme, directo y protector. Posee una gran fuerza interior, defiende con decisión su autonomía y suele liderar con determinación.',
                'summary_en' => 'Strong-willed, direct, and protective. Possesses inner strength, fiercely guards autonomy, and naturally leads with determination.',
                'motivation_es' => 'Mantener el control de su vida, ser fuerte y proteger a los suyos.',
                'motivation_en' => 'To stay in control of one\'s life, be strong, and protect loved ones.',
                'strengths_es' => ['Determinación', 'Franqueza', 'Liderazgo protector'],
                'strengths_en' => ['Determination', 'Directness', 'Protective leadership'],
                'challenges_es' => ['Intolerancia a la vulnerabilidad', 'Exceso de intensidad o confrontación'],
                'challenges_en' => ['Discomfort with vulnerability', 'Excessive intensity or confrontation'],
                'recs_es' => ['Reconoce que mostrar vulnerabilidad también es una forma de valentía.', 'Modula tu intensidad al comunicarte para invitar al diálogo.', 'Delega control en personas confiables sin sentir pérdida de fuerza.'],
                'recs_en' => ['Recognize that showing vulnerability is also a form of courage.', 'Modulate intensity in conversation to invite open dialogue.', 'Delegate trust to reliable people without feeling weakened.'],
            ],
            [
                'code' => 'T9', 'color' => '#16A36A',
                'name_es' => 'Tipo 9 - El Pacificador', 'name_en' => 'Type 9 - The Peacemaker',
                'short_es' => 'Tipo 9', 'short_en' => 'Type 9',
                'center_es' => 'Instintivo', 'center_en' => 'Instinctive (Gut)',
                'summary_es' => 'Sereno, receptivo y conciliador. Busca armonía interior y externa, y tiene una gran capacidad para unir perspectivas distintas.',
                'summary_en' => 'Calm, receptive, and conciliatory. Seeks inner and outer harmony, with a strong gift for bridging different perspectives.',
                'motivation_es' => 'Preservar la paz interior, la estabilidad y el equilibrio con los demás.',
                'motivation_en' => 'To preserve inner peace, stability, and harmony with others.',
                'strengths_es' => ['Mediación', 'Paciencia', 'Aceptación de los demás'],
                'strengths_en' => ['Mediation', 'Patience', 'Acceptance of others'],
                'challenges_es' => ['Postergación', 'Dejar de lado sus propios deseos para evitar conflictos'],
                'challenges_en' => ['Procrastination', 'Neglecting personal desires to avoid conflict'],
                'recs_es' => ['Expresa tus preferencias y prioridades con claridad desde el inicio.', 'Divide las tareas importantes en pasos pequeños para vencer la inercia.', 'Recuerda que un desacuerdo constructivo fortalece los vínculos reales.'],
                'recs_en' => ['Voice your preferences and priorities clearly from the start.', 'Break important tasks into small concrete steps to overcome inertia.', 'Remember that constructive disagreement strengthens genuine relationships.'],
            ],
        ];
    }

    private static function questions(): array
    {
        return [
            // Eneatipo 1 / Type 1
            ['type' => 'T1', 'short' => true,  'es' => 'Siento una fuerte responsabilidad por hacer las cosas de la manera correcta.', 'en' => 'I feel a strong responsibility to do things the right way.'],
            ['type' => 'T1', 'short' => true,  'es' => 'Me cuesta relajarme si noto errores o detalles sin corregir a mi alrededor.', 'en' => 'I find it hard to relax if I notice mistakes or uncorrected details around me.'],
            ['type' => 'T1', 'short' => true,  'es' => 'Soy muy crítico conmigo mismo cuando no cumplo con mis propios estándares.', 'en' => 'I am very critical of myself when I fall short of my own standards.'],
            ['type' => 'T1', 'short' => false, 'es' => 'Creo que las reglas y el orden son fundamentales para que las cosas funcionen bien.', 'en' => 'I believe rules and order are essential for things to function properly.'],
            ['type' => 'T1', 'short' => false, 'es' => 'Me frustra la injusticia o cuando las personas actúan sin compromiso ni ética.', 'en' => 'I get frustrated by injustice or when people act without commitment or ethics.'],
            ['type' => 'T1', 'short' => false, 'es' => 'Suelo reprimir mi enojo para mantener una imagen correcta y controlada.', 'en' => 'I tend to hold back my anger to maintain a proper and controlled image.'],

            // Eneatipo 2 / Type 2
            ['type' => 'T2', 'short' => true,  'es' => 'Me resulta natural detectar lo que los demás necesitan e intentar ayudarlos.', 'en' => 'It comes naturally to me to sense what others need and try to help them.'],
            ['type' => 'T2', 'short' => true,  'es' => 'Me siento especialmente valioso cuando las personas dependen de mi apoyo.', 'en' => 'I feel especially valued when people rely on my support.'],
            ['type' => 'T2', 'short' => true,  'es' => 'A veces me cuesta poner límites o decir que no por miedo a decepcionar.', 'en' => 'Sometimes I struggle to set boundaries or say no for fear of disappointing others.'],
            ['type' => 'T2', 'short' => false, 'es' => 'Suelo priorizar el bienestar de mis seres queridos por encima del mío.', 'en' => 'I tend to prioritize the well-being of my loved ones over my own.'],
            ['type' => 'T2', 'short' => false, 'es' => 'Me duele profundamente cuando siento que no valoran todo lo que hago por otros.', 'en' => 'It hurts deeply when I feel people do not appreciate everything I do for them.'],
            ['type' => 'T2', 'short' => false, 'es' => 'Expreso mi afecto haciendo favores y estando presente en los momentos difíciles.', 'en' => 'I show my affection by doing favors and being present during difficult times.'],

            // Eneatipo 3 / Type 3
            ['type' => 'T3', 'short' => true,  'es' => 'Me motiva profundamente alcanzar metas claras y ser reconocido por mis logros.', 'en' => 'I am deeply motivated by achieving clear goals and being recognized for my accomplishments.'],
            ['type' => 'T3', 'short' => true,  'es' => 'Adapto fácilmente mi imagen y forma de hablar para conectar mejor en cada entorno.', 'en' => 'I easily adapt my image and way of speaking to connect better in any environment.'],
            ['type' => 'T3', 'short' => true,  'es' => 'Me cuesta detenerme a descansar porque siento que pierdo tiempo valioso.', 'en' => 'I find it hard to stop and rest because I feel like I am wasting valuable time.'],
            ['type' => 'T3', 'short' => false, 'es' => 'Mido gran parte de mi éxito personal en función de mis resultados concretos.', 'en' => 'I measure much of my personal success by my concrete results.'],
            ['type' => 'T3', 'short' => false, 'es' => 'En un grupo, suelo tomar la iniciativa para asegurarme de que el objetivo se cumpla.', 'en' => 'In a group, I usually take the initiative to make sure the goal gets accomplished.'],
            ['type' => 'T3', 'short' => false, 'es' => 'Evito mostrar vulnerabilidad o fallas frente a personas que no conozco bien.', 'en' => 'I avoid showing vulnerability or flaws in front of people I do not know well.'],

            // Eneatipo 4 / Type 4
            ['type' => 'T4', 'short' => true,  'es' => 'Siento que vivo mis emociones con una intensidad mayor que la mayoría de las personas.', 'en' => 'I feel that I experience my emotions more intensely than most people.'],
            ['type' => 'T4', 'short' => true,  'es' => 'Es muy importante para mí ser auténtico y no sentirme una persona más del montón.', 'en' => 'It is very important to me to be authentic and not feel like just another person in the crowd.'],
            ['type' => 'T4', 'short' => true,  'es' => 'A menudo me comparo con los demás y siento que me falta algo esencial que otros tienen.', 'en' => 'I often compare myself to others and feel that I am missing something essential that they have.'],
            ['type' => 'T4', 'short' => false, 'es' => 'Me atraen las expresiones artísticas, la belleza y los temas profundos o melancólicos.', 'en' => 'I am drawn to artistic expression, beauty, and deep or melancholic themes.'],
            ['type' => 'T4', 'short' => false, 'es' => 'Suelo reflexionar mucho sobre mi identidad y el sentido personal de lo que vivo.', 'en' => 'I often reflect deeply on my identity and the personal meaning of what I experience.'],
            ['type' => 'T4', 'short' => false, 'es' => 'Me frustra cuando las personas minimizan mis sentimientos o me piden que sea positivo.', 'en' => 'I get frustrated when people minimize my feelings or tell me to just stay positive.'],

            // Eneatipo 5 / Type 5
            ['type' => 'T5', 'short' => true,  'es' => 'Necesito mucho tiempo a solas para pensar, recargar energía y ordenar mis ideas.', 'en' => 'I need plenty of alone time to think, recharge my energy, and organize my thoughts.'],
            ['type' => 'T5', 'short' => true,  'es' => 'Antes de actuar o hablar, prefiero observar y reunir toda la información posible.', 'en' => 'Before acting or speaking, I prefer to observe and gather as much information as possible.'],
            ['type' => 'T5', 'short' => true,  'es' => 'Me siento incómodo cuando las personas me exigen respuestas emocionales rápidas.', 'en' => 'I feel uncomfortable when people demand quick emotional responses from me.'],
            ['type' => 'T5', 'short' => false, 'es' => 'Disfruto profundizar en un tema complejo hasta entender cómo funciona por completo.', 'en' => 'I enjoy diving deep into a complex topic until I fully understand how it works.'],
            ['type' => 'T5', 'short' => false, 'es' => 'Protejo mucho mi privacidad, mi tiempo y mis recursos personales.', 'en' => 'I am very protective of my privacy, my time, and my personal resources.'],
            ['type' => 'T5', 'short' => false, 'es' => 'Suelo confiar más en el análisis racional que en los impulsos emocionales.', 'en' => 'I tend to trust rational analysis more than emotional impulses.'],

            // Eneatipo 6 / Type 6
            ['type' => 'T6', 'short' => true,  'es' => 'Suelo anticipar qué podría salir mal para estar preparado ante cualquier problema.', 'en' => 'I tend to anticipate what could go wrong so I can be prepared for any problem.'],
            ['type' => 'T6', 'short' => true,  'es' => 'La lealtad, la confianza y la seguridad son pilares fundamentales en mi vida.', 'en' => 'Loyalty, trust, and security are fundamental pillars in my life.'],
            ['type' => 'T6', 'short' => true,  'es' => 'Cuando debo tomar una decisión importante, suelo dudar y pedir segundas opiniones.', 'en' => 'When I have to make an important decision, I tend to hesitate and ask for second opinions.'],
            ['type' => 'T6', 'short' => false, 'es' => 'Me cuesta relajarme del todo cuando hay demasiada incertidumbre o falta de reglas claras.', 'en' => 'I struggle to fully relax when there is too much uncertainty or a lack of clear rules.'],
            ['type' => 'T6', 'short' => false, 'es' => 'Suelo cuestionar las intenciones ocultas antes de depositar mi confianza plena.', 'en' => 'I tend to question hidden intentions before placing my full trust in someone.'],
            ['type' => 'T6', 'short' => false, 'es' => 'Una vez que me comprometo con una persona o grupo, soy sumamente fiel y protector.', 'en' => 'Once I commit to a person or group, I am extremely loyal and protective.'],

            // Eneatipo 7 / Type 7
            ['type' => 'T7', 'short' => true,  'es' => 'Me entusiasma tener múltiples planes abiertos y probar experiencias nuevas.', 'en' => 'I get excited about keeping multiple plans open and trying new experiences.'],
            ['type' => 'T7', 'short' => true,  'es' => 'Suelo buscar el lado positivo de las cosas para no quedarme atrapado en el malestar.', 'en' => 'I usually look for the bright side of things so I do not get stuck in discomfort.'],
            ['type' => 'T7', 'short' => true,  'es' => 'La rutina y la sensación de estar limitado me aburren o me agobian con rapidez.', 'en' => 'Routine and feeling restricted quickly bore or overwhelm me.'],
            ['type' => 'T7', 'short' => false, 'es' => 'A menudo empiezo proyectos con gran energía pero me cuesta mantener el foco hasta el final.', 'en' => 'I often start projects with high energy but struggle to stay focused until the end.'],
            ['type' => 'T7', 'short' => false, 'es' => 'Me cuesta quedarme en silencio con el dolor o el aburrimiento; prefiero distraerme.', 'en' => 'I find it hard to sit quietly with pain or boredom; I prefer to distract myself.'],
            ['type' => 'T7', 'short' => false, 'es' => 'Las personas suelen verme como alguien optimista, ingenioso y lleno de energía.', 'en' => 'People usually see me as optimistic, witty, and full of energy.'],

            // Eneatipo 8 / Type 8
            ['type' => 'T8', 'short' => true,  'es' => 'Me resulta natural tomar el control cuando nadie más se anima a decidir.', 'en' => 'It comes naturally to me to take control when no one else steps up to decide.'],
            ['type' => 'T8', 'short' => true,  'es' => 'Prefiero ser frontal y decir las cosas sin rodeos, aunque pueda generar tensión.', 'en' => 'I prefer to be direct and speak bluntly, even if it might create tension.'],
            ['type' => 'T8', 'short' => true,  'es' => 'Me cuesta mucho aceptar que otros intenten controlarme o decirme qué hacer.', 'en' => 'I have a very hard time accepting others trying to control me or tell me what to do.'],
            ['type' => 'T8', 'short' => false, 'es' => 'Siento un fuerte impulso de defender a quienes percibo en desventaja o injusticia.', 'en' => 'I feel a strong urge to stand up for those I see at a disadvantage or facing injustice.'],
            ['type' => 'T8', 'short' => false, 'es' => 'Veo el conflicto como algo directo y a veces necesario para resolver problemas.', 'en' => 'I view conflict as something direct and sometimes necessary to resolve issues.'],
            ['type' => 'T8', 'short' => false, 'es' => 'Me incomoda mostrar debilidad; prefiero proyectar fortaleza y autosuficiencia.', 'en' => 'I am uncomfortable showing weakness; I prefer to project strength and self-sufficiency.'],

            // Eneatipo 9 / Type 9
            ['type' => 'T9', 'short' => true,  'es' => 'Evito los conflictos y discusiones siempre que sea posible para mantener la paz.', 'en' => 'I avoid conflicts and arguments whenever possible in order to keep the peace.'],
            ['type' => 'T9', 'short' => true,  'es' => 'Me resulta fácil entender y validar distintos puntos de vista en una misma situación.', 'en' => 'I find it easy to understand and validate different points of view in the same situation.'],
            ['type' => 'T9', 'short' => true,  'es' => 'A veces me cuesta saber qué quiero realmente porque me adapto a lo que otros deciden.', 'en' => 'Sometimes I struggle to know what I truly want because I adapt to what others decide.'],
            ['type' => 'T9', 'short' => false, 'es' => 'Suelo postergar tareas importantes o distraerme con actividades tranquilas.', 'en' => 'I tend to put off important tasks or distract myself with calm, low-effort activities.'],
            ['type' => 'T9', 'short' => false, 'es' => 'Me gusta la estabilidad, la calma y un ambiente armonioso en mi día a día.', 'en' => 'I appreciate stability, calm, and a harmonious environment in my daily life.'],
            ['type' => 'T9', 'short' => false, 'es' => 'En lugar de enojarme abiertamente, tiendo a guardar silencio o desconectarme.', 'en' => 'Instead of getting openly angry, I tend to go quiet or emotionally disconnect.'],
        ];
    }
}

