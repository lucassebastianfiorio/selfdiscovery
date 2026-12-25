<?php
declare(strict_types=1);

namespace App\Engine;

use App\Core\Database;

/**
 * Universal, deterministic, version-aware Interpretation Engine for ALL SelfDiscovery tests.
 *
 * Builds both:
 *  - Free personalized summary (profile name, highlights, mini dimension map, 1 strength, 1 friction)
 *  - Full deep report (Sections A-I: Profile, Dimension Map, Band-Matched Deep Analysis,
 *    Pairwise Combinations, Strengths, Structured Friction Points, Practical Guide,
 *    Personalized 7-Day Action Plan, and First-Person Personal Manual).
 *
 * Uses admin-editable DB rules (test_dimension_bands, test_combination_rules,
 * test_profile_archetypes, test_action_items) when configured for a version, and falls back
 * gracefully to grounded, non-repetitive, level-aware synthesis for any test without custom rules.
 *
 * Strict rule: internal dimension codes (e.g. FL, OR, W, T1) are NEVER exposed in user-facing text.
 */
final class InterpretationEngine
{
    public static function loadVersionRules(int $versionId): array
    {
        if ($versionId <= 0) {
            return ['bands' => [], 'combinations' => [], 'profiles' => [], 'actions' => []];
        }

        return [
            'bands'        => Database::fetchAll('SELECT * FROM test_dimension_bands WHERE test_version_id = ? ORDER BY dimension_code ASC, min_pct ASC', [$versionId]),
            'combinations' => Database::fetchAll('SELECT * FROM test_combination_rules WHERE test_version_id = ? ORDER BY priority ASC, id ASC', [$versionId]),
            'profiles'     => Database::fetchAll('SELECT * FROM test_profile_archetypes WHERE test_version_id = ? ORDER BY priority ASC, id ASC', [$versionId]),
            'actions'      => Database::fetchAll('SELECT * FROM test_action_items WHERE test_version_id = ? ORDER BY priority ASC, id ASC', [$versionId]),
        ];
    }

