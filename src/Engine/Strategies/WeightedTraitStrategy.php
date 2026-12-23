<?php
declare(strict_types=1);

namespace App\Engine\Strategies;

/**
 * Extensible strategy for Likert/scale and multi-trait assessments (e.g. Big Five, Emotional Intelligence).
 */
final class WeightedTraitStrategy implements ScoringStrategyInterface
{
    public function key(): string
    {
        return 'weighted_trait';
    }

    public function evaluate(array $answers, array $dimensions, array $config): array
    {
        $maxScale = (float)($config['max_scale'] ?? 5.0);
        $scores = [];
        $counts = [];
        foreach ($dimensions as $dim) {
            $code = (string)$dim['code'];
            $scores[$code] = 0.0;
            $counts[$code] = 0;
        }

        foreach ($answers as $ans) {
            $code = (string)($ans['dimension_code'] ?? '');
            if ($code === '' || !array_key_exists($code, $scores)) {
                continue;
            }
            $val = $ans['numeric_value'] !== null ? (float)$ans['numeric_value'] : (float)($ans['weight'] ?? 1.0);
            $scores[$code] += $val;
            $counts[$code]++;
        }

        $percentages = [];
        foreach ($scores as $code => $sum) {
            $maxPossible = max(1.0, $counts[$code] * $maxScale);
            $percentages[$code] = (int)max(0, min(100, round(($sum / $maxPossible) * 100)));
        }

        $ranked = $percentages;
        arsort($ranked);
        $keys = array_keys($ranked);

        return [
            'scores'         => $scores,
            'percentages'    => $percentages,
            'primary_code'   => (string)($keys[0] ?? ''),
            'secondary_code' => isset($keys[1]) ? (string)$keys[1] : null,
        ];
    }
}

