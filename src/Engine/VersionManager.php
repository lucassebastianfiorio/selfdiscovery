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

        // 3. At least 1 active modality with enabled questions and valid options
        $variants = Database::fetchAll('SELECT id, slug, modality_code, access_policy FROM test_modalities WHERE test_version_id = ? AND is_active = 1', [$versionId]);
        if (empty($variants)) {
            $errors[] = 'At least 1 active modality is required.';
        }

        foreach ($variants as $v) {
            $questions = Database::fetchAll('SELECT id, external_id, question_type FROM test_questions WHERE variant_id = ? AND is_enabled = 1', [(int)$v['id']]);
            if (empty($questions)) {
                $errors[] = "Active variant '{$v['slug']}' has no questions.";
                continue;
            }
            foreach ($questions as $q) {
                if (in_array($q['question_type'], ['single_choice', 'multiple_choice', 'weighted'], true)) {
                    $opts = Database::fetchAll('SELECT dimension_code, text_en, text_es FROM test_options WHERE question_id = ?', [(int)$q['id']]);
                    if (count($opts) < 2) {
                        $errors[] = "Variant '{$v['slug']}' Question #{$q['external_id']} needs at least 2 options.";
                        break;
                    }
                    foreach ($opts as $opt) {
                        if (!empty($opt['dimension_code']) && !isset($validCodes[(string)$opt['dimension_code']])) {
                            $errors[] = "Variant '{$v['slug']}' Question #{$q['external_id']} references unknown dimension '{$opt['dimension_code']}'.";
                            break 2;
                        }
                    }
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

                $questions = Database::fetchAll('SELECT * FROM test_questions WHERE variant_id = ?', [(int)$v['id']]);
                foreach ($questions as $q) {
                    Database::query(
                        'INSERT INTO test_questions (variant_id, external_id, question_type, is_required, text_en, text_es, config_json, condition_json, sort_order)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                        [$newVarId, $q['external_id'], $q['question_type'], $q['is_required'], $q['text_en'], $q['text_es'], $q['config_json'], $q['condition_json'], $q['sort_order']]
                    );
                    $newQId = Database::lastInsertId();

                    Database::query(
                        'INSERT INTO test_options (question_id, option_label, text_en, text_es, dimension_code, weight, weights_json, sort_order)
                         SELECT ?, option_label, text_en, text_es, dimension_code, weight, weights_json, sort_order
                         FROM test_options WHERE question_id = ?',
                        [$newQId, (int)$q['id']]
                    );
                }
            }

            return $newVersionId;
        });
    }
}
