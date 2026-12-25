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
        $minScale = isset($config['min_scale']) ? (float)$config['min_scale'] : 1.0;
        $maxScale = isset($config['max_scale']) ? (float)$config['max_scale'] : 5.0;
        if ($maxScale <= $minScale) {
            $minScale = 1.0;
            $maxScale = 5.0;
        }

        $scores = [];
        foreach ($dimensions as $dim) {
            $scores[(string)$dim['code']] = 0.0;
        }

        foreach ($answers as $ans) {
            $qCfg = [];
            if (!empty($ans['question_config_json'])) {
                $decoded = is_array($ans['question_config_json'])
                    ? $ans['question_config_json']
                    : json_decode((string)$ans['question_config_json'], true);
                if (is_array($decoded)) {
                    $qCfg = $decoded;
                }
            }
            $isReverse = !empty($qCfg['reverse']) || !empty($ans['reverse']);

            $weightsJson = !empty($ans['weights_json']) ? json_decode((string)$ans['weights_json'], true) : null;
            if (is_array($weightsJson) && !empty($weightsJson)) {
                foreach ($weightsJson as $code => $w) {
                    if (array_key_exists($code, $scores)) {
                        $val = (float)$w;
                        if ($isReverse) {
                            $val = ($maxScale + $minScale) - max($minScale, min($maxScale, $val));
                        }
                        $scores[$code] += max(0.0, $val);
                    }
                }
                continue;
            }

            $code = (string)($ans['dimension_code'] ?? '');
            $weight = isset($ans['numeric_value']) && $ans['numeric_value'] !== null && $ans['numeric_value'] !== ''
                ? (float)$ans['numeric_value']
                : (isset($ans['weight']) ? (float)$ans['weight'] : 1.0);
            if ($isReverse) {
                $weight = ($maxScale + $minScale) - max($minScale, min($maxScale, $weight));
            }
            if ($code !== '' && array_key_exists($code, $scores)) {
                $scores[$code] += max(0.0, $weight);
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