    /**
     * Pure deterministic report builder (usable both in production and in CLI tests without DB).
     *
     * @param array<string, int|float>          $percentages  code => 0..100
     * @param array<string, array<string,mixed>> $dimensions  code => [code, name_es, name_en, short_label_es, short_label_en, color_hex, teaser_es, teaser_en, full_es, full_en]
     * @param array<string, array<int, array<string,mixed>>> $rules  bands, combinations, profiles, actions
     */
    public static function buildReport(
        string $testSlug,
        string $testTitle,
        string $lang,
        array $percentages,
        array $dimensions,
        string $primaryCode,
        ?string $secondaryCode,
        array $rules = []
    ): array {
        $isEs = $lang === 'es';
        $bandsByDim = [];
        foreach (($rules['bands'] ?? []) as $b) {
            $bandsByDim[(string)$b['dimension_code']][] = $b;
        }

        // 1. Build enriched, ranked dimension profiles (never exposing raw codes in labels)
        $ranked = [];
        foreach ($dimensions as $code => $d) {
            $c = (string)$code;
            $pct = max(0, min(100, (int)($percentages[$c] ?? 0)));
            $name = trim((string)($isEs ? ($d['name_es'] ?? '') : ($d['name_en'] ?? '')));
            if ($name === '') {
                $name = trim((string)($isEs ? ($d['short_label_es'] ?? '') : ($d['short_label_en'] ?? '')));
            }
            if ($name === '') {
                $name = $isEs ? 'Dimensión evaluada' : 'Evaluated dimension';
            }
            $shortLabel = trim((string)($isEs ? ($d['short_label_es'] ?? $name) : ($d['short_label_en'] ?? $name)));
            $teaser = trim((string)($isEs ? ($d['teaser_es'] ?? '') : ($d['teaser_en'] ?? '')));
            $fullSnap = is_array($d[$isEs ? 'full_es' : 'full_en'] ?? null) ? $d[$isEs ? 'full_es' : 'full_en'] : [];

            $matchedBand = self::matchBand($bandsByDim[$c] ?? [], $pct);
            $levelCode = $matchedBand !== null
                ? (string)$matchedBand['level_code']
                : self::defaultLevel($pct);

            $ranked[] = [
                'code'        => $c,
                'name'        => $name,
                'short_label' => $shortLabel,
                'percentage'  => $pct,
                'level_code'  => $levelCode,
                'level_label' => self::levelLabel($levelCode, $isEs),
                'color_hex'   => (string)($d['color_hex'] ?? '#6258E8'),
                'icon_svg'    => (string)($d['icon_svg'] ?? ''),
                'teaser'      => $teaser,
                'band'        => $matchedBand,
                'full_snap'   => $fullSnap,
            ];
        }

        usort($ranked, static function (array $a, array $b) use ($primaryCode): int {
            if ($a['percentage'] !== $b['percentage']) {
                return $b['percentage'] <=> $a['percentage'];
            }
            if ($a['code'] === $primaryCode) {
                return -1;
            }
            if ($b['code'] === $primaryCode) {
                return 1;
            }
            return strcmp($a['name'], $b['name']);
        });

        $byCode = [];
        foreach ($ranked as $idx => &$item) {
            $item['rank'] = $idx + 1;
            $item['relevance'] = $idx === 0
                ? 'primary'
                : ($idx === 1 ? 'secondary' : ($idx === count($ranked) - 1 ? 'lowest' : 'middle'));
            $byCode[$item['code']] = $item;
        }
        unset($item);

        $top = $byCode[$primaryCode] ?? ($ranked[0] ?? null);
        $second = ($secondaryCode !== null && $secondaryCode !== '' && isset($byCode[$secondaryCode]) && $secondaryCode !== ($top['code'] ?? ''))
            ? $byCode[$secondaryCode]
            : ($ranked[1] ?? $top);
        $lowest = !empty($ranked) ? $ranked[count($ranked) - 1] : $top;

        $pctValues = array_map(static fn(array $r): int => $r['percentage'], $ranked);
        $maxPct = !empty($pctValues) ? max($pctValues) : 0;
        $minPct = !empty($pctValues) ? min($pctValues) : 0;
        $spread = $maxPct - $minPct;

        // 2. Resolve general profile (DB archetypes first, deterministic geometry fallback)
        $profile = self::resolveProfile($rules['profiles'] ?? [], $byCode, $top, $second, $lowest, $maxPct, $minPct, $spread, $testTitle, $isEs);

        // 3. Build band-matched deep analysis per dimension (no repeated text across dimensions)
        $deepDimensions = [];
        foreach ($ranked as $dim) {
            $deepDimensions[] = self::buildDimensionAnalysis($dim, $isEs);
        }

        // 4. Evaluate pairwise combination rules + grounded fallback pairs
        $combinations = self::resolveCombinations($rules['combinations'] ?? [], $byCode, $top, $second, $lowest, $isEs);

        // 5. Collect deduplicated strengths, structured friction points, and practical guide
        $strengths = self::collectStrengths($deepDimensions, $combinations, $profile, $isEs);
        $frictions = self::collectFrictions($deepDimensions, $combinations, $ranked, $isEs);
        $practicalGuide = self::buildPracticalGuide($profile, $top, $second, $lowest, $combinations, $frictions, $testSlug, $isEs);

        // 6. Build personalized, non-repetitive 7-Day Action Plan
        $sevenDayPlan = self::buildSevenDayPlan($rules['actions'] ?? [], $ranked, $frictions, $isEs);

        // 7. Build First-Person Personal Manual ("Cómo convivir conmigo" / "Mi Manual Personal")
        $personalManual = self::buildPersonalManual($testSlug, $testTitle, $profile, $top, $second, $lowest, $strengths, $frictions, $isEs);

        // 8. Build Free Summary (distinct, responsive to actual scores, zero Full leakage)
        $freeHighlights = array_slice($profile['traits'], 0, 3);
        if (empty($freeHighlights) && $top !== null) {
            $freeHighlights[] = $isEs
                ? "Tu tendencia más marcada aparece en {$top['name']} ({$top['percentage']}% · nivel {$top['level_label']})."
                : "Your clearest tendency appears in {$top['name']} ({$top['percentage']}% · {$top['level_label']} level).";
            if ($second !== null && $second['code'] !== $top['code']) {
                $freeHighlights[] = $isEs
                    ? "Como rasgo complementario destaca {$second['name']} ({$second['percentage']}%)."
                    : "As a complementary trait, {$second['name']} stands out ({$second['percentage']}%).";
            }
            if ($lowest !== null && $lowest['code'] !== $top['code']) {
                $freeHighlights[] = $isEs
                    ? "Tu menor intensidad se observa en {$lowest['name']} ({$lowest['percentage']}%)."
                    : "Your lowest intensity appears in {$lowest['name']} ({$lowest['percentage']}%).";
            }
        }

        $freeMiniMap = array_map(static fn(array $d): array => [
            'name'        => $d['name'],
            'short_label' => $d['short_label'],
            'percentage'  => $d['percentage'],
            'level_code'  => $d['level_code'],
            'level_label' => $d['level_label'],
            'color_hex'   => $d['color_hex'],
        ], $ranked);

        $freeSummary = [
            'profile_name'        => $profile['name'],
            'profile_description' => $profile['description'],
            'primary_name'        => $top['name'] ?? '',
            'primary_level'       => $top['level_label'] ?? '',
            'primary_percentage'  => $top['percentage'] ?? 0,
            'highlights'          => $freeHighlights,
            'mini_map'            => $freeMiniMap,
            'top_strength'        => $strengths[0] ?? '',
            'top_friction'        => !empty($frictions[0]['what']) ? $frictions[0]['what'] : '',
        ];

        return [
            'free_summary' => $freeSummary,
            'full_report'  => [
                'profile'          => $profile,
                'dimensions'       => $deepDimensions,
                'combinations'     => $combinations,
                'strengths'        => $strengths,
                'frictions'        => $frictions,
                'practical_guide'  => $practicalGuide,
                'seven_day_plan'   => $sevenDayPlan,
                'personal_manual'  => $personalManual,
                'methodology_note' => $isEs
                    ? 'Nota metodológica: los porcentajes reflejan la intensidad relativa de tus respuestas dentro de cada dimensión evaluada (escala 0–100), no una calificación, un diagnóstico clínico ni una comparación estadística con otras personas. Una puntuación alta o baja representa una preferencia o tendencia situacional, no un defecto.'
                    : 'Methodological note: percentages reflect the relative intensity of your responses within each evaluated dimension (0–100 scale), not a grade, a clinical diagnosis, or a normative comparison against other people. A higher or lower score reflects a preference or situational tendency, not a flaw.',
            ],
        ];
    }

    private static function defaultLevel(int $pct): string
    {
        if ($pct <= 33) {
            return 'low';
        }
        if ($pct <= 66) {
            return 'moderate';
        }
        return 'high';
    }

    private static function levelLabel(string $level, bool $isEs): string
    {
        return match ($level) {
            'low'      => $isEs ? 'Bajo' : 'Low',
            'high'     => $isEs ? 'Alto' : 'High',
            default    => $isEs ? 'Moderado' : 'Moderate',
        };
    }

    private static function matchBand(array $bands, int $pct): ?array
    {
        foreach ($bands as $b) {
            if ($pct >= (int)$b['min_pct'] && $pct <= (int)$b['max_pct']) {
                return $b;
            }
        }
        return null;
    }

    private static function decodeList($raw): array
    {
        if (is_array($raw)) {
            return array_values(array_filter(array_map(static fn($x): string => trim((string)$x), $raw), static fn(string $s): bool => $s !== ''));
        }
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $dec = json_decode($raw, true);
        if (!is_array($dec)) {
            return [];
        }
        return array_values(array_filter(array_map(static fn($x): string => trim((string)$x), $dec), static fn(string $s): bool => $s !== ''));
    }

