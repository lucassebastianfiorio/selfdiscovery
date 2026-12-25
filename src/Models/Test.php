<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Cache;
use App\Core\Database;
use App\Engine\AvailabilityService;

final class Test
{
    public static function listPublished(string $lang): array
    {
        $cacheKey = 'published_tests_' . $lang;
        $cached = Cache::getFile($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $rows = Database::fetchAll(
            "SELECT t.id, t.slug, t.category, t.icon_name, t.requires_age_gate, t.clinical_warning, t.is_featured, t.supports_partner, t.result_template, t.theme_preset, t.active_version_id,
                    t.availability_status, t.available_from, t.available_until,
                    tt.title, tt.subtitle, tt.h1, tt.seo_title, tt.seo_description, tt.cta_label, tt.hero_image,
                    mod_agg.est_minutes
             FROM tests t
             INNER JOIN test_versions tv ON tv.id = t.active_version_id AND tv.status = 'published'
             INNER JOIN test_translations tt ON tt.test_version_id = tv.id AND tt.lang = ?
             LEFT JOIN (
                 SELECT test_version_id, MIN(estimated_minutes_min) AS est_minutes
                 FROM test_modalities
                 WHERE is_active = 1
                 GROUP BY test_version_id
             ) mod_agg ON mod_agg.test_version_id = tv.id
             WHERE t.is_active = 1
             ORDER BY t.sort_order ASC, t.id ASC",
            [$lang]
        );
        $rows = array_values(array_filter($rows, static fn(array $r): bool => AvailabilityService::isAvailable($r)));
        Cache::setFile($cacheKey, $rows, 300);
        return $rows;
    }

    public static function findPublishedBySlug(string $slug, string $lang): ?array
    {
        $cacheKey = 'test_slug_' . preg_replace('/[^a-z0-9_\-]/', '_', strtolower($slug)) . '_' . $lang;
        $cached = Cache::getFile($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $row = Database::fetchOne(
            "SELECT t.*, tv.version_number, tv.scoring_algorithm, tv.scoring_config_json,
                    tt.title, tt.subtitle, tt.h1, tt.seo_title, tt.seo_description,
                    tt.intro_html, tt.objective_text, tt.instructions_text, tt.benefits_json, tt.faq_json, tt.cta_label, tt.hero_image, tt.disclaimer_text
             FROM tests t
             INNER JOIN test_versions tv ON tv.id = t.active_version_id AND tv.status = 'published'
             INNER JOIN test_translations tt ON tt.test_version_id = tv.id AND tt.lang = ?
             WHERE t.slug = ? AND t.is_active = 1
             LIMIT 1",
            [$lang, $slug]
        );
        if ($row === null || !AvailabilityService::isAvailable($row)) {
            return null;
        }
        $row['benefits']   = !empty($row['benefits_json']) ? (json_decode((string)$row['benefits_json'], true) ?: []) : [];
        $row['faqs']       = !empty($row['faq_json']) ? (json_decode((string)$row['faq_json'], true) ?: []) : [];
        $row['comparison'] = !empty($row['comparison_json']) ? (json_decode((string)$row['comparison_json'], true) ?: []) : [];
        Cache::setFile($cacheKey, $row, 300);
        return $row;
    }

    public static function getActiveVariants(int $versionId): array
    {
        $cacheKey = 'test_variants_' . $versionId;
        $cached = Cache::getFile($cacheKey);
        if (is_array($cached)) {
            return array_values(array_filter($cached, static fn(array $m): bool => AvailabilityService::isAvailable($m)));
        }

        $rows = Database::fetchAll(
            'SELECT v.*, COALESCE(qc.question_count, 0) AS question_count
             FROM test_modalities v
             LEFT JOIN (
                 SELECT variant_id, COUNT(*) AS question_count
                 FROM test_questions
                 WHERE is_enabled = 1
                 GROUP BY variant_id
             ) qc ON qc.variant_id = v.id
             WHERE v.test_version_id = ? AND v.is_active = 1
             ORDER BY v.is_default DESC, v.sort_order ASC, v.id ASC',
            [$versionId]
        );
        foreach ($rows as &$r) {
            $r['copy_en'] = !empty($r['commercial_copy_json_en']) ? (json_decode((string)$r['commercial_copy_json_en'], true) ?: []) : [];
            $r['copy_es'] = !empty($r['commercial_copy_json_es']) ? (json_decode((string)$r['commercial_copy_json_es'], true) ?: []) : [];
        }
        Cache::setFile($cacheKey, $rows, 600);
        return array_values(array_filter($rows, static fn(array $m): bool => AvailabilityService::isAvailable($m)));
    }

    public static function getDailyTasks(int $testId, string $lang): array
    {
        $cacheKey = sprintf('daily_tasks_%d_%s', $testId, $lang);
        $cached = Cache::getFile($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $rows = Database::fetchAll(
            "SELECT category, body_html FROM content_items
             WHERE test_id = ? AND content_type = 'daily_task' AND lang = ?
             ORDER BY sort_order ASC, id ASC",
            [$testId, $lang]
        );

        $grouped = [];
        foreach ($rows as $r) {
            $cat = (string)($r['category'] ?: 'everyday');
            $grouped[$cat][] = (string)$r['body_html'];
        }
        Cache::setFile($cacheKey, $grouped, 3600);
        return $grouped;
    }

    public static function selectVariant(array $test, ?string $requestedSlug = null): ?array
    {
        $variants = self::getActiveVariants((int)$test['active_version_id']);
        if (empty($variants)) {
            return null;
        }
        if ($requestedSlug !== null && $requestedSlug !== '') {
            foreach ($variants as $v) {
                if ($v['slug'] === $requestedSlug) {
                    return $v;
                }
            }
        }
        foreach ($variants as $v) {
            if ((int)($v['is_default'] ?? 0) === 1) {
                return $v;
            }
        }
        return $variants[0];
    }

    public static function getRecommendations(int $sourceTestId, string $lang, array $ownedTestIds = []): array
    {
        $rows = Database::fetchAll(
            "SELECT t.id, t.slug, tt.title, tt.subtitle, r.reason_en, r.reason_es
             FROM test_recommendations r
             INNER JOIN tests t ON t.id = r.recommended_test_id AND t.is_active = 1
             INNER JOIN test_versions tv ON tv.id = t.active_version_id AND tv.status = 'published'
             INNER JOIN test_translations tt ON tt.test_version_id = tv.id AND tt.lang = ?
             WHERE r.source_test_id = ?
             ORDER BY r.sort_order ASC",
            [$lang, $sourceTestId]
        );

        $filtered = [];
        foreach ($rows as $row) {
            if (!in_array((int)$row['id'], $ownedTestIds, true)) {
                $row['reason'] = $lang === 'es' ? $row['reason_es'] : $row['reason_en'];
                $filtered[] = $row;
            }
        }
        return $filtered;
    }
}
