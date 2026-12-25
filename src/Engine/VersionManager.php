<?php
declare(strict_types=1);

namespace App\Engine;

use App\Core\Cache;
use App\Core\Database;

final class VersionManager
{
    /**
     * Strict pre-publication validation gate.
     * Prevents publishing incomplete tests.
     *
     * @return string[] List of validation errors (empty = valid)
     */
    public static function validateForPublish(int $versionId): array
    {
        $errors = [];
        $version = Database::fetchOne('SELECT * FROM test_versions WHERE id = ?', [$versionId]);
        if ($version === null) {
            return ['Version not found.'];
        }

        // 1. Translations EN & ES required
        $translations = Database::fetchAll('SELECT lang, title, seo_title FROM test_translations WHERE test_version_id = ?', [$versionId]);
        $langs = array_column($translations, 'title', 'lang');
        if (empty(trim((string)($langs['en'] ?? '')))) {
            $errors[] = 'Missing English (en) title translation.';
        }
        if (empty(trim((string)($langs['es'] ?? '')))) {
            $errors[] = 'Missing Spanish (es) title translation.';
        }

        // 2. At least 2 dimensions with teaser & names
        $dims = Database::fetchAll('SELECT code, name_en, name_es, teaser_en, teaser_es FROM test_dimensions WHERE test_version_id = ?', [$versionId]);
        if (count($dims) < 2) {
            $errors[] = 'At least 2 dimensions are required.';
        }
        $validCodes = [];
        foreach ($dims as $d) {
            $validCodes[(string)$d['code']] = true;
            if (trim((string)$d['name_en']) === '' || trim((string)$d['name_es']) === '') {
                $errors[] = "Dimension '{$d['code']}' is missing EN or ES name.";
            }
            if (trim((string)$d['teaser_en']) === '' || trim((string)$d['teaser_es']) === '') {
                $errors[] = "Dimension '{$d['code']}' is missing EN or ES teaser description.";
            }
        }

        // 3. At least 1 active modality with enabled questions, valid options, dimension coverage & strategy compatibility
        $variants = Database::fetchAll('SELECT id, slug, modality_code, access_policy, scoring_algorithm, scoring_config_json FROM test_modalities WHERE test_version_id = ? AND is_active = 1', [$versionId]);
        if (empty($variants)) {
            $errors[] = 'At least 1 active modality is required.';
        }

        $versionAlgo = (string)($version['scoring_algorithm'] ?? 'dimension_percentage');
        $versionCfg  = !empty($version['scoring_config_json']) ? (json_decode((string)$version['scoring_config_json'], true) ?: []) : [];

        foreach ($variants as $v) {
            $algo = !empty($v['scoring_algorithm']) ? (string)$v['scoring_algorithm'] : $versionAlgo;
            $cfg  = !empty($v['scoring_config_json']) ? (json_decode((string)$v['scoring_config_json'], true) ?: []) : $versionCfg;

            $questions = Database::fetchAll('SELECT id, external_id, question_type, config_json FROM test_questions WHERE variant_id = ? AND is_enabled = 1', [(int)$v['id']]);
            if (empty($questions)) {
                $errors[] = "Active modality '{$v['slug']}' has no enabled questions.";
                continue;
            }

            $coveredDims = [];
            $distinctWeights = [];
            $hasScaleQ = false;
            $syntheticAnswers = [];

            foreach ($questions as $q) {
                if ($q['question_type'] === 'scale') {
                    $hasScaleQ = true;
                    $qCfg = !empty($q['config_json']) ? (json_decode((string)$q['config_json'], true) ?: []) : [];
                    if (!empty($qCfg['dimension_code']) && isset($validCodes[(string)$qCfg['dimension_code']])) {
                        $coveredDims[(string)$qCfg['dimension_code']] = true;
                        $syntheticAnswers[] = [
                            'dimension_code'       => (string)$qCfg['dimension_code'],
                            'numeric_value'        => (float)($qCfg['max'] ?? 5),
                            'weight'               => null,
                            'weights_json'         => null,
                            'question_config_json' => $q['config_json'],
                        ];
                    }
                    continue;
                }

                if (in_array($q['question_type'], ['single_choice', 'multiple_choice', 'weighted', 'binary'], true)) {
                    $opts = Database::fetchAll('SELECT dimension_code, weight, weights_json, text_en, text_es FROM test_options WHERE question_id = ?', [(int)$q['id']]);
                    if (count($opts) < 2) {
                        $errors[] = "Modality '{$v['slug']}' Question #{$q['external_id']} needs at least 2 options.";
                        break;
                    }
                    $pickedForDryRun = false;
                    foreach ($opts as $opt) {
                        if (!empty($opt['dimension_code'])) {
                            if (!isset($validCodes[(string)$opt['dimension_code']])) {
                                $errors[] = "Modality '{$v['slug']}' Question #{$q['external_id']} references unknown dimension '{$opt['dimension_code']}'.";
                                break 2;
                            }
                            $coveredDims[(string)$opt['dimension_code']] = true;
                        }
                        if (!empty($opt['weights_json'])) {
                            $wj = json_decode((string)$opt['weights_json'], true);
                            if (is_array($wj)) {
                                foreach ($wj as $wk => $wv) {
                                    if (isset($validCodes[(string)$wk])) {
                                        $coveredDims[(string)$wk] = true;
                                        $distinctWeights[(string)$wv] = true;
                                    }
                                }
                            }
                        } else {
                            $distinctWeights[(string)(float)($opt['weight'] ?? 1.0)] = true;
                        }
                        if (!$pickedForDryRun && (!empty($opt['dimension_code']) || !empty($opt['weights_json']))) {
                            $syntheticAnswers[] = [
                                'dimension_code'       => $opt['dimension_code'],
                                'numeric_value'        => null,
                                'weight'               => (float)($opt['weight'] ?? 1.0),
                                'weights_json'         => $opt['weights_json'],
                                'question_config_json' => $q['config_json'],
                            ];
                            $pickedForDryRun = true;
                        }
                    }
                }
            }

            // Ensure every configured dimension is actually covered (allowing derived result codes in archetype_rule / bipolar_axis)
            $derivedCodes = [];
            if ($algo === 'archetype_rule' && is_array($cfg['rules'] ?? null)) {
                foreach ($cfg['rules'] as $rule) {
                    if (!empty($rule['result_code'])) {
                        $derivedCodes[(string)$rule['result_code']] = true;
                    }
                }
            } elseif ($algo === 'bipolar_axis') {
                $axesCfg = is_array($cfg['axes'] ?? null) ? $cfg['axes'] : [
                    ['left' => 'E', 'right' => 'I'],
                    ['left' => 'S', 'right' => 'N'],
                    ['left' => 'T', 'right' => 'F'],
                    ['left' => 'J', 'right' => 'P'],
                ];
                foreach ($axesCfg as $ax) {
                    $l = strtoupper((string)($ax['left'] ?? ''));
                    $r = strtoupper((string)($ax['right'] ?? ''));
                    if ($l !== '' && $r !== '') {
                        if (isset($coveredDims[$l . $r]) || isset($coveredDims[$l]) || isset($coveredDims[$r])) {
                            $derivedCodes[$l] = true;
                            $derivedCodes[$r] = true;
                            $derivedCodes[$l . $r] = true;
                        }
                    }
                }
                foreach (array_keys($validCodes) as $vc) {
                    if (strlen($vc) === count($axesCfg)) {
                        $derivedCodes[$vc] = true;
                    }
                }
            }

            foreach (array_keys($validCodes) as $dc) {
                if (!isset($coveredDims[$dc]) && !isset($derivedCodes[$dc])) {
                    $errors[] = "Modality '{$v['slug']}' has no enabled question mapping to dimension '{$dc}'.";
                    break;
                }
            }

            // Prevent publishing broken weighted_trait / enneagram tests where all single_choice weights are flat 1.00
            if (in_array($algo, ['weighted_trait', 'enneagram'], true) && !$hasScaleQ && count($distinctWeights) < 2) {
                $errors[] = "Modality '{$v['slug']}' uses '{$algo}' but options have no Likert/variable weights (all weights identical).";
            }

            // Validate archetype_rule has valid rules referencing existing dimensions
            if ($algo === 'archetype_rule') {
                $rules = is_array($cfg['rules'] ?? null) ? $cfg['rules'] : [];
                if (empty($rules)) {
                    $errors[] = "Modality '{$v['slug']}' uses 'archetype_rule' but scoring_config_json has no 'rules' defined.";
                } else {
                    foreach ($rules as $rIdx => $rule) {
                        $tCode = (string)($rule['result_code'] ?? '');
                        if ($tCode === '' || !isset($validCodes[$tCode])) {
                            $errors[] = "Modality '{$v['slug']}' rule #{$rIdx} references unknown result_code '{$tCode}'.";
                            break;
                        }
                    }
                }
            }

            // Dry-run smoke check: confirm ScoringEngine produces a valid primary_code
            if (empty($errors) && !empty($syntheticAnswers)) {
                $engine = new ScoringEngine();
                $dry = $engine->evaluate($algo, $syntheticAnswers, $dims, $cfg);
                if (empty($dry['primary_code'])) {
                    $errors[] = "Modality '{$v['slug']}' failed scoring dry-run (empty primary_code).";
                }
            }
        }

        return $errors;
    }