    private static function resolveProfile(
        array $archetypes,
        array $byCode,
        ?array $top,
        ?array $second,
        ?array $lowest,
        int $maxPct,
        int $minPct,
        int $spread,
        string $testTitle,
        bool $isEs
    ): array {
        foreach ($archetypes as $arch) {
            $conds = is_array($arch['conditions_json'] ?? null)
                ? $arch['conditions_json']
                : (json_decode((string)($arch['conditions_json'] ?? '{}'), true) ?: []);

            if (self::matchesProfileConditions($conds, $byCode, $top, $maxPct, $minPct, $spread)) {
                return [
                    'slug'             => (string)$arch['slug'],
                    'name'             => (string)($isEs ? $arch['name_es'] : $arch['name_en']),
                    'description'      => (string)($isEs ? $arch['description_es'] : $arch['description_en']),
                    'traits'           => self::decodeList($arch[$isEs ? 'traits_json_es' : 'traits_json_en'] ?? null),
                    'needs'            => self::decodeList($arch[$isEs ? 'needs_json_es' : 'needs_json_en'] ?? null),
                    'friction_triggers'=> self::decodeList($arch[$isEs ? 'friction_triggers_json_es' : 'friction_triggers_json_en'] ?? null),
                ];
            }
        }

        // Grounded deterministic fallback when no custom archetype matched
        $topName = $top['name'] ?? ($isEs ? 'tu dimensión principal' : 'your primary dimension');
        $secName = ($second !== null && $top !== null && $second['code'] !== $top['code']) ? $second['name'] : '';
        $lowName = ($lowest !== null && $top !== null && $lowest['code'] !== $top['code']) ? $lowest['name'] : '';

        if ($minPct >= 40 && $maxPct <= 60 && $spread <= 15) {
            return [
                'slug'        => 'balanced-neutral',
                'name'        => $isEs ? 'Perfil Equilibrado y Situacional' : 'Balanced & Situational Profile',
                'description' => $isEs
                    ? "Tus respuestas en {$testTitle} se mantienen en una franja intermedia y equilibrada (entre {$minPct}% y {$maxPct}%). Esto sugiere que no operas desde extremos rígidos, sino que ajustas tu comportamiento según el contexto y las personas involucradas."
                    : "Your responses in {$testTitle} sit in a balanced middle range ({$minPct}% to {$maxPct}%). This suggests you rarely operate from rigid extremes and tend to adapt your style depending on context and the people involved.",
                'traits'      => $isEs
                    ? ['Flexibilidad para leer el contexto antes de reaccionar.', 'Poca tendencia a posturas rígidas o extremas.', "Ligera inclinación hacia {$topName} cuando necesitas tomar iniciativa."]
                    : ['Flexibility to read the context before reacting.', 'Low tendency toward rigid or extreme stances.', "Slight lean toward {$topName} when stepping into action."],
                'needs'       => $isEs
                    ? ['Acuerdos claros que eviten ambigüedad en los momentos de mayor demanda.', 'Espacios de conversación abierta donde puedas expresar prioridades concretas.']
                    : ['Clear agreements that prevent ambiguity during busier periods.', 'Open check-ins where you can voice concrete priorities.'],
                'friction_triggers' => $isEs
                    ? ['Expectativas implícitas que nadie aclaró de antemano.', 'Entornos excesivamente rígidos o impredecibles sin diálogo.']
                    : ['Unspoken expectations nobody clarified upfront.', 'Environments that are overly rigid or unpredictable without dialogue.'],
            ];
        }

        if ($maxPct <= 38) {
            return [
                'slug'        => 'low-intensity-reflective',
                'name'        => $isEs ? 'Perfil de Baja Activación y Cautela' : 'Low-Intensity & Measured Profile',
                'description' => $isEs
                    ? "Tus puntuaciones se mantienen bajas en la mayoría de las dimensiones evaluadas (máximo {$maxPct}% en {$topName}). Esto puede indicar un estilo reservado, moderado o selectivo, donde solo activas estas dinámicas en situaciones muy específicas."
                    : "Your scores stay relatively low across most evaluated dimensions (peaking at {$maxPct}% in {$topName}). This points to a measured, selective style where these patterns emerge mainly in specific contexts.",
                'traits'      => $isEs
                    ? ['Estilo contenido que evita reacciones desproporcionadas.', 'Selectividad al decidir en qué dinámicas involucrarte.', "Mayor afinidad relativa con {$topName} frente al resto de dimensiones."]
                    : ['Measured style that avoids overreacting.', 'Selectivity in deciding which dynamics to invest energy in.', "Relatively stronger affinity with {$topName} compared to other areas."],
                'needs'       => $isEs
                    ? ['Ritmo tranquilo para procesar cambios sin presión inmediata.', 'Claridad sobre qué aspectos sí son prioritarios para ti.']
                    : ['A steady pace to process changes without immediate pressure.', 'Clarity on which priorities matter most to you.'],
                'friction_triggers' => $isEs
                    ? ['Demandas urgentes o intensidad constante sin margen de pausa.', 'Malentendidos por interpretar tu reserva como desinterés.']
                    : ['Constant urgency without breathing room.', 'Others mistaking your reserve for lack of interest.'],
            ];
        }

        if ($spread >= 25 || $secName === '') {
            return [
                'slug'        => 'dominant-focus',
                'name'        => $isEs ? "Perfil Enfocado en {$topName}" : "{$topName}-Focused Profile",
                'description' => $isEs
                    ? "{$topName} ({$top['percentage']}%) marca claramente el eje central de tu perfil en {$testTitle}, con una diferencia notable respecto a {$lowName} ({$lowest['percentage']}%). Tus decisiones y hábitos cotidianos suelen apoyarse primero en esta tendencia."
                    : "{$topName} ({$top['percentage']}%) clearly anchors your profile in {$testTitle}, standing well above {$lowName} ({$lowest['percentage']}%). Your everyday habits and decisions tend to draw first from this tendency.",
                'traits'      => $isEs
                    ? ["Prioridad clara y consistente en {$topName}.", "Criterio definido sobre lo que te hace sentir cómodo/a.", $lowName !== '' ? "Menor foco natural en {$lowName}, lo que conviene equilibrar con acuerdos." : 'Estilo reconocible para quienes interactúan contigo.']
                    : ["Clear, consistent emphasis on {$topName}.", 'Defined awareness of what helps you feel grounded.', $lowName !== '' ? "Less natural emphasis on {$lowName}, which benefits from explicit agreements." : 'A recognizable style for the people around you.'],
                'needs'       => $isEs
                    ? ["Respeto por tu forma de gestionar {$topName}.", 'Diálogo práctico para compensar diferencias en áreas menos prioritarias para ti.']
                    : ["Respect for how you approach {$topName}.", 'Practical dialogue to bridge differences in lower-priority areas.'],
                'friction_triggers' => $isEs
                    ? ["Choque con personas que operan con el criterio opuesto en {$topName}.", 'Tensiones cuando se asume que todos comparten tus mismas prioridades.']
                    : ["Friction with people who hold opposite expectations around {$topName}.", 'Tension when unspoken assumptions replace clear agreements.'],
            ];
        }

        return [
            'slug'        => 'dual-blend',
            'name'        => $isEs ? "Perfil Combinado: {$topName} + {$secName}" : "Combined Profile: {$topName} + {$secName}",
            'description' => $isEs
                ? "Tu perfil en {$testTitle} combina principalmente {$topName} ({$top['percentage']}%) con {$secName} ({$second['percentage']}%). Esta combinación aporta matices propios: integras ambas tendencias según el momento, mientras mantienes menor intensidad en {$lowName} ({$lowest['percentage']}%)."
                : "Your profile in {$testTitle} blends {$topName} ({$top['percentage']}%) with {$secName} ({$second['percentage']}%). Together these tendencies give you a nuanced style, while {$lowName} ({$lowest['percentage']}%) plays a quieter role.",
            'traits'      => $isEs
                ? ["Equilibrio activo entre {$topName} y {$secName}.", 'Capacidad de responder con más de un recurso ante situaciones cotidianas.', "Menor peso relativo en {$lowName}, útil de observar en momentos de tensión."]
                : ["Active interplay between {$topName} and {$secName}.", 'Ability to draw on more than one resource in daily situations.', "Quieter emphasis on {$lowName}, worth watching during higher-stress moments."],
            'needs'       => $isEs
                ? ["Espacio para expresar tanto {$topName} como {$secName} sin contradicción.", 'Acuerdos simples que traduzcan tus prioridades en hábitos concretos.']
                : ["Room to honor both {$topName} and {$secName} without friction.", 'Simple agreements that turn priorities into concrete habits.'],
            'friction_triggers' => $isEs
                ? ["Tensiones cuando {$topName} y {$secName} tiran en direcciones distintas.", 'Desgaste acumulado si no comunicas a tiempo qué necesitas priorizar.']
                : ["Internal tug-of-war when {$topName} and {$secName} pull in different directions.", 'Gradual fatigue if priorities are not voiced early.'],
        ];
    }

