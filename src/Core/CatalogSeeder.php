<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Idempotent catalog seeder for the 34 categorized assessments.
 * Existing tests (such as love-language) are preserved and enriched with category/metadata only.
 * New tests are created as editable drafts ready to be completed and published from Admin.
 */
final class CatalogSeeder
{
    public const CATEGORIES = [
        'personality' => [
            'en'   => 'Personality & Self-Discovery',
            'es'   => 'Personalidad y autoconocimiento',
            'icon' => 'brain',
        ],
        'love_relationships' => [
            'en'   => 'Love & Relationships',
            'es'   => 'Amor y relaciones',
            'icon' => 'heart',
        ],
        'work_career' => [
            'en'   => 'Work & Career',
            'es'   => 'Trabajo y vocación',
            'icon' => 'briefcase',
        ],
        'psychology_wellbeing' => [
            'en'   => 'Psychology & Wellbeing',
            'es'   => 'Psicología y bienestar',
            'icon' => 'activity',
        ],
        'entertainment' => [
            'en'   => 'Entertainment & Viral',
            'es'   => 'Entretenimiento y viralidad',
            'icon' => 'smile',
        ],
    ];

    public static function categoryLabel(string $code, string $lang): string
    {
        $isEs = $lang === 'es';
        return self::CATEGORIES[$code][$isEs ? 'es' : 'en'] ?? $code;
    }

    public static function seedAll(PDO $pdo): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $catalog = self::definitions();

        $findTest = $pdo->prepare('SELECT id, active_version_id FROM tests WHERE slug = ? LIMIT 1');
        $updateMeta = $pdo->prepare(
            'UPDATE tests SET category = ?, icon_name = ?, requires_age_gate = ?, clinical_warning = ?, updated_at = ? WHERE id = ?'
        );
        $insertTest = $pdo->prepare(
            "INSERT INTO tests (slug, category, icon_name, requires_age_gate, clinical_warning, is_active, availability_status, is_featured, supports_partner, result_template, theme_preset, ab_mode, sort_order, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, 0, 'draft', 0, ?, ?, 'indigo', 'fixed', ?, ?, ?)"
        );
        $insertVersion = $pdo->prepare(
            "INSERT INTO test_versions (test_id, version_number, status, scoring_algorithm, scoring_config_json, created_at)
             VALUES (?, 1, 'draft', ?, ?, ?)"
        );
        $insertTrans = $pdo->prepare(
            'INSERT INTO test_translations (test_version_id, lang, title, subtitle, h1, seo_title, seo_description, intro_html, objective_text, instructions_text, cta_label, disclaimer_text)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insertDim = $pdo->prepare(
            'INSERT INTO test_dimensions (test_version_id, code, color_hex, name_en, name_es, short_label_en, short_label_es, teaser_en, teaser_es, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insertMod = $pdo->prepare(
            'INSERT INTO test_modalities (test_version_id, modality_code, access_policy, availability_status, estimated_minutes_min, estimated_minutes_max, result_template, commercial_copy_json_en, commercial_copy_json_es, slug, name, shuffle_questions, is_default, is_active, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, 1, ?)'
        );

        $palette = ['#6258E8', '#8B5CF6', '#06B6D4', '#16A36A', '#D99022', '#DC4C64', '#2689D8', '#EC4899', '#14B8A6'];

        foreach ($catalog as $idx => $item) {
            $slug = $item['slug'];
            $findTest->execute([$slug]);
            $existing = $findTest->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $updateMeta->execute([
                    $item['category'],
                    $item['icon'],
                    $item['age_gate'] ? 1 : 0,
                    $item['clinical'] ? 1 : 0,
                    $now,
                    (int)$existing['id'],
                ]);
                if (!empty($existing['active_version_id'])) {
                    $vid = (int)$existing['active_version_id'];
                    $pdo->prepare("UPDATE test_translations SET objective_text = COALESCE(NULLIF(objective_text,''), ?), instructions_text = COALESCE(NULLIF(instructions_text,''), ?) WHERE test_version_id = ? AND lang = 'es'")
                        ->execute([$item['obj_es'], $item['inst_es'], $vid]);
                    $pdo->prepare("UPDATE test_translations SET objective_text = COALESCE(NULLIF(objective_text,''), ?), instructions_text = COALESCE(NULLIF(instructions_text,''), ?) WHERE test_version_id = ? AND lang = 'en'")
                        ->execute([$item['obj_en'], $item['inst_en'], $vid]);
                }
                continue;
            }

            $disclaimerEs = $item['clinical']
                ? 'Aviso importante: Esta evaluación tiene fines exclusivamente orientativos y de autoconocimiento. No constituye un diagnóstico médico, psicológico ni clínico, ni sustituye la consulta con un profesional de la salud.'
                : ($item['age_gate']
                    ? 'Contenido para mayores de 18 años. Evaluación orientativa con enfoque respetuoso sobre comunicación y preferencias en la intimidad.'
                    : 'Esta evaluación tiene fines orientativos, educativos y de reflexión personal. No constituye un diagnóstico clínico ni un instrumento psicométrico oficial.');

            $disclaimerEn = $item['clinical']
                ? 'Important notice: This assessment is for self-reflection and informational purposes only. It is not a medical, psychological, or clinical diagnosis and does not replace professional healthcare.'
                : ($item['age_gate']
                    ? 'Adults 18+ only. Informational self-reflection assessment focused on respectful communication and intimacy preferences.'
                    : 'This assessment is intended for self-reflection and educational purposes only. It is not a clinical diagnosis or an official psychometric instrument.');

            $insertTest->execute([
                $slug,
                $item['category'],
                $item['icon'],
                $item['age_gate'] ? 1 : 0,
                $item['clinical'] ? 1 : 0,
                $item['partner'] ? 1 : 0,
                $item['result_template'],
                $idx + 1,
                $now,
                $now,
            ]);
            $testId = (int)$pdo->lastInsertId();

            $insertVersion->execute([
                $testId,
                $item['algorithm'],
                json_encode(['normalize_to_100' => true, 'max_scale' => 5], JSON_UNESCAPED_UNICODE),
                $now,
            ]);
            $versionId = (int)$pdo->lastInsertId();

            // EN translation
            $insertTrans->execute([
                $versionId, 'en',
                $item['name_en'],
                $item['short_en'],
                $item['name_en'],
                $item['name_en'] . ' — Self-Discovery Assessment',
                $item['short_en'],
                '<p>' . htmlspecialchars($item['full_en'], ENT_QUOTES, 'UTF-8') . '</p>',
                $item['obj_en'],
                $item['inst_en'],
                'Start Assessment',
                $disclaimerEn,
            ]);

            // ES translation
            $insertTrans->execute([
                $versionId, 'es',
                $item['name_es'],
                $item['short_es'],
                $item['name_es'],
                $item['name_es'] . ' — Evaluación de Autoconocimiento',
                $item['short_es'],
                '<p>' . htmlspecialchars($item['full_es'], ENT_QUOTES, 'UTF-8') . '</p>',
                $item['obj_es'],
                $item['inst_es'],
                'Comenzar Evaluación',
                $disclaimerEs,
            ]);

            // Base dimensions for the scoring engine
            foreach ($item['dims'] as $dIdx => $dim) {
                $color = $palette[$dIdx % count($palette)];
                $insertDim->execute([
                    $versionId,
                    $dim[0],
                    $color,
                    $dim[1],
                    $dim[2],
                    $dim[1],
                    $dim[2],
                    $dim[3],
                    $dim[4],
                    $dIdx + 1,
                ]);
            }

            // Default SHORT (free) & FULL (paid) modalities
            $minShort = max(2, (int)floor($item['minutes'] * 0.4));
            $maxShort = max($minShort + 1, (int)ceil($item['minutes'] * 0.55));
            $minFull  = max($maxShort + 1, $item['minutes']);
            $maxFull  = $minFull + 4;