    public static function publish(int $versionId): array
    {
        $errors = self::validateForPublish($versionId);
        if (!empty($errors)) {
            return ['ok' => false, 'errors' => $errors];
        }

        $version = Database::fetchOne('SELECT * FROM test_versions WHERE id = ?', [$versionId]);
        $testId = (int)$version['test_id'];
        $now = gmdate('Y-m-d H:i:s');

        Database::transaction(function () use ($testId, $versionId, $now): void {
            Database::query(
                "UPDATE test_versions SET status = 'archived' WHERE test_id = ? AND status = 'published' AND id != ?",
                [$testId, $versionId]
            );
            Database::query(
                "UPDATE test_versions SET status = 'published', published_at = ? WHERE id = ?",
                [$now, $versionId]
            );
            Database::query(
                'UPDATE tests SET active_version_id = ?, is_active = 1, updated_at = ? WHERE id = ?',
                [$versionId, $now, $testId]
            );
        });

        $variants = Database::fetchAll('SELECT id FROM test_modalities WHERE test_version_id = ?', [$versionId]);
        foreach ($variants as $v) {
            QuestionEngine::invalidateVariantCache((int)$v['id']);
        }
        $slug = (string)Database::fetchValue('SELECT slug FROM tests WHERE id = ?', [$testId]);
        Cache::deleteFile('published_tests_en');
        Cache::deleteFile('published_tests_es');
        Cache::deleteFile('test_variants_' . $versionId);
        if ($slug !== '') {
            $safe = preg_replace('/[^a-z0-9_\-]/', '_', strtolower($slug));
            Cache::deleteFile('test_slug_' . $safe . '_en');
            Cache::deleteFile('test_slug_' . $safe . '_es');
        }

        return ['ok' => true, 'errors' => []];
    }