    private static function matchesProfileConditions(array $conds, array $byCode, ?array $top, int $maxPct, int $minPct, int $spread): bool
    {
        if (empty($conds)) {
            return false;
        }
        if (isset($conds['primary']) && ($top['code'] ?? '') !== (string)$conds['primary']) {
            return false;
        }
        if (isset($conds['max_spread']) && $spread > (int)$conds['max_spread']) {
            return false;
        }
        if (isset($conds['min_all']) && $minPct < (int)$conds['min_all']) {
            return false;
        }
        if (isset($conds['max_all']) && $maxPct > (int)$conds['max_all']) {
            return false;
        }
        if (!empty($conds['dims']) && is_array($conds['dims'])) {
            foreach ($conds['dims'] as $code => $range) {
                if (!isset($byCode[$code])) {
                    return false;
                }
                $p = (int)$byCode[$code]['percentage'];
                if (isset($range['min']) && $p < (int)$range['min']) {
                    return false;
                }
                if (isset($range['max']) && $p > (int)$range['max']) {
                    return false;
                }
            }
        }
        return true;
    }

    private static function buildDimensionAnalysis(array $dim, bool $isEs): array
    {
        $b = $dim['band'];
        $snap = $dim['full_snap'];
        $name = $dim['name'];
        $pct = $dim['percentage'];
        $level = $dim['level_code'];

        if ($b !== null) {
            $bandTitle = (string)($isEs ? $b['title_es'] : $b['title_en']);
            $meaning   = (string)($isEs ? $b['summary_es'] : $b['summary_en']);
            $examples  = self::decodeList($b[$isEs ? 'daily_examples_json_es' : 'daily_examples_json_en'] ?? null);
            $strengths = self::decodeList($b[$isEs ? 'strengths_json_es' : 'strengths_json_en'] ?? null);
            $frictions = self::decodeList($b[$isEs ? 'frictions_json_es' : 'frictions_json_en'] ?? null);
            $recs      = self::decodeList($b[$isEs ? 'recommendations_json_es' : 'recommendations_json_en'] ?? null);
        } else {
            $bandTitle = match ($level) {
                'high'  => $isEs ? "{$name}: presencia alta ({$pct}%)" : "{$name}: high presence ({$pct}%)",
                'low'   => $isEs ? "{$name}: presencia baja ({$pct}%)" : "{$name}: low presence ({$pct}%)",
                default => $isEs ? "{$name}: presencia equilibrada ({$pct}%)" : "{$name}: balanced presence ({$pct}%)",
            };
            $meaning = match ($level) {
                'high' => !empty($snap['overview'])
                    ? (string)$snap['overview']
                    : ($isEs
                        ? "Obtuviste una puntuación alta ({$pct}%) en {$name}. Esta tendencia suele activarse con facilidad en tu rutina y pesa con fuerza en cómo interpretas las situaciones cotidianas."
                        : "You scored high ({$pct}%) on {$name}. This tendency activates readily in your routine and strongly shapes how you interpret everyday situations."),
                'low' => $isEs
                    ? "Tu puntuación en {$name} es baja ({$pct}%). Esto indica que esta dimensión no suele ser tu motor principal ni tu primera respuesta habitual, lo cual puede darte ligereza en algunos contextos y pedir atención consciente cuando otra persona sí la prioriza."
                    : "Your score on {$name} is low ({$pct}%). This suggests this dimension is not your primary driver or first instinct, which can offer ease in some moments while inviting awareness when others prioritize it.",
                default => $isEs
                    ? "Tu puntuación en {$name} se ubica en un nivel moderado ({$pct}%). Muestras flexibilidad para apoyarte en esta dimensión cuando la situación lo requiere sin volverte rígido/a."
                    : "Your score on {$name} sits in the moderate range ({$pct}%). You show flexibility to draw on this dimension when a situation calls for it without becoming rigid.",
            };
            $examples = [];
            $strengths = ($level !== 'low' && !empty($snap['strengths']) && is_array($snap['strengths']))
                ? array_slice(array_values($snap['strengths']), 0, 2)
                : [];
            $frictions = !empty($snap['growth_areas']) && is_array($snap['growth_areas'])
                ? array_slice(array_values($snap['growth_areas']), 0, 2)
                : [];
            $recs = !empty($snap['recommendations']) && is_array($snap['recommendations'])
                ? array_slice(array_values($snap['recommendations']), 0, 2)
                : [];
        }

        $relevanceLabel = match ($dim['relevance']) {
            'primary'   => $isEs ? 'Dimensión predominante' : 'Predominant dimension',
            'secondary' => $isEs ? 'Dimensión complementaria' : 'Complementary dimension',
            'lowest'    => $isEs ? 'Menor intensidad relativa' : 'Lowest relative intensity',
            default     => $isEs ? 'Dimensión intermedia' : 'Supporting dimension',
        };

        return [
            'code'            => $dim['code'],
            'name'            => $name,
            'short_label'     => $dim['short_label'],
            'percentage'      => $pct,
            'level_code'      => $level,
            'level_label'     => $dim['level_label'],
            'rank'            => $dim['rank'],
            'relevance'       => $dim['relevance'],
            'relevance_label' => $relevanceLabel,
            'color_hex'       => $dim['color_hex'],
            'icon_svg'        => $dim['icon_svg'],
            'teaser'          => $dim['teaser'],
            'band_title'      => $bandTitle,
            'meaning'         => $meaning,
            'daily_examples'  => $examples,
            'strengths'       => $strengths,
            'frictions'       => $frictions,
            'recommendations' => $recs,
        ];
    }