            $shortEn = json_encode([
                'name'        => 'Free Assessment',
                'description' => 'Quick overview of your primary profile.',
                'badge'       => 'FREE',
                'cta_label'   => 'Start Free',
                'features'    => ['Primary profile highlight', 'Concise orientation summary'],
            ], JSON_UNESCAPED_UNICODE);
            $shortEs = json_encode([
                'name'        => 'Evaluación gratuita',
                'description' => 'Resumen rápido de tu perfil principal.',
                'badge'       => 'GRATIS',
                'cta_label'   => 'Comenzar gratis',
                'features'    => ['Perfil principal destacado', 'Resumen orientativo claro'],
            ], JSON_UNESCAPED_UNICODE);
            $fullEn = json_encode([
                'name'        => 'Complete Analysis',
                'description' => 'In-depth breakdown across all evaluated dimensions with practical guidance.',
                'badge'       => 'COMPLETE ANALYSIS',
                'cta_label'   => 'Start Complete Assessment',
                'features'    => ['Full multi-dimension breakdown', 'Strengths & growth areas', 'Actionable recommendations', 'Permanent access'],
            ], JSON_UNESCAPED_UNICODE);
            $fullEs = json_encode([
                'name'        => 'Análisis completo',
                'description' => 'Desglose profundo de todas las dimensiones evaluadas con recomendaciones prácticas.',
                'badge'       => 'ANÁLISIS COMPLETO',
                'cta_label'   => 'Comenzar análisis completo',
                'features'    => ['Desglose completo de dimensiones', 'Fortalezas y aspectos a trabajar', 'Recomendaciones prácticas', 'Acceso permanente'],
            ], JSON_UNESCAPED_UNICODE);

