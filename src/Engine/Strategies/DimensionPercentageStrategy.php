<?php
declare(strict_types=1);

namespace App\Engine\Strategies;

final class DimensionPercentageStrategy implements ScoringStrategyInterface
{
    public function key(): string
    {
        return 'dimension_percentage';
    }

    public function evaluate(array $answers, array $dimensions, array $config): array
    {
        $scores = [];
        foreach ($dimensions as $dim) {
            $scores[(string)$dim['code']] = 0.0;
        }

        foreach ($answers as $ans) {
            $weightsJson = !empty($ans['weights_json']) ? json_decode((string)$ans['weights_json'], true) : null;
            if (is_array($weightsJson) && !empty($weightsJson)) {
                foreach ($weightsJson as $code => $w) {
                    if (array_key_exists($code, $scores)) {
                        $scores[$code] += (float)$w;
                    }
                }
                continue;
            }

            $code = (string)($ans['dimension_code'] ?? '');
            $weight = isset($ans['weight']) ? (float)$ans['weight'] : 1.0;
            if ($code !== '' && array_key_exists($code, $scores)) {
                $scores[$code] += $weight;
            }
        }

        $total = array_sum($scores);
        $percentages = [];
        foreach ($scores as $code => $val) {
            $percentages[$code] = $total > 0 ? (int)round(($val / $total) * 100) : 0;
        }

        // Normalize rounding delta to 100%
        $sumPct = array_sum($percentages);
        if ($total > 0 && $sumPct !== 100 && !empty($percentages)) {
            $sorted = $percentages;
            arsort($sorted);
            $topKey = (string)array_key_first($sorted);
            $percentages[$topKey] += (100 - $sumPct);
        }

        $ranked = $scores;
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