    private static function resolveCombinations(array $rules, array $byCode, ?array $top, ?array $second, ?array $lowest, bool $isEs): array
    {
        $matched = [];
        $usedPairs = [];

        foreach ($rules as $r) {
            $a = (string)$r['dim_a_code'];
            $b = (string)$r['dim_b_code'];
            if (!isset($byCode[$a], $byCode[$b])) {
                continue;
            }
            $pa = (int)$byCode[$a]['percentage'];
            $pb = (int)$byCode[$b]['percentage'];
            if ($pa >= (int)$r['min_a'] && $pa <= (int)$r['max_a']
                && $pb >= (int)$r['min_b'] && $pb <= (int)$r['max_b']) {
                $pairKey = $a < $b ? "{$a}:{$b}" : "{$b}:{$a}";
                if (isset($usedPairs[$pairKey])) {
                    continue;
                }
                $usedPairs[$pairKey] = true;
                $matched[] = [
                    'dim_a_name'      => $byCode[$a]['name'],
                    'dim_a_pct'       => $pa,
                    'dim_b_name'      => $byCode[$b]['name'],
                    'dim_b_pct'       => $pb,
                    'title'           => (string)($isEs ? $r['title_es'] : $r['title_en']),
                    'interpretation'  => (string)($isEs ? $r['interpretation_es'] : $r['interpretation_en']),
                    'strengths'       => self::decodeList($r[$isEs ? 'strengths_json_es' : 'strengths_json_en'] ?? null),
                    'frictions'       => self::decodeList($r[$isEs ? 'frictions_json_es' : 'frictions_json_en'] ?? null),
                    'recommendations' => self::decodeList($r[$isEs ? 'recommendations_json_es' : 'recommendations_json_en'] ?? null),
                ];
                if (count($matched) >= 3) {
                    break;
                }
            }
        }

        // Grounded fallback for Primary + Secondary and Primary + Lowest if < 2 explicit rules matched
        if (count($matched) < 2 && $top !== null && $second !== null && $top['code'] !== $second['code']) {
            $pk = $top['code'] < $second['code'] ? "{$top['code']}:{$second['code']}" : "{$second['code']}:{$top['code']}";
            if (!isset($usedPairs[$pk])) {
                $usedPairs[$pk] = true;
                $matched[] = [
                    'dim_a_name'      => $top['name'],
                    'dim_a_pct'       => $top['percentage'],
                    'dim_b_name'      => $second['name'],
                    'dim_b_pct'       => $second['percentage'],
                    'title'           => $isEs ? "Sinergia principal: {$top['name']} y {$second['name']}" : "Core Synergy: {$top['name']} & {$second['name']}",
                    'interpretation'  => $isEs
                        ? "Tus dos dimensiones más presentes ({$top['name']} con {$top['percentage']}% y {$second['name']} con {$second['percentage']}%) suelen actuar en conjunto. Cuando ambas están alineadas, tus decisiones se sienten coherentes; si una exige más atención bajo estrés, puede desplazar temporalmente a la otra."
                        : "Your two most active dimensions ({$top['name']} at {$top['percentage']}% and {$second['name']} at {$second['percentage']}%) tend to operate together. When aligned, your choices feel coherent; under stress, one may temporarily crowd out the other.",
                    'strengths'       => [$isEs ? "Capacidad para combinar {$top['name']} con {$second['name']} en decisiones cotidianas." : "Ability to pair {$top['name']} with {$second['name']} in daily decisions."],
                    'frictions'       => [$isEs ? "Posible sobrecarga si intentas sostener un estándar alto en ambas áreas a la vez sin pausas." : "Potential overload if you push both areas at peak intensity without pausing."],
                    'recommendations' => [$isEs ? "Define de antemano cuál de las dos priorizarás en días de mayor exigencia." : "Decide ahead of time which of the two takes priority on higher-stress days."],
                ];
            }
        }

        if (count($matched) < 2 && $top !== null && $lowest !== null && $lowest['code'] !== $top['code'] && ($top['percentage'] - $lowest['percentage']) >= 15) {
            $pk = $top['code'] < $lowest['code'] ? "{$top['code']}:{$lowest['code']}" : "{$lowest['code']}:{$top['code']}";
            if (!isset($usedPairs[$pk])) {
                $matched[] = [
                    'dim_a_name'      => $top['name'],
                    'dim_a_pct'       => $top['percentage'],
                    'dim_b_name'      => $lowest['name'],
                    'dim_b_pct'       => $lowest['percentage'],
                    'title'           => $isEs ? "Contraste clave: {$top['name']} frente a {$lowest['name']}" : "Key Contrast: {$top['name']} vs. {$lowest['name']}",
                    'interpretation'  => $isEs
                        ? "Existe una brecha clara entre {$top['name']} ({$top['percentage']}%) y {$lowest['name']} ({$lowest['percentage']}%). Este contraste suele explicar qué te resulta natural y qué situaciones requieren un esfuerzo deliberado o acuerdos explícitos con otras personas."
                        : "There is a clear contrast between {$top['name']} ({$top['percentage']}%) and {$lowest['name']} ({$lowest['percentage']}%). This gap often explains what feels effortless to you versus what calls for deliberate habits or clear agreements.",
                    'strengths'       => [$isEs ? "Claridad sobre tus prioridades naturales sin dispersar energía." : "Clarity on your natural priorities without spreading energy thin."],
                    'frictions'       => [$isEs ? "Posibles malentendidos con personas que valoran mucho {$lowest['name']}." : "Possible misunderstandings with people who place high value on {$lowest['name']}."],
                    'recommendations' => [$isEs ? "Acuerda un mínimo práctico y sostenible en {$lowest['name']} para evitar roces innecesarios." : "Agree on a small, sustainable baseline around {$lowest['name']} to prevent avoidable friction."],
                ];
            }
        }

        return $matched;
    }

