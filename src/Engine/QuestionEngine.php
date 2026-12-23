<?php
declare(strict_types=1);

namespace App\Engine;

use App\Core\Cache;
use App\Core\Database;

final class QuestionEngine
{
    public static function getVariantQuestions(int $variantId, string $lang): array
    {
        $cacheKey = sprintf('variant_q_%d_%s', $variantId, $lang);
        $cached = Cache::getFile($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $questions = Database::fetchAll(
            'SELECT id, external_id, question_type, is_required, text_en, text_es, config_json, condition_json, sort_order
             FROM test_questions
             WHERE variant_id = ? AND is_enabled = 1
             ORDER BY sort_order ASC, id ASC',
            [$variantId]
        );

        if (empty($questions)) {
            return [];
        }

        $qIds = array_map(static fn(array $q): int => (int)$q['id'], $questions);
        $placeholders = implode(',', array_fill(0, count($qIds), '?'));
        $options = Database::fetchAll(
            "SELECT id, question_id, option_label, text_en, text_es, dimension_code, weight, weights_json, sort_order
             FROM test_options
             WHERE question_id IN ({$placeholders})
             ORDER BY sort_order ASC, id ASC",
            $qIds
        );

        $byQuestion = [];
        foreach ($options as $opt) {
            $byQuestion[(int)$opt['question_id']][] = [
                'id'             => (int)$opt['id'],
                'label'          => (string)$opt['option_label'],
                'text'           => $lang === 'es' ? (string)$opt['text_es'] : (string)$opt['text_en'],
                'dimension_code' => $opt['dimension_code'],
                'weight'         => (float)$opt['weight'],
            ];
        }

        $result = [];
        foreach ($questions as $q) {
            $qId = (int)$q['id'];
            $result[] = [
                'id'          => $qId,
                'external_id' => (int)$q['external_id'],
                'type'        => (string)$q['question_type'],
                'required'    => (int)$q['is_required'] === 1,
                'text'        => $lang === 'es' ? (string)($q['text_es'] ?? '') : (string)($q['text_en'] ?? ''),
                'config'      => !empty($q['config_json']) ? (json_decode((string)$q['config_json'], true) ?: []) : [],
                'condition'   => !empty($q['condition_json']) ? (json_decode((string)$q['condition_json'], true) ?: null) : null,
                'options'     => $byQuestion[$qId] ?? [],
            ];
        }

        Cache::setFile($cacheKey, $result, 3600);
        return $result;
    }

    public static function invalidateVariantCache(int $variantId): void
    {
        Cache::deleteFile(sprintf('variant_q_%d_en', $variantId));
        Cache::deleteFile(sprintf('variant_q_%d_es', $variantId));
    }

    public static function shouldShowQuestion(array $question, array $answeredMap): bool
    {
        $cond = $question['condition'] ?? null;
        if (!is_array($cond) || empty($cond['show_if'])) {
            return true;
        }
        $rule = $cond['show_if'];
        $refQ = (int)($rule['question_id'] ?? 0);
        if ($refQ <= 0) {
            return true;
        }
        $actual = $answeredMap[$refQ] ?? null;
        if (array_key_exists('equals', $rule)) {
            return (string)$actual === (string)$rule['equals'];
        }
        return true;
    }
}