    public static function cloneToDraft(int $sourceVersionId, ?int $adminUserId): int
    {
        $source = Database::fetchOne('SELECT * FROM test_versions WHERE id = ?', [$sourceVersionId]);
        if ($source === null) {
            throw new \RuntimeException('Source version not found.');
        }

        $testId = (int)$source['test_id'];
        $maxNum = (int)Database::fetchValue('SELECT COALESCE(MAX(version_number), 0) FROM test_versions WHERE test_id = ?', [$testId]);
        $now = gmdate('Y-m-d H:i:s');

        return (int)Database::transaction(function () use ($source, $sourceVersionId, $testId, $maxNum, $adminUserId, $now): int {
            Database::query(
                "INSERT INTO test_versions (test_id, version_number, status, scoring_algorithm, scoring_config_json, created_by, created_at)
                 VALUES (?, ?, 'draft', ?, ?, ?, ?)",
                [$testId, $maxNum + 1, $source['scoring_algorithm'], $source['scoring_config_json'], $adminUserId, $now]
            );
            $newVersionId = Database::lastInsertId();

            // Clone translations
            Database::query(
                'INSERT INTO test_translations (test_version_id, lang, title, subtitle, h1, seo_title, seo_description, intro_html, objective_text, instructions_text, benefits_json, faq_json, cta_label, hero_image, disclaimer_text)
                 SELECT ?, lang, title, subtitle, h1, seo_title, seo_description, intro_html, objective_text, instructions_text, benefits_json, faq_json, cta_label, hero_image, disclaimer_text
                 FROM test_translations WHERE test_version_id = ?',
                [$newVersionId, $sourceVersionId]
            );

            // Clone dimensions
            Database::query(
                'INSERT INTO test_dimensions (test_version_id, code, color_hex, icon_svg, name_en, name_es, short_label_en, short_label_es, teaser_en, teaser_es, full_report_json_en, full_report_json_es, sort_order)
                 SELECT ?, code, color_hex, icon_svg, name_en, name_es, short_label_en, short_label_es, teaser_en, teaser_es, full_report_json_en, full_report_json_es, sort_order
                 FROM test_dimensions WHERE test_version_id = ?',
                [$newVersionId, $sourceVersionId]
            );

            // Clone versioned dynamic interpretation rules (bands, combinations, profiles, action items)
            Database::query(
                'INSERT INTO test_dimension_bands (test_version_id, dimension_code, min_pct, max_pct, level_code, title_es, title_en, summary_es, summary_en, daily_examples_json_es, daily_examples_json_en, strengths_json_es, strengths_json_en, frictions_json_es, frictions_json_en, recommendations_json_es, recommendations_json_en, sort_order)
                 SELECT ?, dimension_code, min_pct, max_pct, level_code, title_es, title_en, summary_es, summary_en, daily_examples_json_es, daily_examples_json_en, strengths_json_es, strengths_json_en, frictions_json_es, frictions_json_en, recommendations_json_es, recommendations_json_en, sort_order
                 FROM test_dimension_bands WHERE test_version_id = ?',
                [$newVersionId, $sourceVersionId]
            );
            Database::query(
                'INSERT INTO test_combination_rules (test_version_id, dim_a_code, min_a, max_a, dim_b_code, min_b, max_b, priority, title_es, title_en, interpretation_es, interpretation_en, strengths_json_es, strengths_json_en, frictions_json_es, frictions_json_en, recommendations_json_es, recommendations_json_en)
                 SELECT ?, dim_a_code, min_a, max_a, dim_b_code, min_b, max_b, priority, title_es, title_en, interpretation_es, interpretation_en, strengths_json_es, strengths_json_en, frictions_json_es, frictions_json_en, recommendations_json_es, recommendations_json_en
                 FROM test_combination_rules WHERE test_version_id = ?',
                [$newVersionId, $sourceVersionId]
            );
            Database::query(
                'INSERT INTO test_profile_archetypes (test_version_id, slug, priority, conditions_json, name_es, name_en, description_es, description_en, traits_json_es, traits_json_en, needs_json_es, needs_json_en, friction_triggers_json_es, friction_triggers_json_en)
                 SELECT ?, slug, priority, conditions_json, name_es, name_en, description_es, description_en, traits_json_es, traits_json_en, needs_json_es, needs_json_en, friction_triggers_json_es, friction_triggers_json_en
                 FROM test_profile_archetypes WHERE test_version_id = ?',
                [$newVersionId, $sourceVersionId]
            );
            Database::query(
                'INSERT INTO test_action_items (test_version_id, dimension_code, trigger_level, day_number, priority, est_minutes, goal_es, goal_en, activity_es, activity_en, explanation_es, explanation_en, observe_es, observe_en, reflection_es, reflection_en)
                 SELECT ?, dimension_code, trigger_level, day_number, priority, est_minutes, goal_es, goal_en, activity_es, activity_en, explanation_es, explanation_en, observe_es, observe_en, reflection_es, reflection_en
                 FROM test_action_items WHERE test_version_id = ?',
                [$newVersionId, $sourceVersionId]
            );

            // Clone modalities, questions, options
            $variants = Database::fetchAll('SELECT * FROM test_modalities WHERE test_version_id = ?', [$sourceVersionId]);
            foreach ($variants as $v) {
                Database::query(
                    'INSERT INTO test_modalities (test_version_id, modality_code, access_policy, availability_status, available_from, available_until, estimated_minutes_min, estimated_minutes_max, question_limit, scoring_algorithm, scoring_config_json, evaluated_dimensions_json, result_template, commercial_copy_json_en, commercial_copy_json_es, slug, name, stem_en, stem_es, interstitial_every, shuffle_questions, is_default, is_active, sort_order)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $newVersionId,
                        $v['modality_code'] ?? $v['slug'],
                        $v['access_policy'] ?? 'free',
                        $v['availability_status'] ?? 'active',
                        $v['available_from'] ?? null,
                        $v['available_until'] ?? null,
                        (int)($v['estimated_minutes_min'] ?? 3),
                        (int)($v['estimated_minutes_max'] ?? 5),
                        $v['question_limit'] ?? null,
                        $v['scoring_algorithm'] ?? null,
                        $v['scoring_config_json'] ?? null,
                        $v['evaluated_dimensions_json'] ?? null,
                        $v['result_template'] ?? 'summary_card',
                        $v['commercial_copy_json_en'] ?? null,
                        $v['commercial_copy_json_es'] ?? null,
                        $v['slug'],
                        $v['name'],
                        $v['stem_en'],
                        $v['stem_es'],
                        $v['interstitial_every'],
                        $v['shuffle_questions'],
                        (int)($v['is_default'] ?? 0),
                        $v['is_active'],
                        (int)($v['sort_order'] ?? 0),
                    ]
                );
                $newVarId = Database::lastInsertId();

                $questions = Database::fetchAll('SELECT * FROM test_questions WHERE variant_id = ? ORDER BY sort_order ASC, id ASC', [(int)$v['id']]);
                $qIdMap = [];
                $optIdMap = [];
                $clonedConds = [];

                foreach ($questions as $q) {
                    $oldQId = (int)$q['id'];
                    Database::query(
                        'INSERT INTO test_questions (variant_id, external_id, question_type, is_required, is_enabled, text_en, text_es, config_json, condition_json, sort_order)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                        [
                            $newVarId,
                            $q['external_id'],
                            $q['question_type'],
                            $q['is_required'],
                            isset($q['is_enabled']) ? (int)$q['is_enabled'] : 1,
                            $q['text_en'],
                            $q['text_es'],
                            $q['config_json'],
                            $q['condition_json'],
                            $q['sort_order'],
                        ]
                    );
                    $newQId = Database::lastInsertId();
                    $qIdMap[$oldQId] = $newQId;
                    if (!empty($q['condition_json'])) {
                        $clonedConds[$newQId] = (string)$q['condition_json'];
                    }

                    $origOpts = Database::fetchAll('SELECT * FROM test_options WHERE question_id = ? ORDER BY sort_order ASC, id ASC', [$oldQId]);
                    foreach ($origOpts as $oo) {
                        Database::query(
                            'INSERT INTO test_options (question_id, option_label, text_en, text_es, dimension_code, weight, weights_json, sort_order)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                            [$newQId, $oo['option_label'], $oo['text_en'], $oo['text_es'], $oo['dimension_code'], $oo['weight'], $oo['weights_json'], $oo['sort_order']]
                        );
                        $optIdMap[(int)$oo['id']] = Database::lastInsertId();
                    }
                }

                // Rewrite condition_json references (show_if.question_id and option equals) to cloned IDs
                foreach ($clonedConds as $newQId => $rawCond) {
                    $cond = json_decode($rawCond, true);
                    if (!is_array($cond) || empty($cond['show_if']) || !is_array($cond['show_if'])) {
                        continue;
                    }
                    $changed = false;
                    $refQ = (int)($cond['show_if']['question_id'] ?? 0);
                    if ($refQ > 0 && isset($qIdMap[$refQ])) {
                        $cond['show_if']['question_id'] = $qIdMap[$refQ];
                        $changed = true;
                    }
                    if (isset($cond['show_if']['equals']) && is_numeric($cond['show_if']['equals'])) {
                        $refOpt = (int)$cond['show_if']['equals'];
                        if (isset($optIdMap[$refOpt])) {
                            $cond['show_if']['equals'] = $optIdMap[$refOpt];
                            $changed = true;
                        }
                    }
                    if ($changed) {
                        Database::query(
                            'UPDATE test_questions SET condition_json = ? WHERE id = ?',
                            [json_encode($cond, JSON_UNESCAPED_UNICODE), $newQId]
                        );
                    }
                }
            }

            return $newVersionId;
        });
    }
}