    private static function collectStrengths(array $deepDims, array $combinations, array $profile, bool $isEs): array
    {
        $pool = [];
        foreach ($combinations as $c) {
            foreach ($c['strengths'] as $s) {
                $pool[] = $s;
            }
        }
        foreach ($deepDims as $d) {
            if ($d['level_code'] === 'high' || $d['rank'] <= 2) {
                foreach ($d['strengths'] as $s) {
                    $pool[] = $s;
                }
            }
        }
        if (empty($pool)) {
            foreach ($profile['traits'] as $t) {
                $pool[] = $t;
            }
        }
        $unique = self::dedupeStrings($pool);
        if (empty($unique)) {
            $unique[] = $isEs
                ? 'Disposición a observar tus propios hábitos con perspectiva para construir acuerdos más claros.'
                : 'Willingness to reflect on your everyday habits to build clearer agreements.';
        }
        return array_slice($unique, 0, 5);
    }

    private static function collectFrictions(array $deepDims, array $combinations, array $ranked, bool $isEs): array
    {
        $cards = [];
        $seen = [];

        foreach ($combinations as $c) {
            foreach ($c['frictions'] as $f) {
                $key = mb_strtolower($f);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $cards[] = [
                    'title'      => $c['title'],
                    'what'       => $f,
                    'why'        => $isEs
                        ? "Suele aparecer cuando interactúan {$c['dim_a_name']} ({$c['dim_a_pct']}%) y {$c['dim_b_name']} ({$c['dim_b_pct']}%)."
                        : "Often surfaces when {$c['dim_a_name']} ({$c['dim_a_pct']}%) interacts with {$c['dim_b_name']} ({$c['dim_b_pct']}%).",
                    'prevention' => $c['recommendations'][0] ?? ($isEs ? 'Conversar expectativas concretas antes de que el desgaste se acumule.' : 'Talk through concrete expectations before tension builds up.'),
                ];
                if (count($cards) >= 4) {
                    return $cards;
                }
            }
        }

        foreach ($deepDims as $d) {
            if ($d['level_code'] === 'low' || $d['level_code'] === 'high') {
                foreach ($d['frictions'] as $f) {
                    $key = mb_strtolower($f);
                    if (isset($seen[$key])) {
                        continue;
                    }
                    $seen[$key] = true;
                    $cards[] = [
                        'title'      => $d['name'],
                        'what'       => $f,
                        'why'        => $isEs
                            ? "Asociado a tu nivel {$d['level_label']} ({$d['percentage']}%) en {$d['name']}."
                            : "Linked to your {$d['level_label']} level ({$d['percentage']}%) in {$d['name']}.",
                        'prevention' => $d['recommendations'][0] ?? ($isEs ? 'Revisar acuerdos periódicamente y expresar incomodidades a tiempo.' : 'Review agreements periodically and voice discomfort early.'),
                    ];
                    if (count($cards) >= 4) {
                        return $cards;
                    }
                }
            }
        }

        return $cards;
    }

    private static function buildPracticalGuide(
        array $profile,
        ?array $top,
        ?array $second,
        ?array $lowest,
        array $combinations,
        array $frictions,
        string $testSlug,
        bool $isEs
    ): array {
        $topName = $top['name'] ?? '';
        $lowName = ($lowest !== null && $top !== null && $lowest['code'] !== $top['code']) ? $lowest['name'] : '';
        $recs = [];
        foreach ($combinations as $c) {
            foreach ($c['recommendations'] as $r) {
                $recs[] = $r;
            }
        }
        $recs = self::dedupeStrings($recs);

        return [
            'what_you_need' => !empty($profile['needs'])
                ? $profile['needs']
                : [$isEs ? "Claridad y respeto en torno a {$topName}." : "Clarity and respect around {$topName}."],
            'discuss_upfront' => array_values(array_filter([
                !empty($frictions[0]['what']) ? $frictions[0]['what'] : null,
                $lowName !== ''
                    ? ($isEs ? "Qué expectativas mínimas son razonables respecto a {$lowName}." : "What minimum expectations feel reasonable around {$lowName}.")
                    : null,
            ])),
            'helpful_agreements' => !empty($recs)
                ? array_slice($recs, 0, 3)
                : [$isEs ? 'Establecer una revisión breve semanal para ajustar rutinas sin reproches.' : 'Hold a brief weekly check-in to adjust routines without blame.'],
        ];
    }

