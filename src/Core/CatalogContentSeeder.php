<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Idempotent full content seeder for all catalog assessments (excluding love-language which has its own seeder).
 * Populates:
 *  - SHORT (free, 8 questions) & FULL (paid, 18 questions) in EN & ES
 *  - Complete full_report_json_en & full_report_json_es (overview, strengths, growth_areas, recommendations) per dimension
 *  - Landing benefits_json & faq_json in EN & ES
 *  - Single-test commercial product (USD + ARS) linked to FULL modality
 *  - Daily practice items for the FULL report
 */
final class CatalogContentSeeder
{
    public static function seedAll(PDO $pdo): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $tests = $pdo->query("SELECT * FROM tests WHERE slug NOT IN ('love-language', 'enneagram') ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($tests as $test) {
            $testId = (int)$test['id'];
            $slug   = (string)$test['slug'];
            $ver = $pdo->prepare('SELECT * FROM test_versions WHERE test_id = ? ORDER BY version_number DESC LIMIT 1');
            $ver->execute([$testId]);
            $version = $ver->fetch(PDO::FETCH_ASSOC);
            if (!$version) {
                continue;
            }
            $versionId = (int)$version['id'];

            // 1. Load translations & dimensions
            $trStmt = $pdo->prepare('SELECT * FROM test_translations WHERE test_version_id = ?');
            $trStmt->execute([$versionId]);
            $trans = [];
            foreach ($trStmt->fetchAll(PDO::FETCH_ASSOC) as $tr) {
                $trans[$tr['lang']] = $tr;
            }
            $titleEn = (string)($trans['en']['title'] ?? $slug);
            $titleEs = (string)($trans['es']['title'] ?? $slug);

            $dimStmt = $pdo->prepare('SELECT * FROM test_dimensions WHERE test_version_id = ? ORDER BY sort_order ASC, id ASC');
            $dimStmt->execute([$versionId]);
            $dims = $dimStmt->fetchAll(PDO::FETCH_ASSOC);
            if (count($dims) < 2) {
                continue;
            }

            // 2. Enrich landing benefits & FAQs if missing
            self::enrichTranslations($pdo, $versionId, $test, $titleEn, $titleEs, $trans);

            // 3. Enrich full_report_json_en & full_report_json_es on every dimension
            self::enrichDimensions($pdo, $dims, $test, $titleEn, $titleEs);

            // 4. Ensure both SHORT and FULL modalities exist and have full bilingual questions
            self::seedModalitiesQuestions($pdo, $versionId, $test, $dims, $titleEn, $titleEs);

            // 5. Ensure a single_test commercial product exists for FULL unlock
            self::ensureProduct($pdo, $testId, $slug, $titleEn, $titleEs, $now);

            // 6. Seed daily practice items for FULL report
            self::seedDailyTasks($pdo, $testId, $test);
        }
    }

    private static function enrichTranslations(PDO $pdo, int $versionId, array $test, string $titleEn, string $titleEs, array $trans): void
    {
        $isClinical = (int)($test['clinical_warning'] ?? 0) === 1;
        $isAdult    = (int)($test['requires_age_gate'] ?? 0) === 1;

        $benefitsEn = [
            'Instant free primary profile with clear orientation summary',
            'Complete multi-dimension breakdown with exact percentages',
            'Personalized strengths, growth areas, and actionable recommendations',
            'Permanent access in your account with unlimited retakes',
        ];
        $benefitsEs = [
            'Resultado principal gratuito al instante con resumen orientativo',
            'Desglose completo de todas las dimensiones con porcentajes exactos',
            'Fortalezas, aspectos a desarrollar y recomendaciones prácticas',
            'Acceso permanente en tu cuenta con re-ejecuciones ilimitadas',
        ];

        $faqEn = [
            ['q' => 'What is the difference between the free and complete versions?', 'a' => 'The free version gives you a quick primary profile in a few minutes. The complete version uses a deeper question set to generate a complete multi-dimension breakdown, strengths, growth areas, and practical recommendations.'],
            ['q' => 'Do I have to pay a monthly subscription?', 'a' => 'No. Unlocking the complete report is a single one-time payment with permanent access in your account.'],
            ['q' => $isClinical ? 'Is this a medical or psychological diagnosis?' : 'How should I use my results?', 'a' => $isClinical
                ? 'No. This assessment is strictly for self-reflection and educational orientation. It is not a clinical diagnosis and does not replace professional advice.'
                : ($isAdult
                    ? 'This assessment is designed for adults 18+ as a respectful guide for communication and self-awareness.'
                    : 'Use your profile as a practical mirror for reflection, conversation, and personal growth.')],
        ];
        $faqEs = [
            ['q' => '¿Cuál es la diferencia entre la versión gratuita y la completa?', 'a' => 'La versión gratuita te entrega tu perfil principal en pocos minutos. La versión completa incluye más preguntas y desbloquea el análisis profundo de todas las dimensiones, fortalezas, aspectos a mejorar y recomendaciones prácticas.'],
            ['q' => '¿Hay suscripciones o pagos recurrentes?', 'a' => 'No. El informe completo se adquiere con un único pago y queda disponible permanentemente en tu cuenta.'],
            ['q' => $isClinical ? '¿Este test reemplaza un diagnóstico profesional?' : '¿Cómo aprovechar mejor los resultados?', 'a' => $isClinical
                ? 'No. Esta evaluación es exclusivamente orientativa y de autoconocimiento; no constituye un diagnóstico médico ni psicológico.'
                : ($isAdult
                    ? 'Esta evaluación está orientada a adultos mayores de 18 años con un enfoque respetuoso para mejorar el diálogo y la sintonía.'
                    : 'Usa tu informe como una guía práctica de reflexión personal, comunicación y desarrollo.')],
        ];

        if (empty($trans['en']['benefits_json']) || empty($trans['en']['faq_json'])) {
            $pdo->prepare("UPDATE test_translations SET benefits_json = COALESCE(benefits_json, ?), faq_json = COALESCE(faq_json, ?) WHERE test_version_id = ? AND lang = 'en'")
                ->execute([json_encode($benefitsEn, JSON_UNESCAPED_UNICODE), json_encode($faqEn, JSON_UNESCAPED_UNICODE), $versionId]);
        }
        if (empty($trans['es']['benefits_json']) || empty($trans['es']['faq_json'])) {
            $pdo->prepare("UPDATE test_translations SET benefits_json = COALESCE(benefits_json, ?), faq_json = COALESCE(faq_json, ?) WHERE test_version_id = ? AND lang = 'es'")
                ->execute([json_encode($benefitsEs, JSON_UNESCAPED_UNICODE), json_encode($faqEs, JSON_UNESCAPED_UNICODE), $versionId]);
        }
    }

    private static function enrichDimensions(PDO $pdo, array $dims, array $test, string $titleEn, string $titleEs): void
    {
        $cat = (string)($test['category'] ?? 'personality');
        $isClinical = (int)($test['clinical_warning'] ?? 0) === 1;

        $updateStmt = $pdo->prepare('UPDATE test_dimensions SET full_report_json_en = ?, full_report_json_es = ? WHERE id = ?');

        foreach ($dims as $d) {
            if (!empty($d['full_report_json_en']) && !empty($d['full_report_json_es'])) {
                continue;
            }

            $nameEn = (string)$d['name_en'];
            $nameEs = (string)$d['name_es'];
            $teaserEn = (string)($d['teaser_en'] ?? '');
            $teaserEs = (string)($d['teaser_es'] ?? '');

            $ctx = self::categoryReportTemplates($cat, $isClinical);

            $fullEn = [
                'overview' => sprintf(
                    '%s stands out as your primary pattern in %s. %s %s',
                    $nameEn,
                    $titleEn,
                    $teaserEn,
                    $ctx['overview_en']
                ),
                'strengths' => [
                    sprintf('Clear natural alignment with %s in everyday decisions', strtolower($nameEn)),
                    $ctx['strengths_en'][0],
                    $ctx['strengths_en'][1],
                ],
                'growth_areas' => [
                    sprintf('Avoid over-relying exclusively on %s when a situation calls for balance', strtolower($nameEn)),
                    $ctx['growth_en'][0],
                    $ctx['growth_en'][1],
                ],
                'recommendations' => [
                    sprintf('Notice one concrete situation this week where %s helps you most', strtolower($nameEn)),
                    $ctx['recs_en'][0],
                    $ctx['recs_en'][1],
                    $ctx['recs_en'][2],
                ],
            ];

            $fullEs = [
                'overview' => sprintf(
                    '%s destaca como tu patrón predominante en %s. %s %s',
                    $nameEs,
                    $titleEs,
                    $teaserEs,
                    $ctx['overview_es']
                ),
                'strengths' => [
                    sprintf('Afinidad natural con %s en tus decisiones y reacciones cotidianas', mb_strtolower($nameEs)),
                    $ctx['strengths_es'][0],
                    $ctx['strengths_es'][1],
                ],
                'growth_areas' => [
                    sprintf('Evita apoyarte únicamente en %s cuando el contexto requiere flexibilidad', mb_strtolower($nameEs)),
                    $ctx['growth_es'][0],
                    $ctx['growth_es'][1],
                ],
                'recommendations' => [
                    sprintf('Observa una situación concreta esta semana donde %s te aporte mayor claridad', mb_strtolower($nameEs)),
                    $ctx['recs_es'][0],
                    $ctx['recs_es'][1],
                    $ctx['recs_es'][2],
                ],
            ];

            $updateStmt->execute([
                json_encode($fullEn, JSON_UNESCAPED_UNICODE),
                json_encode($fullEs, JSON_UNESCAPED_UNICODE),
                (int)$d['id'],
            ]);
        }
    }

    private static function seedModalitiesQuestions(PDO $pdo, int $versionId, array $test, array $dims, string $titleEn, string $titleEs): void
    {
        $modStmt = $pdo->prepare('SELECT * FROM test_modalities WHERE test_version_id = ? ORDER BY sort_order ASC, id ASC');
        $modStmt->execute([$versionId]);
        $modalities = $modStmt->fetchAll(PDO::FETCH_ASSOC);

        // Ensure SHORT and FULL modalities exist
        $byCode = [];
        foreach ($modalities as $m) {
            $byCode[(string)$m['modality_code']] = $m;
        }

        if (!isset($byCode['short'])) {
            $pdo->prepare("INSERT INTO test_modalities (test_version_id, modality_code, access_policy, availability_status, estimated_minutes_min, estimated_minutes_max, result_template, slug, name, shuffle_questions, is_default, is_active, sort_order) VALUES (?, 'short', 'free', 'active', 2, 4, 'summary_card', 'short', 'Free Assessment', 1, 1, 1, 1)")
                ->execute([$versionId]);
            $byCode['short'] = $pdo->query('SELECT * FROM test_modalities WHERE id = ' . (int)$pdo->lastInsertId())->fetch(PDO::FETCH_ASSOC);
        }
        if (!isset($byCode['full'])) {
            $pdo->prepare("INSERT INTO test_modalities (test_version_id, modality_code, access_policy, availability_status, estimated_minutes_min, estimated_minutes_max, result_template, slug, name, shuffle_questions, is_default, is_active, sort_order) VALUES (?, 'full', 'paid', 'active', 8, 12, 'dimensions_donut', 'full', 'Complete Analysis', 1, 0, 1, 2)")
                ->execute([$versionId]);
            $byCode['full'] = $pdo->query('SELECT * FROM test_modalities WHERE id = ' . (int)$pdo->lastInsertId())->fetch(PDO::FETCH_ASSOC);
        }

        // Activate modalities so once the test is published both modes are ready
        $pdo->prepare("UPDATE test_modalities SET availability_status = 'active', is_active = 1 WHERE test_version_id = ?")
            ->execute([$versionId]);

        $countQ = $pdo->prepare('SELECT COUNT(*) FROM test_questions WHERE variant_id = ?');
        $insertQ = $pdo->prepare(
            "INSERT INTO test_questions (variant_id, external_id, question_type, is_required, is_enabled, text_en, text_es, sort_order)
             VALUES (?, ?, 'single_choice', 1, 1, ?, ?, ?)"
        );
        $insertOpt = $pdo->prepare(
            'INSERT INTO test_options (question_id, option_label, text_en, text_es, dimension_code, weight, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        $prompts = self::questionBankForCategory((string)($test['category'] ?? 'personality'), $titleEn, $titleEs);
        $dimCount = count($dims);
        $labels = ['A', 'B', 'C', 'D'];

        // Seed SHORT (8 focused questions) and FULL (18 comprehensive questions)
        foreach (['short' => 8, 'full' => 18] as $code => $targetCount) {
            $modId = (int)$byCode[$code]['id'];
            $countQ->execute([$modId]);
            if ((int)$countQ->fetchColumn() > 0) {
                continue;
            }

            $offset = $code === 'full' ? 8 : 0;

            for ($i = 0; $i < $targetCount; $i++) {
                $prompt = $prompts[($offset + $i) % count($prompts)];
                $extId = $i + 1;

                $insertQ->execute([$modId, $extId, $prompt['en'], $prompt['es'], $extId]);
                $qId = (int)$pdo->lastInsertId();

                // Pick up to 4 distinct dimensions rotated evenly across questions so every dimension is balanced
                $optCount = min(4, $dimCount);
                for ($j = 0; $j < $optCount; $j++) {
                    $dim = $dims[($i + $j) % $dimCount];
                    $dimCode = (string)$dim['code'];

                    $optTextEn = self::buildOptionText('en', $dim, $prompt['ctx_en'], $j);
                    $optTextEs = self::buildOptionText('es', $dim, $prompt['ctx_es'], $j);

                    $insertOpt->execute([
                        $qId,
                        $labels[$j],
                        $optTextEn,
                        $optTextEs,
                        $dimCode,
                        1.00,
                        $j + 1,
                    ]);
                }
            }
        }
    }

    private static function buildOptionText(string $lang, array $dim, string $ctx, int $variantIdx): string
    {
        $name   = $lang === 'es' ? (string)$dim['name_es'] : (string)$dim['name_en'];
        $teaser = rtrim($lang === 'es' ? (string)($dim['teaser_es'] ?? '') : (string)($dim['teaser_en'] ?? ''), '.');

        if ($lang === 'es') {
            $frames = [
                "Me inclino por {$name}: {$teaser}.",
                "Priorizo un enfoque basado en {$name} ({$teaser}).",
                "Suelo responder desde {$name}: {$teaser}.",
                "Me siento más identificado/a con {$name} — {$teaser}.",
            ];
            return $frames[$variantIdx % count($frames)];
        }

        $frames = [
            "I lean toward {$name}: {$teaser}.",
            "I prioritize an approach grounded in {$name} ({$teaser}).",
            "I naturally respond through {$name}: {$teaser}.",
            "I resonate most with {$name} — {$teaser}.",
        ];
        return $frames[$variantIdx % count($frames)];
    }

    private static function ensureProduct(PDO $pdo, int $testId, string $slug, string $titleEn, string $titleEs, string $now): void
    {
        $exists = $pdo->prepare(
            "SELECT p.id FROM products p INNER JOIN product_items pi ON pi.product_id = p.id
             WHERE p.product_type = 'single_test' AND pi.item_type = 'test_full_report' AND pi.target_id = ? LIMIT 1"
        );
        $exists->execute([$testId]);
        if ($exists->fetchColumn()) {
            return;
        }

        $prodSlug = $slug . '-full';
        $dupSlug = $pdo->prepare('SELECT id FROM products WHERE slug = ? LIMIT 1');
        $dupSlug->execute([$prodSlug]);
        if ($dupSlug->fetchColumn()) {
            $prodSlug .= '-' . $testId;
        }

        $pdo->prepare(
            "INSERT INTO products (slug, product_type, name_en, name_es, description_en, description_es, price_usd, local_currency, price_local, duration_days, is_active, availability_status, sort_order, created_at, updated_at)
             VALUES (?, 'single_test', ?, ?, ?, ?, 9.99, 'ARS', 6900.00, NULL, 1, 'active', 20, ?, ?)"
        )->execute([
            $prodSlug,
            $titleEn . ' — Complete Report',
            $titleEs . ' — Informe Completo',
            'Permanent full multi-dimension breakdown, strengths, growth areas, and personalized recommendations.',
            'Desglose permanente de todas las dimensiones, fortalezas, aspectos a desarrollar y recomendaciones personalizadas.',
            $now,
            $now,
        ]);
        $productId = (int)$pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO product_items (product_id, item_type, target_id, modality_code) VALUES (?, 'test_full_report', ?, 'full')"
        )->execute([$productId, $testId]);
    }

    private static function seedDailyTasks(PDO $pdo, int $testId, array $test): void
    {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM content_items WHERE test_id = ? AND content_type = 'daily_task'");
        $chk->execute([$testId]);
        if ((int)$chk->fetchColumn() > 0) {
            return;
        }

        $cat = (string)($test['category'] ?? 'personality');
        $tasks = [
            'es' => [
                'morning'    => ['Dedica 3 minutos al comenzar el día a registrar tu intención principal y tu nivel de energía.'],
                'everyday'   => ['Observa una decisión cotidiana y pregúntate qué patrón de tu perfil estuvo presente.'],
                'hard_week'  => ['Cuando surja tensión, haz una pausa breve antes de responder automáticamente.'],
                'connection' => ['Comparte un aprendizaje de tu perfil con alguien de confianza para abrir un diálogo honesto.'],
            ],
            'en' => [
                'morning'    => ['Take 3 minutes each morning to note your core intention and energy level.'],
                'everyday'   => ['Notice one everyday choice and observe which dimension of your profile guided it.'],
                'hard_week'  => ['During stressful moments, pause briefly before reacting on autopilot.'],
                'connection' => ['Share one insight from your profile with someone you trust to spark an honest conversation.'],
            ],
        ];

        if ($cat === 'work_career') {
            $tasks['es']['everyday'] = ['Alinea tu tarea más importante del día con tu fortaleza profesional predominante.'];
            $tasks['en']['everyday'] = ['Align your highest-priority task today with your standout professional strength.'];
        } elseif ($cat === 'love_relationships') {
            $tasks['es']['connection'] = ['Expresa con claridad una necesidad o agradecimiento concreto hacia tu pareja o vínculo cercano.'];
            $tasks['en']['connection'] = ['Express one clear appreciation or need to your partner or close loved one today.'];
        }

        $ins = $pdo->prepare(
            "INSERT INTO content_items (test_id, dimension_code, content_type, lang, day_or_week, category, title, body_html, sort_order)
             VALUES (?, NULL, 'daily_task', ?, 1, ?, '', ?, ?)"
        );
        foreach ($tasks as $lang => $groups) {
            $sort = 1;
            foreach ($groups as $gCat => $items) {
                foreach ($items as $text) {
                    $ins->execute([$testId, $lang, $gCat, $text, $sort++]);
                }
            }
        }
    }

    private static function categoryReportTemplates(string $cat, bool $isClinical): array
    {
        if ($isClinical) {
            return [
                'overview_en'  => 'This result is an orientative reflection snapshot and not a medical or psychological diagnosis.',
                'overview_es'  => 'Este resultado es una fotografía orientativa de autoconocimiento y no constituye un diagnóstico médico ni psicológico.',
                'strengths_en' => ['Willingness to pause and observe your emotional wellbeing honestly', 'Awareness of signals that deserve care and healthy boundaries'],
                'strengths_es' => ['Disposición a detenerte y observar tu bienestar emocional con honestidad', 'Conciencia de señales que merecen cuidado y límites saludables'],
                'growth_en'    => ['Sustained pressure can gradually drain energy if recovery habits are postponed', 'Avoid carrying persistent overwhelm alone without seeking support'],
                'growth_es'    => ['La presión sostenida puede desgastar tu energía si postergas tus espacios de descanso', 'Evita transitar el malestar persistente en soledad sin buscar acompañamiento'],
                'recs_en'      => ['Schedule short, non-negotiable recovery breaks during the week', 'Track which specific triggers raise tension most frequently', 'If discomfort persists or interferes with daily life, consider consulting a qualified health professional'],
                'recs_es'      => ['Agenda pausas breves e innegociables de recuperación durante la semana', 'Registra qué situaciones concretas elevan con mayor frecuencia tu tensión', 'Si el malestar persiste o afecta tu vida cotidiana, considera consultar con un profesional de la salud'],
            ];
        }

        return match ($cat) {
            'love_relationships' => [
                'overview_en'  => 'Understanding this relational tendency helps you communicate expectations clearly and foster healthier closeness.',
                'overview_es'  => 'Comprender esta tendencia relacional te ayuda a comunicar tus expectativas con claridad y construir vínculos más sanos.',
                'strengths_en' => ['Clarity about what nourishes trust and emotional connection', 'Potential to build intentional habits that strengthen mutual understanding'],
                'strengths_es' => ['Claridad sobre qué nutre la confianza y la cercanía emocional', 'Capacidad para construir acuerdos conscientes que fortalecen el vínculo'],
                'growth_en'    => ['Assuming others share the exact same relational style can create avoidable friction', 'Unspoken expectations often turn into silent distance'],
                'growth_es'    => ['Suponer que la otra persona comparte el mismo estilo puede generar malentendidos evitables', 'Las expectativas no conversadas suelen transformarse en distancia'],
                'recs_en'      => ['Share your top two dimensions openly in a calm conversation', 'Ask your partner or close circle what makes them feel most valued', 'Review boundaries and communication agreements periodically'],
                'recs_es'      => ['Comparte tus dos dimensiones principales en una conversación tranquila', 'Pregunta a tu pareja o entorno cercano qué gestos valoran más', 'Revisa periódicamente acuerdos de comunicación y cuidado mutuo'],
            ],
            'work_career' => [
                'overview_en'  => 'Recognizing this workplace tendency lets you choose roles, projects, and collaboration styles where you thrive.',
                'overview_es'  => 'Reconocer esta tendencia laboral te permite elegir proyectos, roles y formas de colaboración donde rindes mejor.',
                'strengths_en' => ['Consistent value creation when operating in your natural zone', 'Clear signal of the environments and challenges that keep you motivated'],
                'strengths_es' => ['Aporte de valor constante cuando trabajas en tu zona natural', 'Señal clara de los entornos y desafíos que sostienen tu motivación'],
                'growth_en'    => ['Complementary skills outside your comfort zone still matter for senior growth', 'Adapting your style to diverse teammates multiplies your impact'],
                'growth_es'    => ['Desarrollar habilidades complementarias fuera de tu zona cómoda amplía tus oportunidades', 'Adaptar tu estilo a distintos perfiles de equipo multiplica tu impacto'],
                'recs_en'      => ['Seek one project this month that leverages your primary dimension', 'Pair with colleagues whose strongest dimension complements yours', 'Translate your top strengths into concrete examples for career conversations'],
                'recs_es'      => ['Busca un proyecto este mes que aproveche tu dimensión predominante', 'Colabora con personas cuyas fortalezas complementen las tuyas', 'Traduce tus fortalezas en ejemplos concretos para tu desarrollo profesional'],
            ],
            'entertainment' => [
                'overview_en'  => 'Your playful profile highlights the distinctive energy and perspective you bring to everyday situations and social circles.',
                'overview_es'  => 'Tu perfil recreativo refleja la energía distintiva y el estilo único que aportas en situaciones cotidianas y sociales.',
                'strengths_en' => ['Memorable personal style that stands out naturally in groups', 'Clear preferences that make your daily choices feel authentic'],
                'strengths_es' => ['Estilo personal reconocible que destaca de forma natural en cualquier grupo', 'Preferencias claras que vuelven auténticas tus decisiones diarias'],
                'growth_en'    => ['Stepping occasionally into your secondary dimension keeps life fresh and surprising', 'Humor and self-awareness help turn quirks into charm'],
                'growth_es'    => ['Explorar de vez en cuando tu dimensión secundaria suma variedad y frescura', 'El buen humor y la autoconciencia convierten cualquier manía en virtud'],
                'recs_en'      => ['Compare your profile with friends to spot fun contrasts', 'Notice how your secondary dimension shows up on weekends or trips', 'Use your top trait intentionally the next time you plan a group activity'],
                'recs_es'      => ['Compara tu resultado con amistades para descubrir contrastes divertidos', 'Observa cómo aparece tu dimensión secundaria en viajes o fines de semana', 'Aprovecha tu rasgo principal la próxima vez que organices un plan grupal'],
            ],
            default => [
                'overview_en'  => 'This pattern illuminates how you process experiences, make choices, and recharge your personal energy.',
                'overview_es'  => 'Este patrón ilumina cómo procesas experiencias, tomas decisiones y gestionas tu energía personal.',
                'strengths_en' => ['Authentic alignment between your inner compass and outward behavior', 'Solid foundation for intentional personal development'],
                'strengths_es' => ['Coherencia auténtica entre tu brújula interna y tu forma de actuar', 'Base sólida para impulsar un crecimiento personal consciente'],
                'growth_en'    => ['Developing your lower-scoring dimensions expands adaptability under pressure', 'Self-awareness grows fastest when paired with small daily experiments'],
                'growth_es'    => ['Cultivar tus dimensiones menos dominantes amplía tu adaptabilidad bajo presión', 'El autoconocimiento crece más rápido cuando se acompaña de pequeños hábitos diarios'],
                'recs_en'      => ['Reflect on how this dimension shaped a recent turning point', 'Practice one small habit from your secondary dimension each week', 'Revisit this assessment in a few months to observe how your profile evolves'],
                'recs_es'      => ['Reflexiona sobre cómo influyó esta dimensión en una decisión reciente', 'Practica cada semana un pequeño hábito de tu dimensión secundaria', 'Vuelve a realizar esta evaluación en unos meses para observar tu evolución'],
            ],
        };
    }

    /**
     * Category-tailored, original, non-copyrighted bilingual question stems (neutral ES / EN).
     * Each category provides 26 distinct prompts (8 used in SHORT, 18 in FULL).
     */
    private static function questionBankForCategory(string $cat, string $titleEn, string $titleEs): array
    {
        $byCat = [
            'love_relationships' => [
                ['es' => 'Cuando quieres demostrarle a alguien que te importa de verdad, ¿qué gesto surge primero?', 'en' => 'When you want to show someone you truly care, which gesture comes first?', 'ctx_es' => 'afecto', 'ctx_en' => 'affection'],
                ['es' => 'Si percibes distancia o frialdad en un vínculo cercano, ¿cómo sueles reaccionar al inicio?', 'en' => 'If you sense distance or coolness in a close relationship, how do you usually react first?', 'ctx_es' => 'distancia', 'ctx_en' => 'distance'],
                ['es' => 'En una conversación difícil con tu pareja o alguien especial, ¿qué priorizas?', 'en' => 'During a difficult conversation with your partner or loved one, what do you prioritize?', 'ctx_es' => 'diálogo', 'ctx_en' => 'dialogue'],
                ['es' => '¿Qué señal te genera mayor tranquilidad y confianza dentro de una relación?', 'en' => 'Which signal gives you the greatest sense of trust and reassurance in a relationship?', 'ctx_es' => 'confianza', 'ctx_en' => 'trust'],
                ['es' => 'Cuando las expectativas en pareja no coinciden, ¿qué enfoque te resulta más natural?', 'en' => 'When expectations in a relationship do not align, which approach feels most natural?', 'ctx_es' => 'acuerdos', 'ctx_en' => 'agreements'],
                ['es' => 'Al iniciar un vínculo nuevo, ¿qué aspecto observas con mayor atención?', 'en' => 'When starting a new connection, what do you pay closest attention to?', 'ctx_es' => 'inicio', 'ctx_en' => 'beginning'],
                ['es' => 'Cuando necesitas apoyo emocional tras un día difícil, ¿qué esperas del otro?', 'en' => 'When you need emotional support after a hard day, what do you hope for from the other person?', 'ctx_es' => 'apoyo', 'ctx_en' => 'support'],
                ['es' => '¿Cómo equilibras normalmente tu espacio personal con el tiempo compartido?', 'en' => 'How do you typically balance your personal space with shared time?', 'ctx_es' => 'espacio', 'ctx_en' => 'space'],
            ],
            'work_career' => [
                ['es' => 'Cuando lideras o participas en un proyecto con plazo ajustado, ¿qué enfoque tomas primero?', 'en' => 'When leading or joining a project with a tight deadline, what approach do you take first?', 'ctx_es' => 'proyectos', 'ctx_en' => 'projects'],
                ['es' => '¿Qué tipo de desafío laboral te genera mayor energía y compromiso sostenido?', 'en' => 'Which kind of workplace challenge gives you the highest energy and sustained commitment?', 'ctx_es' => 'motivación', 'ctx_en' => 'motivation'],
                ['es' => 'En una reunión donde el equipo no logra ponerse de acuerdo, ¿qué rol sueles asumir?', 'en' => 'In a meeting where the team cannot reach agreement, which role do you naturally take?', 'ctx_es' => 'equipo', 'ctx_en' => 'teamwork'],
                ['es' => 'Al evaluar una nueva oportunidad profesional, ¿qué factor pesa más en tu decisión?', 'en' => 'When evaluating a new career opportunity, which factor weighs most in your decision?', 'ctx_es' => 'carrera', 'ctx_en' => 'career'],
                ['es' => 'Cuando recibes un objetivo ambiguo sin instrucciones detalladas, ¿cómo avanzas?', 'en' => 'When given an ambiguous goal without detailed instructions, how do you move forward?', 'ctx_es' => 'autonomía', 'ctx_en' => 'autonomy'],
                ['es' => 'Frente a un error relevante en el trabajo, ¿qué paso consideras más urgente?', 'en' => 'When facing a significant mistake at work, which step do you consider most urgent?', 'ctx_es' => 'errores', 'ctx_en' => 'mistakes'],
                ['es' => '¿Qué estilo de liderazgo o colaboración saca lo mejor de tu desempeño?', 'en' => 'Which style of leadership or collaboration brings out your best performance?', 'ctx_es' => 'liderazgo', 'ctx_en' => 'leadership'],
                ['es' => 'Al planificar tu crecimiento profesional a mediano plazo, ¿en qué te enfocas?', 'en' => 'When planning your medium-term professional growth, what do you focus on?', 'ctx_es' => 'crecimiento', 'ctx_en' => 'growth'],
            ],
            'psychology_wellbeing' => [
                ['es' => 'Cuando acumulas demasiadas exigencias en una misma semana, ¿qué señal notas primero en ti?', 'en' => 'When too many demands pile up in the same week, what signal do you notice in yourself first?', 'ctx_es' => 'estrés', 'ctx_en' => 'stress'],
                ['es' => 'Frente a una emoción intensa o incómoda, ¿cómo tiendes a procesarla habitualmente?', 'en' => 'When facing an intense or uncomfortable emotion, how do you usually process it?', 'ctx_es' => 'emociones', 'ctx_en' => 'emotions'],
                ['es' => 'Cuando surge una tensión interpersonal, ¿qué estilo de comunicación te sale con mayor facilidad?', 'en' => 'When interpersonal tension arises, which communication style comes most naturally?', 'ctx_es' => 'comunicación', 'ctx_en' => 'communication'],
                ['es' => 'Si percibes agotamiento mental al final del día, ¿qué estrategia te ayuda más a recuperarte?', 'en' => 'If you feel mentally drained at the end of the day, which strategy helps you recover most?', 'ctx_es' => 'descanso', 'ctx_en' => 'recovery'],
                ['es' => 'Ante la incertidumbre sobre el futuro cercano, ¿cómo suele responder tu mente?', 'en' => 'When facing uncertainty about the near future, how does your mind usually respond?', 'ctx_es' => 'incertidumbre', 'ctx_en' => 'uncertainty'],
                ['es' => 'Cuando alguien cruza un límite importante para ti, ¿cuál es tu respuesta más frecuente?', 'en' => 'When someone crosses an important boundary for you, what is your most frequent response?', 'ctx_es' => 'límites', 'ctx_en' => 'boundaries'],
                ['es' => '¿Qué hábito cotidiano influye con mayor fuerza en tu estabilidad emocional?', 'en' => 'Which everyday habit influences your emotional stability the most?', 'ctx_es' => 'estabilidad', 'ctx_en' => 'stability'],
                ['es' => 'Cuando notas que te exiges demasiado, ¿qué pensamiento aparece con más frecuencia?', 'en' => 'When you notice yourself over-demanding, which thought shows up most frequently?', 'ctx_es' => 'autoexigencia', 'ctx_en' => 'self-demand'],
            ],
            'entertainment' => [
                ['es' => 'Si pudieras elegir el plan perfecto para un fin de semana libre, ¿qué estilo prefieres?', 'en' => 'If you could pick the ideal plan for a free weekend, which vibe do you prefer?', 'ctx_es' => 'planes', 'ctx_en' => 'plans'],
                ['es' => 'En un viaje grupal donde algo sale fuera de programa, ¿cómo reaccionas normalmente?', 'en' => 'On a group trip when something goes off-schedule, how do you normally react?', 'ctx_es' => 'viajes', 'ctx_en' => 'travel'],
                ['es' => 'Al compartir casa o convivencia cotidiana con otras personas, ¿qué detalle te importa más?', 'en' => 'When sharing a home or daily living space with others, which detail matters most to you?', 'ctx_es' => 'convivencia', 'ctx_en' => 'living'],
                ['es' => '¿Qué rasgo suele notar la gente sobre tu personalidad a los pocos minutos de conocerte?', 'en' => 'Which trait do people usually notice about your personality within minutes of meeting you?', 'ctx_es' => 'impresión', 'ctx_en' => 'impression'],
                ['es' => 'Cuando miras una película o serie, ¿con qué tipo de protagonista conectas más rápido?', 'en' => 'When watching a movie or series, which kind of protagonist do you connect with fastest?', 'ctx_es' => 'historias', 'ctx_en' => 'stories'],
                ['es' => 'En una reunión social con amigos, ¿cuál suele ser tu papel más natural?', 'en' => 'At a social gathering with friends, what tends to be your most natural role?', 'ctx_es' => 'amigos', 'ctx_en' => 'friends'],
                ['es' => 'Ante una señal de alerta en una cita o amistad nueva, ¿qué actitud tomas?', 'en' => 'When spotting a red flag on a date or new friendship, what attitude do you take?', 'ctx_es' => 'señales', 'ctx_en' => 'signals'],
                ['es' => '¿Qué pequeña manía o costumbre diaria describe mejor tu estilo personal?', 'en' => 'Which small daily quirk or habit best describes your personal style?', 'ctx_es' => 'estilo', 'ctx_en' => 'style'],
            ],
        ];

        $shared = [
            ['es' => 'Cuando enfrentas una decisión importante sin una respuesta obvia, ¿qué guía principalmente tu elección?', 'en' => 'When facing an important decision with no obvious answer, what primarily guides your choice?', 'ctx_es' => 'decisiones', 'ctx_en' => 'decisions'],
            ['es' => 'En un día cotidiano con múltiples tareas pendientes, ¿qué enfoque te resulta más natural?', 'en' => 'On a busy everyday schedule with competing tasks, which approach feels most natural?', 'ctx_es' => 'rutina', 'ctx_en' => 'routine'],
            ['es' => 'Cuando surge un desacuerdo con alguien cercano, ¿cómo sueles reaccionar en primer lugar?', 'en' => 'When a disagreement arises with someone close, how do you usually respond first?', 'ctx_es' => 'conflictos', 'ctx_en' => 'conflict'],
            ['es' => '¿Qué tipo de experiencia te genera mayor sensación de bienestar y autenticidad?', 'en' => 'Which kind of experience gives you the strongest sense of wellbeing and authenticity?', 'ctx_es' => 'bienestar', 'ctx_en' => 'wellbeing'],
            ['es' => 'Ante un cambio inesperado de planes, ¿qué actitud describe mejor tu respuesta habitual?', 'en' => 'When plans change unexpectedly, which attitude best describes your usual response?', 'ctx_es' => 'cambios', 'ctx_en' => 'change'],
            ['es' => 'Cuando alguien te pide consejo, ¿desde qué perspectiva sueles ayudarlo?', 'en' => 'When someone asks you for advice, from which perspective do you usually help?', 'ctx_es' => 'consejo', 'ctx_en' => 'advice'],
            ['es' => '¿Qué aspecto valoras más al evaluar si una etapa de tu vida está funcionando bien?', 'en' => 'What do you value most when evaluating whether a phase of your life is going well?', 'ctx_es' => 'balance', 'ctx_en' => 'balance'],
            ['es' => 'Al final de una semana exigente, ¿qué patrón refleja mejor cómo buscas recuperar equilibrio?', 'en' => 'At the end of a demanding week, which pattern best reflects how you restore balance?', 'ctx_es' => 'recuperación', 'ctx_en' => 'recovery'],
            ['es' => 'Cuando inicias un proyecto o desafío nuevo, ¿qué te motiva con más fuerza al principio?', 'en' => 'When starting a new project or challenge, what motivates you most strongly at the beginning?', 'ctx_es' => 'motivación', 'ctx_en' => 'motivation'],
            ['es' => 'Si recibes una crítica constructiva inesperada, ¿cuál suele ser tu primera reacción interna?', 'en' => 'If you receive unexpected constructive feedback, what is usually your first internal reaction?', 'ctx_es' => 'feedback', 'ctx_en' => 'feedback'],
            ['es' => 'Al conocer personas en un entorno nuevo, ¿qué postura te sale con mayor naturalidad?', 'en' => 'When meeting people in a new setting, which stance comes most naturally to you?', 'ctx_es' => 'social', 'ctx_en' => 'social'],
            ['es' => 'Cuando algo no sale como esperabas, ¿en qué enfocas tu atención para resolverlo?', 'en' => 'When something does not go as planned, where do you focus your attention to solve it?', 'ctx_es' => 'resolución', 'ctx_en' => 'problem solving'],
            ['es' => '¿Qué tipo de límite personal te resulta más importante cuidar en tu vida diaria?', 'en' => 'Which personal boundary feels most important for you to protect in daily life?', 'ctx_es' => 'límites', 'ctx_en' => 'boundaries'],
            ['es' => 'Pensando en tus mejores momentos del último año, ¿qué elemento estuvo casi siempre presente?', 'en' => 'Thinking about your best moments over the past year, which element was almost always present?', 'ctx_es' => 'logros', 'ctx_en' => 'highlights'],
            ['es' => 'Cuando sientes presión por el tiempo o las expectativas ajenas, ¿cómo tiendes a responder?', 'en' => 'When feeling pressured by time or outside expectations, how do you tend to respond?', 'ctx_es' => 'presión', 'ctx_en' => 'pressure'],
            ['es' => '¿Qué cualidad suelen reconocer más en ti las personas que te conocen bien?', 'en' => 'Which quality do people who know you well recognize most often in you?', 'ctx_es' => 'percepción', 'ctx_en' => 'perception'],
            ['es' => 'Al imaginar cómo te gustaría crecer durante el próximo año, ¿qué dirección te atrae más?', 'en' => 'When imagining how you want to grow over the next year, which direction attracts you most?', 'ctx_es' => 'crecimiento', 'ctx_en' => 'growth'],
            ['es' => 'En situaciones de incertidumbre prolongada, ¿qué recurso personal te sostiene mejor?', 'en' => 'In situations of prolonged uncertainty, which personal resource supports you best?', 'ctx_es' => 'incertidumbre', 'ctx_en' => 'uncertainty'],
            ['es' => 'Cuando colaboras con otras personas hacia una meta común, ¿qué rol asumes espontáneamente?', 'en' => 'When collaborating with others toward a shared goal, what role do you naturally take?', 'ctx_es' => 'equipo', 'ctx_en' => 'teamwork'],
            ['es' => '¿Qué situación cotidiana suele consumirte más energía si ocurre con frecuencia?', 'en' => 'Which everyday situation tends to drain your energy most when it happens repeatedly?', 'ctx_es' => 'energía', 'ctx_en' => 'energy'],
            ['es' => 'Cuando necesitas tomar distancia para pensar con claridad, ¿qué enfoque te ayuda más?', 'en' => 'When you need space to think clearly, which approach helps you most?', 'ctx_es' => 'claridad', 'ctx_en' => 'clarity'],
            ['es' => '¿Qué criterio pesa más cuando decides comprometerte a largo plazo con una idea o persona?', 'en' => 'Which criterion weighs most when deciding to commit long-term to an idea or person?', 'ctx_es' => 'compromiso', 'ctx_en' => 'commitment'],
            ['es' => 'Frente a una oportunidad fuera de tu zona cómoda, ¿qué pensamiento aparece primero?', 'en' => 'Facing an opportunity outside your comfort zone, what thought appears first?', 'ctx_es' => 'oportunidad', 'ctx_en' => 'opportunity'],
            ['es' => 'Cuando celebras un avance importante, ¿qué hace que ese logro se sienta realmente significativo?', 'en' => 'When celebrating an important milestone, what makes that achievement feel truly meaningful?', 'ctx_es' => 'significado', 'ctx_en' => 'meaning'],
            ['es' => 'Si pudieras ajustar un solo hábito de tu día a día, ¿cuál reflejaría mejor tu prioridad actual?', 'en' => 'If you could refine one daily habit right now, which would best reflect your current priority?', 'ctx_es' => 'hábitos', 'ctx_en' => 'habits'],
            ['es' => "En el contexto de {$titleEs}, ¿qué afirmación resume mejor tu tendencia predominante hoy?", 'en' => "In the context of {$titleEn}, which statement best summarizes your predominant tendency today?", 'ctx_es' => 'síntesis', 'ctx_en' => 'summary'],
        ];

        if (isset($byCat[$cat])) {
            return array_merge($byCat[$cat], $shared);
        }

        return $shared;
    }
}