            $insertMod->execute([$versionId, 'short', 'free', 'draft', $minShort, $maxShort, 'summary_card', $shortEn, $shortEs, 'short', 'Free Assessment', 1, 1]);
            $insertMod->execute([$versionId, 'full', 'paid', 'draft', $minFull, $maxFull, $item['result_template'], $fullEn, $fullEs, 'full', 'Complete Analysis', 0, 2]);
        }
    }

    /**
     * All 34 categorized assessments.
     */
    private static function definitions(): array
    {
        $instEs = 'Responde con sinceridad eligiendo la opción que mejor refleje tu comportamiento habitual. No existen respuestas correctas o incorrectas.';
        $instEn = 'Answer honestly by choosing the option that best reflects your usual behavior. There are no right or wrong answers.';

        return [
            // === 1. Personalidad y autoconocimiento (8) ===
            [
                'slug' => '16-personalities', 'category' => 'personality', 'icon' => 'brain',
                'name_es' => '16 Personalidades (Perfil de 4 Dimensiones)', 'name_en' => '16 Personality Types (4-Dimension Profile)',
                'short_es' => 'Explora preferencias de personalidad a partir de cuatro dimensiones y presenta un perfil orientativo.',
                'short_en' => 'Explores personality preferences across four core dimensions to present a guiding profile.',
                'full_es' => 'Esta evaluación analiza cómo diriges tu energía, procesas la información, tomas decisiones y organizas tu vida cotidiana, ofreciendo un perfil orientativo para potenciar tu autoconocimiento.',
                'full_en' => 'This assessment explores how you direct energy, process information, make decisions, and structure daily life, offering a guiding profile for self-discovery.',
                'obj_es' => 'Identificar tus tendencias predominantes en cuatro ejes de personalidad.', 'obj_en' => 'Identify your predominant tendencies across four personality axes.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 10, 'algorithm' => 'archetype_rule', 'result_template' => 'dimensions_donut', 'partner' => true, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['ENERGY', 'Energy Orientation', 'Orientación de Energía', 'How you recharge and engage with the external world.', 'Cómo recargas energía e interactúas con tu entorno.'],
                    ['PERCEPTION', 'Information Style', 'Estilo de Percepción', 'Preference between concrete facts and abstract patterns.', 'Preferencia entre hechos concretos y patrones abstractos.'],
                    ['DECISION', 'Decision Criteria', 'Criterio de Decisión', 'Balance between analytical logic and personal values.', 'Equilibrio entre lógica analítica y valores personales.'],
                    ['STRUCTURE', 'Lifestyle Structure', 'Estructura Cotidiana', 'Preference for planning versus spontaneous adaptability.', 'Preferencia por la planificación frente a la adaptabilidad.'],
                ],
            ],
            [
                'slug' => 'enneagram', 'category' => 'personality', 'icon' => 'compass',
                'name_es' => 'Eneagrama de Personalidad', 'name_en' => 'Enneagram Personality Guide',
                'short_es' => 'Identifica cuál de los nueve estilos de personalidad y motivaciones internas predomina en ti.',
                'short_en' => 'Identifies which of the nine personality styles and core motivations predominates.',
                'full_es' => 'Explora tus motivaciones profundas, patrones emocionales y formas habituales de responder a los desafíos a través de nueve estilos orientativos.',
                'full_en' => 'Explores your underlying motivations, emotional patterns, and habitual ways of responding to challenges across nine guiding styles.',
                'obj_es' => 'Reconocer tu estilo predominante entre nueve patrones de motivación.', 'obj_en' => 'Recognize your predominant style across nine motivation patterns.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 12, 'algorithm' => 'dimension_percentage', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['T1', 'The Reformer', 'El Reformador (Tipo 1)', 'Principled, purposeful, and self-disciplined.', 'Íntegro, organizado y orientado a la mejora.'],
                    ['T2', 'The Helper', 'El Ayudador (Tipo 2)', 'Empathetic, generous, and people-focused.', 'Empático, generoso y atento a los demás.'],
                    ['T3', 'The Achiever', 'El Triunfador (Tipo 3)', 'Adaptable, driven, and goal-oriented.', 'Adaptable, enfocado en logros y resultados.'],
                    ['T4', 'The Individualist', 'El Individualista (Tipo 4)', 'Expressive, introspective, and authentic.', 'Expresivo, introspectivo y creativo.'],
                    ['T5', 'The Investigator', 'El Investigador (Tipo 5)', 'Perceptive, analytical, and curious.', 'Perceptivo, analítico e independiente.'],
                    ['T6', 'The Loyalist', 'El Leal (Tipo 6)', 'Committed, responsible, and security-minded.', 'Comprometido, responsable y previsor.'],
                    ['T7', 'The Enthusiast', 'El Entusiasta (Tipo 7)', 'Spontaneous, versatile, and optimistic.', 'Espontáneo, versátil y optimista.'],
                    ['T8', 'The Challenger', 'El Desafiador (Tipo 8)', 'Decisive, protective, and self-confident.', 'Decidido, protector y directo.'],
                    ['T9', 'The Peacemaker', 'El Pacificador (Tipo 9)', 'Receptive, calm, and harmony-seeking.', 'Receptivo, sereno y buscador de armonía.'],
                ],
            ],
            [
                'slug' => 'big-five', 'category' => 'personality', 'icon' => 'bar-chart',
                'name_es' => 'Big Five (Cinco Grandes Rasgos)', 'name_en' => 'Big Five Personality Traits',
                'short_es' => 'Evalúa apertura, responsabilidad, extraversión, amabilidad y estabilidad emocional.',
                'short_en' => 'Evaluates openness, conscientiousness, extraversion, agreeableness, and emotional stability.',
                'full_es' => 'Mide tus tendencias en cinco grandes rasgos de personalidad mediante escalas de valoración para construir un mapa equilibrado de tus fortalezas y estilo personal.',
                'full_en' => 'Measures your tendencies across five broad personality traits using rating scales to build a balanced map of your personal style.',
                'obj_es' => 'Visualizar tu perfil en los cinco grandes rasgos de personalidad.', 'obj_en' => 'Map your profile across the five broad personality dimensions.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 10, 'algorithm' => 'weighted_trait', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['OPEN', 'Openness', 'Apertura a la Experiencia', 'Curiosity, creativity, and openness to new ideas.', 'Curiosidad, creatividad y apertura a nuevas ideas.'],
                    ['CONS', 'Conscientiousness', 'Responsabilidad', 'Organization, discipline, and follow-through.', 'Organización, disciplina y constancia.'],
                    ['EXTR', 'Extraversion', 'Extraversión', 'Sociability, energy, and outward enthusiasm.', 'Sociabilidad, energía y entusiasmo social.'],
                    ['AGRE', 'Agreeableness', 'Amabilidad', 'Cooperation, warmth, and empathy.', 'Cooperación, calidez y empatía.'],
                    ['STAB', 'Emotional Stability', 'Estabilidad Emocional', 'Calmness and resilience under everyday pressure.', 'Serenidad y resiliencia ante la presión cotidiana.'],
                ],
            ],
            [
                'slug' => 'emotional-intelligence', 'category' => 'personality', 'icon' => 'sparkles',
                'name_es' => 'Inteligencia Emocional', 'name_en' => 'Emotional Intelligence Assessment',
                'short_es' => 'Explora la percepción, comprensión y gestión de las emociones en tu vida diaria.',
                'short_en' => 'Explores emotional awareness, understanding, and regulation in daily life.',
                'full_es' => 'Analiza cómo identificas tus estados emocionales, regulas tus respuestas, comprendes a los demás y construyes vínculos saludables.',
                'full_en' => 'Explores how you recognize emotional states, regulate responses, empathize with others, and build healthy relationships.',
                'obj_es' => 'Evaluar tus fortalezas y áreas de mejora en habilidades emocionales.', 'obj_en' => 'Evaluate your strengths and growth areas in emotional skills.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 8, 'algorithm' => 'weighted_trait', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['AWARE', 'Self-Awareness', 'Autoconciencia', 'Recognizing your own emotions as they arise.', 'Reconocer tus propias emociones en el momento.'],
                    ['REG', 'Self-Regulation', 'Autorregulación', 'Managing impulses and adapting calmly.', 'Gestionar impulsos y adaptarte con calma.'],
                    ['EMP', 'Empathy', 'Empatía', 'Understanding others’ perspectives and feelings.', 'Comprender perspectivas y sentimientos ajenos.'],
                    ['SOC', 'Social Skills', 'Habilidades Sociales', 'Communicating and collaborating effectively.', 'Comunicarte y colaborar de forma constructiva.'],
                ],
            ],
            [
                'slug' => 'introversion-extraversion', 'category' => 'personality', 'icon' => 'users',
                'name_es' => 'Introversión o Extroversión', 'name_en' => 'Introversion vs. Extraversion',
                'short_es' => 'Identifica tus preferencias en la interacción social y cómo recargas tu energía personal.',
                'short_en' => 'Identifies your social interaction preferences and how you recharge personal energy.',
                'full_es' => 'Descubre en qué punto del espectro entre introversión, ambiversión y extroversión te sientes más cómodo y productivo.',
                'full_en' => 'Discover where you naturally thrive along the introversion, ambiversion, and extraversion spectrum.',
                'obj_es' => 'Conocer tu estilo de energía social y preferencias de entorno.', 'obj_en' => 'Understand your social energy style and environment preferences.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 6, 'algorithm' => 'dimension_percentage', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['INTRO', 'Introversion', 'Introversión', 'Recharging through quiet reflection and small-group depth.', 'Recargas energía en espacios tranquilos y conversaciones profundas.'],
                    ['AMBI', 'Ambiversion', 'Ambiversión', 'Flexible balance between social activity and solitude.', 'Equilibrio flexible entre actividad social y tiempo a solas.'],
                    ['EXTRA', 'Extraversion', 'Extroversión', 'Energized by group interaction and dynamic environments.', 'Te energizas en la interacción grupal y entornos dinámicos.'],
                ],
            ],
            [
                'slug' => 'self-esteem', 'category' => 'personality', 'icon' => 'award',
                'name_es' => 'Autoestima y Valoración Personal', 'name_en' => 'Self-Esteem & Self-Worth',
                'short_es' => 'Explora la percepción, confianza y valoración que tienes sobre ti mismo.',
                'short_en' => 'Explores your self-perception, confidence, and personal valuation.',
                'full_es' => 'Ofrece una mirada reflexiva sobre tu diálogo interno, aceptación personal y seguridad frente a opiniones externas.',
                'full_en' => 'Provides a reflective look at your inner dialogue, self-acceptance, and confidence around external feedback.',
                'obj_es' => 'Reflexionar sobre tu autovaloración y confianza personal.', 'obj_en' => 'Reflect on your self-worth and personal confidence.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 7, 'algorithm' => 'weighted_trait', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['ACCEPT', 'Self-Acceptance', 'Autoaceptación', 'Treating yourself with respect and realism.', 'Tratarte con respeto y realismo.'],
                    ['CONF', 'Self-Confidence', 'Autoconfianza', 'Trusting your capacity to face challenges.', 'Confiar en tu capacidad para afrontar retos.'],
                    ['BOUND', 'Personal Boundaries', 'Límites Personales', 'Honoring your own needs without guilt.', 'Respetar tus necesidades sin culpa.'],
                ],
            ],
            [
                'slug' => 'personal-strengths', 'category' => 'personality', 'icon' => 'sparkles',
                'name_es' => 'Fortalezas Personales', 'name_en' => 'Personal Strengths Finder',
                'short_es' => 'Identifica tus habilidades naturales y características personales predominantes.',
                'short_en' => 'Identifies your natural abilities and predominant personal traits.',
                'full_es' => 'Ayuda a visibilizar tus talentos cotidianos —creatividad, perseverancia, empatía y pensamiento estratégico— para aplicarlos con mayor intención.',
                'full_en' => 'Highlights your everyday strengths—creativity, perseverance, empathy, and strategic thinking—so you can apply them intentionally.',
                'obj_es' => 'Descubrir tus fortalezas personales más destacadas.', 'obj_en' => 'Discover your standout personal strengths.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 8, 'algorithm' => 'dimension_percentage', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['CREAT', 'Creativity', 'Creatividad', 'Generating original ideas and perspectives.', 'Generar ideas originales y nuevas perspectivas.'],
                    ['RESIL', 'Resilience', 'Resiliencia', 'Sustaining effort and recovering from setbacks.', 'Mantener el impulso y recuperarte ante obstáculos.'],
                    ['EMPATH', 'Human Connection', 'Conexión Humana', 'Building trust and supporting others.', 'Construir confianza y acompañar a otros.'],
                    ['STRAT', 'Analytical Clarity', 'Claridad Analítica', 'Solving complex problems methodically.', 'Resolver problemas complejos con método.'],
                ],
            ],
            [
                'slug' => 'highly-sensitive-person', 'category' => 'personality', 'icon' => 'activity',
                'name_es' => 'Persona Altamente Sensible (PAS)', 'name_en' => 'Highly Sensitive Person (HSP) Guide',
                'short_es' => 'Explora características relacionadas con la sensibilidad al entorno, las emociones y los estímulos.',
                'short_en' => 'Explores traits related to environmental, emotional, and sensory sensitivity.',
                'full_es' => 'Cuestionario orientativo para reflexionar sobre tu nivel de procesamiento profundo, empatía y respuesta ante estímulos intensos.',
                'full_en' => 'Guiding questionnaire to reflect on deep processing, emotional empathy, and responsiveness to intense stimuli.',
                'obj_es' => 'Explorar rasgos asociados a la alta sensibilidad en la vida cotidiana.', 'obj_en' => 'Explore traits associated with high sensitivity in everyday life.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 8, 'algorithm' => 'weighted_trait', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['SENS', 'Sensory Sensitivity', 'Sensibilidad Sensorial', 'Noticing subtle sounds, lights, and textures.', 'Percibir detalles sutiles de luz, sonido y entorno.'],
                    ['DEPTH', 'Deep Processing', 'Procesamiento Profundo', 'Reflecting thoroughly before acting.', 'Reflexionar en profundidad antes de decidir.'],
                    ['EMO_R', 'Emotional Reactivity', 'Empatía Emocional', 'Absorbing the emotional climate around you.', 'Captar con intensidad el clima emocional cercano.'],
                ],
            ],

            // === 2. Amor y relaciones (8 — incluye love-language existente) ===
            [
                'slug' => 'love-language', 'category' => 'love_relationships', 'icon' => 'heart',
                'name_es' => '5 Lenguajes del Amor', 'name_en' => 'The 5 Love Languages',
                'short_es' => 'Identifica las formas predominantes de expresar y recibir afecto.',
                'short_en' => 'Identifies your primary ways of giving and receiving affection.',
                'full_es' => 'Descubre cómo das y recibes cariño a través de palabras de afirmación, tiempo de calidad, actos de servicio, regalos y contacto físico.',
                'full_en' => 'Discover how you give and receive love across words of affirmation, quality time, acts of service, gifts, and physical touch.',
                'obj_es' => 'Identificar tu lenguaje del amor predominante y el equilibrio entre los cinco.', 'obj_en' => 'Identify your primary love language and balance across all five.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 10, 'algorithm' => 'dimension_percentage', 'result_template' => 'dimensions_donut', 'partner' => true, 'age_gate' => false, 'clinical' => false,
                'dims' => [],
            ],
            [
                'slug' => 'attachment-style', 'category' => 'love_relationships', 'icon' => 'heart',
                'name_es' => 'Estilos de Apego', 'name_en' => 'Attachment Styles Assessment',
                'short_es' => 'Explora patrones de vinculación afectiva: seguro, ansioso, evitativo y desorganizado.',
                'short_en' => 'Explores relationship bonding patterns: secure, anxious, avoidant, and fearful.',
                'full_es' => 'Comprende cómo te vinculas emocionalmente en pareja, cómo manejas la cercanía y qué necesitas para sentir seguridad afectiva.',
                'full_en' => 'Understand how you bond emotionally in relationships, navigate closeness, and cultivate relational security.',
                'obj_es' => 'Identificar tu patrón predominante de apego en relaciones afectivas.', 'obj_en' => 'Identify your predominant attachment pattern in close relationships.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 9, 'algorithm' => 'archetype_rule', 'result_template' => 'dimensions_donut', 'partner' => true, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['SEC', 'Secure', 'Apego Seguro', 'Comfortable with intimacy and healthy autonomy.', 'Comodidad con la cercanía y autonomía saludable.'],
                    ['ANX', 'Anxious', 'Apego Ansioso', 'High desire for closeness and reassurance.', 'Alta necesidad de cercanía y validación afectiva.'],
                    ['AVO', 'Avoidant', 'Apego Evitativo', 'Strong focus on self-reliance and emotional distance.', 'Fuerte prioridad por la independencia y distancia emocional.'],
                    ['FEAR', 'Fearful-Avoidant', 'Apego Mixto / Ambivalente', 'Alternating desire for closeness and fear of vulnerability.', 'Tensión entre el deseo de cercanía y el temor a vulnerarse.'],
                ],
            ],
            [
                'slug' => 'couple-compatibility', 'category' => 'love_relationships', 'icon' => 'users',
                'name_es' => 'Compatibilidad de Pareja', 'name_en' => 'Couple Compatibility Assessment',
                'short_es' => 'Compara preferencias, valores, proyectos y formas de relacionarse en pareja.',
                'short_en' => 'Compares relationship values, lifestyle preferences, and communication habits.',
                'full_es' => 'Evalúa áreas clave de la vida en pareja —comunicación, valores, manejo de conflictos y visión a futuro— con opción de invitación mutua.',
                'full_en' => 'Evaluates key relationship pillars—communication, shared values, conflict handling, and future vision—with optional mutual partner invite.',
                'obj_es' => 'Medir afinidades y áreas de conversación importantes en la pareja.', 'obj_en' => 'Highlight alignment and key conversation areas for couples.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 10, 'algorithm' => 'weighted_trait', 'result_template' => 'dimensions_donut', 'partner' => true, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['VAL', 'Shared Values', 'Valores Compartidos', 'Alignment in core life principles.', 'Afinidad en principios y prioridades vitales.'],
                    ['COMM', 'Communication', 'Comunicación', 'Clarity and empathy during everyday talks.', 'Claridad y empatía en el diálogo cotidiano.'],
                    ['CONF', 'Conflict Resolution', 'Resolución de Conflictos', 'Constructive ways to navigate disagreements.', 'Formas constructivas de atravesar desacuerdos.'],
                    ['FUT', 'Future Vision', 'Proyecto en Común', 'Compatibility in long-term plans and lifestyle.', 'Compatibilidad en metas y estilo de vida.'],
                ],
            ],
            [
                'slug' => 'love-personality', 'category' => 'love_relationships', 'icon' => 'heart',
                'name_es' => 'Personalidad en el Amor', 'name_en' => 'Personality in Love',
                'short_es' => 'Identifica patrones de comportamiento, expectativas y estilo afectivo en relaciones románticas.',
                'short_en' => 'Identifies behavioral patterns, expectations, and romantic relationship styles.',
                'full_es' => 'Explora cómo te enamoras, qué valoras en un vínculo romántico y qué dinámicas sueles repetir en tus relaciones.',
                'full_en' => 'Explores how you fall in love, what you value in a romantic bond, and which relational dynamics you tend to repeat.',
                'obj_es' => 'Descubrir tu estilo predominante al vincularte románticamente.', 'obj_en' => 'Discover your predominant romantic relationship style.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 8, 'algorithm' => 'dimension_percentage', 'result_template' => 'dimensions_donut', 'partner' => true, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['ROM', 'Romantic Idealist', 'Romántico Idealista', 'Values deep emotional connection and devotion.', 'Valora la conexión emocional profunda y el compromiso.'],
                    ['COMP', 'Companion Partner', 'Compañero Leal', 'Prioritizes friendship, stability, and teamwork.', 'Prioriza la amistad, la estabilidad y el equipo.'],
                    ['PASS', 'Passionate Explorer', 'Apasionado Espontáneo', 'Thrives on novelty, intensity, and shared adventure.', 'Disfruta la intensidad, la novedad y la aventura compartida.'],
                ],
            ],
            [
                'slug' => 'relationship-jealousy', 'category' => 'love_relationships', 'icon' => 'shield-alert',
                'name_es' => 'Celos en la Pareja', 'name_en' => 'Jealousy in Relationships',
                'short_es' => 'Explora actitudes, disparadores y reacciones habituales relacionadas con los celos.',
                'short_en' => 'Explores attitudes, triggers, and habitual reactions related to jealousy.',
                'full_es' => 'Ayuda a reflexionar sobre cómo influyen la confianza, la inseguridad y la comunicación cuando surgen situaciones de celos.',
                'full_en' => 'Helps reflect on how trust, insecurity, and communication interact when feelings of jealousy arise.',
                'obj_es' => 'Comprender tus disparadores y estilo de respuesta ante los celos.', 'obj_en' => 'Understand your triggers and response style around jealousy.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 7, 'algorithm' => 'weighted_trait', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['TRUST', 'Relational Trust', 'Confianza Relacional', 'Ability to give space with peace of mind.', 'Capacidad de dar espacio con tranquilidad.'],
                    ['TRIG', 'Sensitivity to Triggers', 'Sensibilidad a Disparadores', 'Intensity of emotional reaction to perceived threats.', 'Intensidad de reacción ante señales de inseguridad.'],
                    ['EXPR', 'Constructive Dialogue', 'Diálogo Constructivo', 'Expressing concerns without control or accusations.', 'Expresar inquietudes sin control ni reproches.'],
                ],
            ],
            [
                'slug' => 'emotional-dependency', 'category' => 'love_relationships', 'icon' => 'shield-alert',
                'name_es' => 'Dependencia Emocional', 'name_en' => 'Emotional Dependency Check',
                'short_es' => 'Explora patrones de autonomía emocional y necesidad de validación en los vínculos.',
                'short_en' => 'Explores emotional autonomy patterns and reassurance needs in relationships.',
                'full_es' => 'Cuestionario orientativo para reflexionar sobre el equilibrio entre el cariño compartido y la preservación de tu identidad personal. No constituye diagnóstico clínico.',
                'full_en' => 'Informational reflection on balancing mutual affection with personal identity and autonomy. Not a clinical diagnosis.',
                'obj_es' => 'Identificar señales de dependencia afectiva y oportunidades para fortalecer la autonomía.', 'obj_en' => 'Identify patterns of emotional reliance and opportunities to strengthen autonomy.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 8, 'algorithm' => 'weighted_trait', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => true,
                'dims' => [
                    ['AUTO', 'Emotional Autonomy', 'Autonomía Emocional', 'Maintaining personal goals and inner balance.', 'Mantener metas propias y equilibrio interior.'],
                    ['VALID', 'Validation Seeking', 'Búsqueda de Validación', 'Reliance on constant external reassurance.', 'Necesidad frecuente de confirmación externa.'],
                    ['FEAR_L', 'Fear of Separation', 'Temor a la Distancia', 'Difficulty tolerating space or disagreement.', 'Dificultad para tolerar espacios o desacuerdos.'],
                ],
            ],
            [
                'slug' => 'toxic-relationships-red-flags', 'category' => 'love_relationships', 'icon' => 'alert-triangle',
                'name_es' => 'Relaciones Tóxicas y Red Flags', 'name_en' => 'Unhealthy Dynamics & Red Flags',
                'short_es' => 'Identifica comportamientos y dinámicas potencialmente perjudiciales en un vínculo.',
                'short_en' => 'Identifies potentially harmful behaviors and relational dynamics.',
                'full_es' => 'Evalúa señales de respeto mutuo, comunicación saludable, control y límites para ayudarte a reconocer dinámicas constructivas frente a señales de alerta.',
                'full_en' => 'Evaluates mutual respect, healthy communication, control, and boundaries to distinguish supportive dynamics from warning signs.',
                'obj_es' => 'Reconocer señales de alerta y pilares de respeto en las relaciones.', 'obj_en' => 'Recognize warning signs and pillars of mutual respect.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 8, 'algorithm' => 'weighted_trait', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['RESP', 'Mutual Respect', 'Respeto Mutuo', 'Consistent kindness, honesty, and equality.', 'Trato digno, honestidad e igualdad.'],
                    ['CTRL', 'Control & Pressure', 'Control y Presión', 'Patterns of manipulation, guilt, or monitoring.', 'Patrones de manipulación, culpa o vigilancia.'],
                    ['SAFE', 'Emotional Safety', 'Seguridad Emocional', 'Freedom to express opinions without fear.', 'Libertad para expresarte sin temor.'],
                ],
            ],
            [
                'slug' => 'sexual-compatibility', 'category' => 'love_relationships', 'icon' => 'flame',
                'name_es' => 'Compatibilidad Sexual (+18)', 'name_en' => 'Intimacy & Sexual Compatibility (18+)',
                'short_es' => 'Explora preferencias, comunicación y compatibilidad en la intimidad con enfoque respetuoso para adultos.',
                'short_en' => 'Explores preferences, communication, and compatibility in intimacy for adults.',
                'full_es' => 'Evaluación diseñada exclusivamente para adultos (+18) orientada a mejorar el diálogo, el consentimiento y la sintonía afectiva en la intimidad de pareja.',
                'full_en' => 'Adults-only (18+) assessment designed to support open dialogue, consent, and alignment in intimate relationships.',
                'obj_es' => 'Facilitar una comunicación respetuosa sobre expectativas y sintonía íntima.', 'obj_en' => 'Support respectful communication around intimate expectations and alignment.',
                'inst_es' => 'Solo para mayores de 18 años. Responde con libertad y honestidad pensando en tu comodidad y comunicación en pareja.',
                'inst_en' => 'Adults 18+ only. Answer honestly based on your comfort and communication preferences.',
                'minutes' => 9, 'algorithm' => 'weighted_trait', 'result_template' => 'dimensions_donut', 'partner' => true, 'age_gate' => true, 'clinical' => false,
                'dims' => [
                    ['OPEN_C', 'Intimate Communication', 'Comunicación Íntima', 'Comfort expressing desires and boundaries.', 'Comodidad al expresar deseos y límites.'],
                    ['RHYTHM', 'Desire & Rhythm', 'Ritmo y Frecuencia', 'Alignment in energy and initiative.', 'Sintonía en energía e iniciativa.'],
                    ['CONN', 'Emotional Closeness', 'Conexión Afectiva', 'Role of emotional bonding in intimacy.', 'Importancia del vínculo afectivo en la intimidad.'],
                ],
            ],

            // === 3. Trabajo y vocación (6) ===
            [
                'slug' => 'vocational-test', 'category' => 'work_career', 'icon' => 'compass',
                'name_es' => 'Test Vocacional', 'name_en' => 'Vocational Interest Assessment',
                'short_es' => 'Identifica tus intereses principales y áreas académicas o profesionales compatibles.',
                'short_en' => 'Identifies your core interests and compatible academic or career areas.',
                'full_es' => 'Explora qué tipo de actividades, entornos y problemas disfrutas resolver para orientar tus elecciones de estudio o cambio de carrera.',
                'full_en' => 'Explores the activities, environments, and problems you enjoy solving to guide study or career decisions.',
                'obj_es' => 'Descubrir áreas vocacionales afines a tus intereses.', 'obj_en' => 'Discover vocational areas aligned with your interests.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 10, 'algorithm' => 'dimension_percentage', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['TECH', 'Analytical & Tech', 'Analítico y Tecnológico', 'Systems, data, engineering, and logic.', 'Sistemas, datos, ingeniería y lógica.'],
                    ['ART', 'Creative & Design', 'Creativo y Diseño', 'Expression, aesthetics, and storytelling.', 'Expresión, estética y comunicación visual.'],
                    ['SOC', 'Social & Helping', 'Social y Educativo', 'Teaching, coaching, and community impact.', 'Enseñanza, acompañamiento e impacto social.'],
                    ['BIZ', 'Business & Management', 'Gestión y Negocios', 'Strategy, entrepreneurship, and leadership.', 'Estrategia, emprendimiento y organización.'],
                ],
            ],
            [
                'slug' => 'career-orientation', 'category' => 'work_career', 'icon' => 'briefcase',
                'name_es' => 'Orientación Profesional', 'name_en' => 'Career Orientation Profile',
                'short_es' => 'Explora preferencias, valores y motivaciones laborales para potenciar tu trayectoria.',
                'short_en' => 'Explores workplace preferences, values, and career motivations.',
                'full_es' => 'Analiza qué te impulsa en el trabajo —autonomía, estabilidad, impacto o crecimiento acelerado— para elegir proyectos alineados contigo.',
                'full_en' => 'Analyzes what drives you at work—autonomy, stability, impact, or rapid growth—so you can choose aligned opportunities.',
                'obj_es' => 'Clarificar tus motivadores y entorno laboral ideal.', 'obj_en' => 'Clarify your work motivators and ideal work environment.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 9, 'algorithm' => 'weighted_trait', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['AUTON', 'Autonomy', 'Autonomía', 'Freedom to decide how and when to execute.', 'Libertad para decidir métodos y tiempos.'],
                    ['GROWTH', 'Growth & Mastery', 'Crecimiento y Maestría', 'Continuous learning and new challenges.', 'Aprendizaje continuo y nuevos desafíos.'],
                    ['IMPACT', 'Purpose & Impact', 'Propósito e Impacto', 'Contributing to meaningful outcomes.', 'Contribuir a resultados con sentido.'],
                    ['STAB', 'Stability', 'Estabilidad', 'Predictable structure and long-term balance.', 'Estructura clara y equilibrio sostenible.'],
                ],
            ],
            [
                'slug' => 'disc-profile', 'category' => 'work_career', 'icon' => 'bar-chart',
                'name_es' => 'Perfil Conductual DISC', 'name_en' => 'DISC Behavioral Style',
                'short_es' => 'Identifica tendencias de comportamiento laboral en cuatro dimensiones clave.',
                'short_en' => 'Identifies workplace behavioral tendencies across four core dimensions.',
                'full_es' => 'Explora tu estilo de acción y colaboración frente a retos, personas, ritmo y normas a través de cuatro perfiles orientativos.',
                'full_en' => 'Explores your action and collaboration style around challenges, people, pace, and standards across four guiding dimensions.',
                'obj_es' => 'Reconocer tu estilo predominante de comportamiento y comunicación laboral.', 'obj_en' => 'Recognize your predominant workplace behavioral style.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 8, 'algorithm' => 'dimension_percentage', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['D', 'Dominance', 'Decisión (D)', 'Direct, results-driven, and decisive.', 'Directo, orientado a resultados y resolutivo.'],
                    ['I', 'Influence', 'Influencia (I)', 'Enthusiastic, persuasive, and collaborative.', 'Entusiasta, persuasivo y sociable.'],
                    ['S', 'Steadiness', 'Estabilidad (S)', 'Reliable, patient, and supportive.', 'Constante, paciente y colaborador.'],
                    ['C', 'Conscientiousness', 'Cumplimiento (C)', 'Precise, analytical, and quality-focused.', 'Preciso, analítico y orientado a la calidad.'],
                ],
            ],
            [
                'slug' => 'professional-strengths', 'category' => 'work_career', 'icon' => 'award',
                'name_es' => 'Fortalezas Profesionales', 'name_en' => 'Professional Strengths Assessment',
                'short_es' => 'Identifica tus habilidades diferenciales y competencias laborales predominantes.',
                'short_en' => 'Identifies your standout workplace capabilities and competencies.',
                'full_es' => 'Descubre en qué rol aportas mayor valor dentro de un equipo: ejecución, estrategia, relación con clientes o innovación.',
                'full_en' => 'Discover where you create the highest value on a team: execution, strategy, relationship building, or innovation.',
                'obj_es' => 'Detectar tus competencias profesionales de mayor impacto.', 'obj_en' => 'Pinpoint your highest-impact professional competencies.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 8, 'algorithm' => 'dimension_percentage', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['EXEC', 'Execution', 'Ejecución', 'Turning plans into reliable deliverables.', 'Convertir planes en resultados concretos.'],
                    ['STRAT', 'Strategic Thinking', 'Visión Estratégica', 'Anticipating trends and structuring priorities.', 'Anticipar escenarios y ordenar prioridades.'],
                    ['REL', 'Relationship Building', 'Relaciones y Equipo', 'Uniting people and fostering trust.', 'Unir equipos y generar confianza.'],
                    ['INNOV', 'Innovation', 'Innovación', 'Designing fresh approaches and improvements.', 'Proponer enfoques originales y mejoras.'],
                ],
            ],
            [
                'slug' => 'leadership-style', 'category' => 'work_career', 'icon' => 'briefcase',
                'name_es' => 'Estilos de Liderazgo', 'name_en' => 'Leadership Styles Assessment',
                'short_es' => 'Explora tu estilo natural para guiar equipos, delegar y tomar decisiones.',
                'short_en' => 'Explores your natural style for guiding teams, delegating, and making decisions.',
                'full_es' => 'Analiza tus tendencias entre liderazgo visionario, colaborativo, facilitador y orientado a objetivos para adaptar tu conducción a cada contexto.',
                'full_en' => 'Analyzes your tendencies across visionary, collaborative, coaching, and goal-oriented leadership styles.',
                'obj_es' => 'Identificar tu estilo de liderazgo predominante y su impacto en el equipo.', 'obj_en' => 'Identify your predominant leadership style and team impact.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 8, 'algorithm' => 'dimension_percentage', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['VIS', 'Visionary', 'Visionario', 'Inspires through clear long-term direction.', 'Inspira con una dirección clara a futuro.'],
                    ['COACH', 'Coaching', 'Facilitador / Coach', 'Develops individual potential and autonomy.', 'Desarrolla el potencial y la autonomía del equipo.'],
                    ['DEMO', 'Collaborative', 'Colaborativo', 'Builds consensus and shared ownership.', 'Construye consenso y compromiso compartido.'],
                    ['GOAL', 'Results-Focused', 'Orientado a Metas', 'Sets high standards and clear accountability.', 'Define estándares altos y foco en objetivos.'],
                ],
            ],
            [
                'slug' => 'skills-and-competencies', 'category' => 'work_career', 'icon' => 'clipboard',
                'name_es' => 'Habilidades y Competencias', 'name_en' => 'Skills & Competencies Map',
                'short_es' => 'Identifica fortalezas transversales y áreas prioritarias de desarrollo profesional.',
                'short_en' => 'Identifies core transferable skills and priority growth areas.',
                'full_es' => 'Evalúa competencias clave del entorno laboral actual: resolución de problemas, comunicación efectiva, adaptabilidad y gestión del tiempo.',
                'full_en' => 'Evaluates key modern workplace competencies: problem solving, effective communication, adaptability, and time management.',
                'obj_es' => 'Mapear tus competencias actuales y definir tu plan de mejora.', 'obj_en' => 'Map your current competencies and prioritize development.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 9, 'algorithm' => 'weighted_trait', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['PROB', 'Problem Solving', 'Resolución de Problemas', 'Breaking down obstacles into actionable steps.', 'Descomponer obstáculos en pasos accionables.'],
                    ['COMM', 'Communication', 'Comunicación Efectiva', 'Conveying ideas clearly across audiences.', 'Transmitir ideas con claridad y escucha activa.'],
                    ['ADAPT', 'Adaptability', 'Adaptabilidad', 'Navigating change with agility.', 'Transitar cambios con agilidad.'],
                    ['TIME', 'Time Management', 'Gestión del Tiempo', 'Prioritizing focus and meeting commitments.', 'Priorizar lo importante y cumplir plazos.'],
                ],
            ],

            // === 4. Psicología y bienestar (6) ===
            [
                'slug' => 'stress-assessment', 'category' => 'psychology_wellbeing', 'icon' => 'activity',
                'name_es' => 'Nivel y Fuentes de Estrés', 'name_en' => 'Stress Perception Check',
                'short_es' => 'Explora tu percepción actual del estrés y las situaciones cotidianas que lo disparan.',
                'short_en' => 'Explores your current stress perception and everyday triggers.',
                'full_es' => 'Cuestionario orientativo de bienestar para identificar sobrecarga mental, señales de tensión y hábitos de recuperación. No constituye un diagnóstico médico ni psicológico.',
                'full_en' => 'Informational wellbeing check to recognize mental overload, tension signals, and recovery habits. Not a medical or psychological diagnosis.',
                'obj_es' => 'Tomar conciencia de tus fuentes de estrés y recursos de calma.', 'obj_en' => 'Build awareness of your stress triggers and recovery resources.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 7, 'algorithm' => 'weighted_trait', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => true,
                'dims' => [
                    ['LOAD', 'Mental Overload', 'Sobrecarga Mental', 'Feeling stretched by competing demands.', 'Sensación de saturación por múltiples exigencias.'],
                    ['PHYS', 'Physical Tension', 'Tensión Física', 'Everyday fatigue, restlessness, or sleep disruption.', 'Cansancio cotidiano o dificultad para desconectar.'],
                    ['REC', 'Recovery Habits', 'Hábitos de Recuperación', 'Spaces for rest and decompression.', 'Espacios activos de descanso y pausa.'],
                ],
            ],
            [
                'slug' => 'anxiety-check', 'category' => 'psychology_wellbeing', 'icon' => 'shield-alert',
                'name_es' => 'Cuestionario Orientativo de Ansiedad', 'name_en' => 'Anxiety Experiences Self-Check',
                'short_es' => 'Cuestionario orientativo sobre preocupación frecuente y experiencias relacionadas con la ansiedad.',
                'short_en' => 'Informational reflection on frequent worry and anxiety-related experiences.',
                'full_es' => 'Herramienta educativa para reflexionar sobre pensamientos anticipatorios, inquietud y estrategias de regulación cotidiana. No es un diagnóstico clínico; ante malestar persistente consulta a un profesional.',
                'full_en' => 'Educational tool to reflect on anticipatory thoughts, restlessness, and everyday grounding habits. Not a clinical diagnosis; consult a qualified professional if distress persists.',
                'obj_es' => 'Explorar patrones de preocupación y herramientas prácticas de calma.', 'obj_en' => 'Explore worry patterns and practical grounding habits.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 7, 'algorithm' => 'weighted_trait', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => true,
                'dims' => [
                    ['WORRY', 'Anticipatory Worry', 'Preocupación Anticipatoria', 'Tendency to overthink future scenarios.', 'Tendencia a anticipar escenarios con inquietud.'],
                    ['REST', 'Inner Restlessness', 'Inquietud Interna', 'Difficulty unwinding or staying present.', 'Dificultad para relajarse o permanecer en el presente.'],
                    ['COPE', 'Calming Resources', 'Recursos de Regulación', 'Practices that help restore balance.', 'Prácticas que ayudan a recuperar la calma.'],
                ],
            ],
            [
                'slug' => 'burnout-check', 'category' => 'psychology_wellbeing', 'icon' => 'flame',
                'name_es' => 'Señales de Burnout Laboral', 'name_en' => 'Workplace Burnout Check',
                'short_es' => 'Explora señales de agotamiento laboral, desconexión y desgaste sostenido.',
                'short_en' => 'Explores signs of work exhaustion, detachment, and sustained fatigue.',
                'full_es' => 'Cuestionario orientativo sobre fatiga laboral, motivación y límites entre trabajo y descanso. No constituye diagnóstico médico ni psicológico.',
                'full_en' => 'Informational check on work fatigue, motivation, and work-rest boundaries. Not a medical or psychological diagnosis.',
                'obj_es' => 'Detectar señales tempranas de desgaste laboral y oportunidades de pausa.', 'obj_en' => 'Spot early signs of workplace exhaustion and recovery opportunities.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 7, 'algorithm' => 'weighted_trait', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => true,
                'dims' => [
                    ['EXH', 'Emotional Exhaustion', 'Agotamiento Energético', 'Persistent fatigue at the start or end of the workday.', 'Cansancio persistente asociado a la jornada laboral.'],
                    ['DET', 'Detachment', 'Desconexión', 'Loss of enthusiasm or cynicism toward tasks.', 'Pérdida de entusiasmo o distanciamiento con el trabajo.'],
                    ['EFF', 'Sense of Efficacy', 'Sensación de Logro', 'Feeling effective and valued in your role.', 'Percepción de eficacia y propósito en tus tareas.'],
                ],
            ],
            [
                'slug' => 'emotional-management', 'category' => 'psychology_wellbeing', 'icon' => 'activity',
                'name_es' => 'Gestión Emocional', 'name_en' => 'Emotional Management Style',
                'short_es' => 'Evalúa tus tendencias para reconocer, expresar y regular emociones en momentos difíciles.',
                'short_en' => 'Evaluates your tendencies for recognizing, expressing, and regulating emotions.',
                'full_es' => 'Descubre cómo transitas emociones intensas como la frustración, la tristeza o el entusiasmo, y qué estrategias fortalecen tu bienestar diario.',
                'full_en' => 'Discover how you navigate intense emotions like frustration, sadness, or excitement, and which habits strengthen daily wellbeing.',
                'obj_es' => 'Comprender tus estrategias habituales de regulación emocional.', 'obj_en' => 'Understand your habitual emotional regulation strategies.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 8, 'algorithm' => 'weighted_trait', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['ID', 'Emotional Clarity', 'Claridad Emocional', 'Naming what you feel with precision.', 'Identificar con claridad lo que sientes.'],
                    ['EXP', 'Healthy Expression', 'Expresión Saludable', 'Communicating feelings constructively.', 'Comunicar emociones de forma constructiva.'],
                    ['BAL', 'Adaptive Regulation', 'Regulación Adaptativa', 'Recovering composure after difficult moments.', 'Recuperar equilibrio tras momentos tensos.'],
                ],
            ],
            [
                'slug' => 'communication-styles', 'category' => 'psychology_wellbeing', 'icon' => 'message-circle',
                'name_es' => 'Estilos de Comunicación', 'name_en' => 'Communication Styles Assessment',
                'short_es' => 'Identifica tus preferencias al expresarte, escuchar y resolver conflictos.',
                'short_en' => 'Identifies your preferences in speaking, listening, and resolving conflicts.',
                'full_es' => 'Explora tu tendencia entre comunicación asertiva, directa, diplomática y reservada para mejorar tus conversaciones personales y laborales.',
                'full_en' => 'Explores your balance across assertive, direct, diplomatic, and reserved communication styles.',
                'obj_es' => 'Reconocer tu estilo comunicativo predominante y potenciar la asertividad.', 'obj_en' => 'Recognize your predominant communication style and strengthen assertiveness.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 7, 'algorithm' => 'dimension_percentage', 'result_template' => 'dimensions_donut', 'partner' => true, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['ASSER', 'Assertive', 'Asertivo', 'Clear, respectful, and balanced.', 'Claro, respetuoso y equilibrado.'],
                    ['DIR', 'Direct', 'Directo', 'Concise, firm, and action-oriented.', 'Conciso, firme y orientado a la acción.'],
                    ['DIPL', 'Diplomatic', 'Diplomático', 'Empathetic, tactful, and harmony-minded.', 'Empático, cuidadoso y orientado al acuerdo.'],
                    ['RES', 'Reserved', 'Reservado', 'Reflective, observant, and cautious.', 'Reflexivo, observador y prudente.'],
                ],
            ],
            [
                'slug' => 'defense-mechanisms', 'category' => 'psychology_wellbeing', 'icon' => 'shield',
                'name_es' => 'Mecanismos de Defensa', 'name_en' => 'Everyday Coping & Defense Patterns',
                'short_es' => 'Explora patrones habituales de respuesta automática ante situaciones difíciles o incómodas.',
                'short_en' => 'Explores habitual automatic response patterns during difficult situations.',
                'full_es' => 'Herramienta reflexiva para observar cómo te proteges emocionalmente frente a críticas, conflictos o incertidumbre (racionalización, humor, evitación o afrontamiento directo).',
                'full_en' => 'Reflective tool to observe how you protect yourself emotionally under criticism, conflict, or uncertainty.',
                'obj_es' => 'Identificar tus respuestas automáticas más frecuentes ante la tensión.', 'obj_en' => 'Identify your most frequent automatic coping responses.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 8, 'algorithm' => 'dimension_percentage', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['RAT', 'Rationalization', 'Racionalización', 'Analyzing situations logically to stay composed.', 'Analizar lógicamente para mantener distancia emocional.'],
                    ['HUM', 'Humor & Reframing', 'Humor y Reencuadre', 'Using perspective and levity to ease tension.', 'Usar perspectiva y humor para aliviar la tensión.'],
                    ['AVD', 'Avoidance', 'Evitación', 'Postponing uncomfortable conversations or feelings.', 'Postergar conversaciones o emociones incómodas.'],
                    ['ACT', 'Direct Coping', 'Afrontamiento Activo', 'Addressing challenges openly and constructively.', 'Abordar los desafíos de manera abierta y directa.'],
                ],
            ],

            // === 5. Entretenimiento y viralidad (6) ===
            [
                'slug' => 'fictional-character', 'category' => 'entertainment', 'icon' => 'smile',
                'name_es' => '¿Qué personaje de ficción eres?', 'name_en' => 'Which Fictional Archetype Are You?',
                'short_es' => 'Asigna un perfil de personaje icónico según tus decisiones, humor y personalidad.',
                'short_en' => 'Matches you with an iconic fictional character archetype based on your choices.',
                'full_es' => 'Test recreativo y entretenido que combina tus decisiones cotidianas con arquetipos clásicos de historias: el estratega, el aventurero, el mentor o el rebelde creativo.',
                'full_en' => 'Fun recreational quiz matching your everyday instincts with classic story archetypes: strategist, adventurer, mentor, or creative rebel.',
                'obj_es' => 'Descubrir de forma entretenida qué rol narrativo te representa mejor.', 'obj_en' => 'Discover in a fun way which story archetype fits you best.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 5, 'algorithm' => 'archetype_rule', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['HERO', 'The Adventurer', 'El Aventurero', 'Bold, spontaneous, and always ready for a quest.', 'Valiente, espontáneo y listo para cualquier desafío.'],
                    ['STRAT', 'The Mastermind', 'El Estratega', 'Clever, observant, and always three steps ahead.', 'Astuto, observador y siempre tres pasos adelante.'],
                    ['MENT', 'The Wise Mentor', 'El Mentor Sabio', 'Calm, loyal, and the voice everyone trusts.', 'Sereno, leal y el consejo en el que todos confían.'],
                    ['REBEL', 'The Creative Rebel', 'El Rebelde Creativo', 'Witty, original, and unafraid to bend the rules.', 'Ingenioso, original y libre de convencionalismos.'],
                ],
            ],
            [
                'slug' => 'mental-age', 'category' => 'entertainment', 'icon' => 'clock',
                'name_es' => '¿Qué edad mental tienes?', 'name_en' => 'What Is Your Mental Age?',
                'short_es' => 'Propone un resultado recreativo basado en tus hábitos, gustos y forma de ver la vida.',
                'short_en' => 'Offers a playful recreational result based on your habits and outlook on life.',
                'full_es' => 'Evaluación ligera y divertida que compara tu curiosidad, pragmatismo y estilo de disfrute con distintas etapas vitales.',
                'full_en' => 'Lighthearted quiz comparing your curiosity, pragmatism, and lifestyle preferences across playful life stages.',
                'obj_es' => 'Explorar de forma recreativa el estilo de energía con el que encaras el día a día.', 'obj_en' => 'Explore in a playful way the energy and perspective you bring to daily life.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 4, 'algorithm' => 'dimension_percentage', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['YOUTH', 'Playful Spirit (20s)', 'Espíritu Joven (20s)', 'Curious, energetic, and open to surprises.', 'Curioso, enérgico y abierto a sorpresas.'],
                    ['PRIME', 'Balanced Explorer (30s)', 'Equilibrio Activo (30s)', 'Focused, adaptable, and practical.', 'Enfocado, adaptable y práctico.'],
                    ['WISE', 'Old Soul (50+)', 'Alma Sabia (50+)', 'Calm, selective, and appreciative of simplicity.', 'Sereno, selectivo y amante de lo simple.'],
                ],
            ],
            [
                'slug' => 'types-of-intelligence', 'category' => 'entertainment', 'icon' => 'brain',
                'name_es' => 'Tipos de Inteligencia', 'name_en' => 'Types of Intelligence Explorer',
                'short_es' => 'Identifica tus áreas de habilidad predominantes: lógica, creativa, interpersonal y práctica.',
                'short_en' => 'Identifies your standout skill areas: logical, creative, interpersonal, and practical.',
                'full_es' => 'Descubre cómo aprendes más rápido y qué tipo de desafíos te resultan más naturales en el estudio, el trabajo y tus hobbies.',
                'full_en' => 'Discover how you learn fastest and which kinds of challenges feel most natural across study, work, and hobbies.',
                'obj_es' => 'Identificar tus formas predominantes de aprender y resolver problemas.', 'obj_en' => 'Identify your predominant ways of learning and solving problems.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 7, 'algorithm' => 'dimension_percentage', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['LOG', 'Logical-Analytical', 'Lógico-Analítica', 'Patterns, reasoning, and structured thinking.', 'Patrones, razonamiento y pensamiento estructurado.'],
                    ['LING', 'Verbal-Expressive', 'Lingüística-Expresiva', 'Language, storytelling, and persuasion.', 'Lenguaje, narrativa y comunicación.'],
                    ['VIS', 'Visual-Creative', 'Visual-Creativa', 'Imagery, design, and spatial intuition.', 'Imágenes, diseño e intuición espacial.'],
                    ['INTER', 'Interpersonal', 'Interpersonal', 'Reading people, empathy, and collaboration.', 'Comprensión de personas, empatía y trabajo en equipo.'],
                ],
            ],
            [
                'slug' => 'personality-archetype', 'category' => 'entertainment', 'icon' => 'sparkles',
                'name_es' => 'Arquetipo de Personalidad', 'name_en' => 'Personality Archetype Quiz',
                'short_es' => 'Identifica un arquetipo simbólico que representa tu energía, valores y estilo de vida.',
                'short_en' => 'Identifies a symbolic archetype representing your energy, values, and lifestyle.',
                'full_es' => 'Explora si tu forma de moverte por el mundo se alinea más con el Explorador, el Creador, el Guardián o el Sabio.',
                'full_en' => 'Explore whether your approach to life aligns most with the Explorer, Creator, Guardian, or Sage.',
                'obj_es' => 'Descubrir el arquetipo simbólico que mejor refleja tu estilo.', 'obj_en' => 'Discover the symbolic archetype that best reflects your style.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 6, 'algorithm' => 'archetype_rule', 'result_template' => 'dimensions_donut', 'partner' => false, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['EXPL', 'The Explorer', 'El Explorador', 'Driven by discovery, freedom, and new horizons.', 'Impulsado por el descubrimiento y la libertad.'],
                    ['CREA', 'The Creator', 'El Creador', 'Focused on imagination, craft, and originality.', 'Enfocado en la imaginación y la originalidad.'],
                    ['GUAR', 'The Guardian', 'El Guardián', 'Loyal, steady, and protective of loved ones.', 'Leal, constante y protector de los suyos.'],
                    ['SAGE', 'The Sage', 'El Sabio', 'Seeks truth, clarity, and deep understanding.', 'Busca claridad, aprendizaje y comprensión profunda.'],
                ],
            ],
            [
                'slug' => 'living-with-you', 'category' => 'entertainment', 'icon' => 'home',
                'name_es' => '¿Qué tan difícil es convivir contigo?', 'name_en' => 'How Easy Is It to Live With You?',
                'short_es' => 'Explora tus hábitos de orden, horarios, comunicación y convivencia cotidiana.',
                'short_en' => 'Explores your habits around tidiness, routines, communication, and shared living.',
                'full_es' => 'Test divertido y honesto sobre tus manías domésticas, tolerancia al desorden y estilo para compartir casa con pareja, amigos o familia.',
                'full_en' => 'Playful, honest quiz about household habits, tidiness, and sharing space with partners, roommates, or family.',
                'obj_es' => 'Descubrir tus puntos fuertes y desafíos al convivir con otras personas.', 'obj_en' => 'Discover your strengths and quirks when living with others.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 5, 'algorithm' => 'weighted_trait', 'result_template' => 'dimensions_donut', 'partner' => true, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['ORD', 'Order & Habits', 'Orden y Rutinas', 'Consistency with shared spaces and chores.', 'Constancia con el orden y tareas compartidas.'],
                    ['FLEX', 'Flexibility', 'Flexibilidad', 'Ease adapting to others’ schedules and quirks.', 'Facilidad para adaptarse a ritmos ajenos.'],
                    ['COMM', 'Home Communication', 'Diálogo en Casa', 'Addressing everyday friction with humor and respect.', 'Resolver roces cotidianos con respeto y buen humor.'],
                ],
            ],
            [
                'slug' => 'red-and-green-flags', 'category' => 'entertainment', 'icon' => 'heart',
                'name_es' => 'Banderas Rojas y Verdes', 'name_en' => 'Red Flags & Green Flags',
                'short_es' => 'Identifica comportamientos positivos (green flags) y señales de alerta (red flags) en vínculos.',
                'short_en' => 'Identifies positive relationship habits (green flags) and warning signs (red flags).',
                'full_es' => 'Explora de forma clara y entretenida tus fortalezas relacionales y pequeños hábitos que vale la pena pulir al conocer gente nueva.',
                'full_en' => 'Explores in an engaging way your relationship green flags and small habits worth polishing when meeting new people.',
                'obj_es' => 'Reconocer tus mejores cualidades relacionales y posibles puntos ciegos.', 'obj_en' => 'Recognize your strongest relationship qualities and blind spots.',
                'inst_es' => $instEs, 'inst_en' => $instEn, 'minutes' => 5, 'algorithm' => 'dimension_percentage', 'result_template' => 'dimensions_donut', 'partner' => true, 'age_gate' => false, 'clinical' => false,
                'dims' => [
                    ['GREEN', 'Green Flags', 'Banderas Verdes', 'Empathy, reliability, and clear communication.', 'Empatía, coherencia y comunicación clara.'],
                    ['YELLOW', 'Work in Progress', 'Banderas Amarillas', 'Habits that benefit from mindful awareness.', 'Hábitos cotidianos que mejoran con atención consciente.'],
                    ['RED', 'Watch-Out Patterns', 'Señales de Alerta', 'Reactions worth rethinking before they create friction.', 'Reacciones que conviene revisar para evitar roces.'],
                ],
            ],
        ];
    }
}