    private static function buildSevenDayPlan(array $dbActions, array $ranked, array $frictions, bool $isEs): array
    {
        $selected = [];
        $usedKeys = [];

        // Prioritize actions matching the user's lowest and highest dimensions first
        $priorityDims = [];
        if (!empty($ranked)) {
            $priorityDims[] = $ranked[count($ranked) - 1]; // lowest
            $priorityDims[] = $ranked[0];                  // highest
            foreach (array_slice($ranked, 1, -1) as $mid) {
                $priorityDims[] = $mid;
            }
        }

        foreach ($priorityDims as $dim) {
            foreach ($dbActions as $act) {
                $aDim = (string)($act['dimension_code'] ?? '');
                $aLvl = (string)($act['trigger_level'] ?? 'any');
                if ($aDim === $dim['code'] && ($aLvl === 'any' || $aLvl === $dim['level_code'])) {
                    $goal = (string)($isEs ? $act['goal_es'] : $act['goal_en']);
                    $k = mb_strtolower($goal);
                    if ($goal !== '' && !isset($usedKeys[$k])) {
                        $usedKeys[$k] = true;
                        $selected[] = [
                            'goal'        => $goal,
                            'activity'    => (string)($isEs ? $act['activity_es'] : $act['activity_en']),
                            'explanation' => (string)($isEs ? $act['explanation_es'] : $act['explanation_en']),
                            'est_minutes' => (int)($act['est_minutes'] ?? 10),
                            'observe'     => (string)($isEs ? $act['observe_es'] : $act['observe_en']),
                            'reflection'  => (string)($isEs ? $act['reflection_es'] : $act['reflection_en']),
                        ];
                        if (count($selected) >= 7) {
                            break 2;
                        }
                    }
                }
            }
        }

        // Add general ('dimension_code' IS NULL) actions if fewer than 7
        if (count($selected) < 7) {
            foreach ($dbActions as $act) {
                if (!empty($act['dimension_code'])) {
                    continue;
                }
                $goal = (string)($isEs ? $act['goal_es'] : $act['goal_en']);
                $k = mb_strtolower($goal);
                if ($goal !== '' && !isset($usedKeys[$k])) {
                    $usedKeys[$k] = true;
                    $selected[] = [
                        'goal'        => $goal,
                        'activity'    => (string)($isEs ? $act['activity_es'] : $act['activity_en']),
                        'explanation' => (string)($isEs ? $act['explanation_es'] : $act['explanation_en']),
                        'est_minutes' => (int)($act['est_minutes'] ?? 10),
                        'observe'     => (string)($isEs ? $act['observe_es'] : $act['observe_en']),
                        'reflection'  => (string)($isEs ? $act['reflection_es'] : $act['reflection_en']),
                    ];
                    if (count($selected) >= 7) {
                        break;
                    }
                }
            }
        }

        // Dynamic dimension-grounded fallback days so EVERY test always gets a tailored 7-day plan
        $topName = $ranked[0]['name'] ?? ($isEs ? 'tu dimensión principal' : 'your top dimension');
        $secName = ($ranked[1]['name'] ?? $topName);
        $lowName = (!empty($ranked) ? $ranked[count($ranked) - 1]['name'] : $topName);

        $fallbackDays = $isEs ? [
            ['goal' => "Observar cómo aparece {$topName} en tu día", 'activity' => "Anota dos momentos concretos de hoy en los que {$topName} guió tu reacción o decisión.", 'explanation' => 'Identificar patrones en tiempo real permite decidir con mayor intención.', 'est_minutes' => 5, 'observe' => 'Qué disparó tu respuesta y cómo te sentiste después.', 'reflection' => "¿En cuál de esos momentos {$topName} jugó a tu favor?"],
            ['goal' => "Practicar un micro-ajuste en {$lowName}", 'activity' => "Elige una acción pequeña y concreta relacionada con {$lowName} que normalmente postergas y hazla hoy.", 'explanation' => 'Los ajustes pequeños generan cambio sostenible sin abrumar.', 'est_minutes' => 10, 'observe' => 'Cuánta resistencia inicial sentiste frente al resultado real.', 'reflection' => '¿Qué hizo más fácil dar ese primer paso?'],
            ['goal' => 'Comunicar una expectativa con claridad', 'activity' => 'Expresa en una frase directa y amable una necesidad o límite concreto que sueles dar por sentado.', 'explanation' => 'Hacer explícito lo implícito previene fricciones acumuladas.', 'est_minutes' => 5, 'observe' => 'Cómo respondió la otra persona cuando fuiste claro/a.', 'reflection' => '¿Qué cambia cuando pides con claridad en lugar de esperar que adivinen?'],
            ['goal' => "Equilibrar {$topName} con {$secName}", 'activity' => "En una decisión cotidiana de hoy, pregunta conscientemente qué aportaría {$secName} además de {$topName}.", 'explanation' => 'Integrar tu dimensión secundaria amplía tu repertorio de respuestas.', 'est_minutes' => 8, 'observe' => 'Si la decisión resultó más fluida o equilibrada.', 'reflection' => '¿Qué matiz nuevo apareció al combinar ambas miradas?'],
            ['goal' => 'Detectar una señal temprana de tensión', 'activity' => 'Cuando notes incomodidad leve hoy, haz una pausa de 60 segundos antes de responder.', 'explanation' => 'Pausar a tiempo evita que pequeñas diferencias escalen.', 'est_minutes' => 5, 'observe' => 'Qué señal física o mental apareció primero.', 'reflection' => '¿Qué necesitabas realmente en ese momento?'],
            ['goal' => 'Revisar un acuerdo o hábito compartido', 'activity' => 'Propón una charla breve de 10 minutos para revisar un acuerdo cotidiano y preguntar qué funciona bien.', 'explanation' => 'Los acuerdos vivos reducen malentendidos y refuerzan la confianza.', 'est_minutes' => 10, 'observe' => 'Qué punto generó alivio inmediato al ponerse sobre la mesa.', 'reflection' => '¿Qué pequeño ajuste podrían probar la semana próxima?'],
            ['goal' => 'Consolidar tu aprendizaje de la semana', 'activity' => 'Relee tus notas de los últimos 6 días y elige los dos hábitos que mejor encajaron contigo.', 'explanation' => 'Sostener dos hábitos claros vale más que intentar cambiar todo a la vez.', 'est_minutes' => 10, 'observe' => 'Qué práctica se sintió más natural y útil.', 'reflection' => '¿Cómo sabrás dentro de un mes que este ajuste sigue activo?'],
        ] : [
            ['goal' => "Notice how {$topName} shows up today", 'activity' => "Jot down two concrete moments today where {$topName} guided your choice or reaction.", 'explanation' => 'Spotting patterns in real time helps you respond intentionally.', 'est_minutes' => 5, 'observe' => 'What triggered your reaction and how you felt afterward.', 'reflection' => "In which moment did {$topName} work most clearly in your favor?"],
            ['goal' => "Practice one small adjustment in {$lowName}", 'activity' => "Pick one small, concrete action linked to {$lowName} that you normally postpone and try it today.", 'explanation' => 'Small adjustments create lasting change without overwhelm.', 'est_minutes' => 10, 'observe' => 'Initial resistance compared to the actual outcome.', 'reflection' => 'What made taking that first step easier than expected?'],
            ['goal' => 'Voice one expectation clearly', 'activity' => 'State one concrete need or preference kindly and directly instead of leaving it unspoken.', 'explanation' => 'Making the implicit explicit prevents avoidable friction.', 'est_minutes' => 5, 'observe' => 'How the other person responded to direct clarity.', 'reflection' => 'What shifts when you ask clearly instead of hoping others guess?'],
            ['goal' => "Balance {$topName} with {$secName}", 'activity' => "In one everyday decision today, intentionally ask what {$secName} would add alongside {$topName}.", 'explanation' => 'Engaging your secondary dimension widens your options.', 'est_minutes' => 8, 'observe' => 'Whether the decision felt smoother or more balanced.', 'reflection' => 'What fresh perspective appeared when combining both?'],
            ['goal' => 'Catch an early friction cue', 'activity' => 'When mild discomfort appears today, take a 60-second pause before responding.', 'explanation' => 'Pausing early keeps small differences from escalating.', 'est_minutes' => 5, 'observe' => 'Which physical or mental signal showed up first.', 'reflection' => 'What did you actually need in that moment?'],
            ['goal' => 'Review one shared habit or agreement', 'activity' => 'Have a brief 10-minute check-in to review an everyday routine and ask what is working well.', 'explanation' => 'Living agreements prevent unspoken resentment and build trust.', 'est_minutes' => 10, 'observe' => 'Which topic brought immediate relief once named.', 'reflection' => 'What small tweak could you test next week?'],
            ['goal' => 'Lock in your weekly takeaways', 'activity' => 'Review your notes from the past 6 days and pick the two habits that fit your life best.', 'explanation' => 'Keeping two steady habits beats trying to overhaul everything at once.', 'est_minutes' => 10, 'observe' => 'Which practice felt most natural and helpful.', 'reflection' => 'How will you know a month from now that this habit stuck?'],
        ];

        $fbIdx = 0;
        while (count($selected) < 7 && isset($fallbackDays[$fbIdx])) {
            $selected[] = $fallbackDays[$fbIdx++];
        }

        foreach ($selected as $i => &$day) {
            $day['day'] = $i + 1;
        }
        unset($day);

        return $selected;
    }

    private static function buildPersonalManual(
        string $testSlug,
        string $testTitle,
        array $profile,
        ?array $top,
        ?array $second,
        ?array $lowest,
        array $strengths,
        array $frictions,
        bool $isEs
    ): array {
        $isLiving = $testSlug === 'living-with-you';
        $title = $isLiving
            ? ($isEs ? 'Cómo convivir conmigo' : 'How to Live With Me')
            : ($isEs ? "Mi guía personal — {$testTitle}" : "My Personal Guide — {$testTitle}");

        $topName = $top['name'] ?? '';
        $lowName = ($lowest !== null && $top !== null && $lowest['code'] !== $top['code']) ? $lowest['name'] : '';

        return [
            'title' => $title,
            'subtitle' => $isEs
                ? 'Documento orientativo en primera persona basado en tus respuestas. Es privado por defecto; solo se comparte si tú decides imprimirlo o entregarlo.'
                : 'First-person guiding summary based on your responses. Private by default; only shared if you choose to print or hand it to someone.',
            'items' => [
                [
                    'label' => $isEs ? 'Lo que más valoro' : 'What I value most',
                    'text'  => $isEs
                        ? "Suelo darle especial importancia a {$topName}" . ($second && $top && $second['code'] !== $top['code'] ? " y {$second['name']}." : '.')
                        : "I tend to place particular value on {$topName}" . ($second && $top && $second['code'] !== $top['code'] ? " and {$second['name']}." : '.'),
                ],
                [
                    'label' => $isEs ? 'Lo que necesito para sentirme cómodo/a' : 'What I need to feel comfortable',
                    'text'  => $profile['needs'][0] ?? ($isEs ? 'Acuerdos claros y respeto por mis ritmos cotidianos.' : 'Clear agreements and respect for my everyday rhythms.'),
                ],
                [
                    'label' => $isEs ? 'Cómo prefiero comunicarme' : 'How I prefer to communicate',
                    'text'  => $isEs
                        ? 'Prefiero conversaciones directas, en un momento tranquilo y enfocadas en acuerdos concretos antes que en reproches.'
                        : 'I prefer direct conversations at a calm moment, focused on concrete agreements rather than blame.',
                ],
                [
                    'label' => $isEs ? 'Qué situaciones pueden incomodarme' : 'Situations that can make me uncomfortable',
                    'text'  => !empty($frictions[0]['what'])
                        ? $frictions[0]['what']
                        : ($profile['friction_triggers'][0] ?? ($isEs ? 'Expectativas implícitas que no se hablaron a tiempo.' : 'Unspoken expectations that were not discussed early.')),
                ],
                [
                    'label' => $isEs ? 'Qué me ayuda cuando hay un desacuerdo' : 'What helps me during a disagreement',
                    'text'  => !empty($frictions[0]['prevention'])
                        ? $frictions[0]['prevention']
                        : ($isEs ? 'Hacer una breve pausa si hay tensión y buscar juntos un ajuste práctico.' : 'Taking a short pause if tension rises and agreeing on one practical adjustment together.'),
                ],
                [
                    'label' => $isEs ? 'Qué puedo aportar' : 'What I bring to the table',
                    'text'  => $strengths[0] ?? ($isEs ? 'Disposición a dialogar y revisar hábitos para mejorar el vínculo.' : 'Willingness to talk openly and refine habits together.'),
                ],
                [
                    'label' => $isEs ? 'Qué estoy intentando mejorar' : 'What I am actively working on',
                    'text'  => $lowName !== ''
                        ? ($isEs ? "Prestar más atención consciente a {$lowName} y comunicar mis necesidades con claridad antes de que se acumulen." : "Bringing more intentional awareness to {$lowName} and voicing my needs clearly before they pile up.")
                        : ($isEs ? 'Mantener acuerdos vivos y flexibles incluso en semanas de mayor exigencia.' : 'Keeping agreements flexible and clear even during demanding weeks.'),
                ],
            ],
        ];
    }

    private static function dedupeStrings(array $items): array
    {
        $out = [];
        $seen = [];
        foreach ($items as $s) {
            $clean = trim((string)$s);
            if ($clean === '') {
                continue;
            }
            $k = mb_strtolower($clean);
            if (!isset($seen[$k])) {
                $seen[$k] = true;
                $out[] = $clean;
            }
        }
        return $out;
    }
}

