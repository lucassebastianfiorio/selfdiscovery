<?php
declare(strict_types=1);

namespace App\Engine\Strategies;

/**
 * Scoring strategy for Likert / rating-scale and multi-trait assessments (e.g. Big Five, EI, Wellbeing).
 *
 * Supports:
 * - Configurable scale bounds via scoring_config_json (`min_scale`, `max_scale`; defaults 1..5).
 * - Reverse-scored items via question config_json (`{"reverse": true}`).
 * - Multi-dimension weights via option `weights_json`.
 * - Independent per-dimension calculation (unanswered dimensions score 0% and never win).
 * - Deterministic tie-breaking: percentage DESC -> raw score DESC -> max-scale count DESC -> dimension order ASC.
 */
final class WeightedTraitStrategy implements ScoringStrategyInterface
{
    public function key(): string
    {
        return 'weighted_trait';
    }

    public function evaluate(array $answers, array $dimensions, array $config): array
    {
        $minScale = isset($config['min_scale']) && is_numeric($config['min_scale']) ? (float)$config['min_scale'] : 1.0;
        $maxScale = isset($config['max_scale']) && is_numeric($config['max_scale']) ? (float)$config['max_scale'] : 5.0;
        if ($maxScale <= $minScale) {
            $minScale = 1.0;
            $maxScale = 5.0;
        }

        $scores   = [];
        $counts   = [];
        $maxHits  = [];
        $maxSum   = [];
        $orderMap = [];
        $idx      = 0;

        foreach ($dimensions as $dim) {
            $code = (string)$dim['code'];
            $scores[$code]   = 0.0;
            $counts[$code]   = 0;
            $maxHits[$code]  = 0;
            $maxSum[$code]   = 0.0;
            $orderMap[$code] = $idx++;
        }

        foreach ($answers as $ans) {
            $qCfg = [];
            if (!empty($ans['question_config_json'])) {
                $decodedCfg = is_array($ans['question_config_json'])
                    ? $ans['question_config_json']
                    : json_decode((string)$ans['question_config_json'], true);
                if (is_array($decodedCfg)) {
                    $qCfg = $decodedCfg;
                }
            }

            $itemMin = isset($qCfg['min']) && is_numeric($qCfg['min']) ? (float)$qCfg['min'] : $minScale;
            $itemMax = isset($qCfg['max']) && is_numeric($qCfg['max']) ? (float)$qCfg['max'] : $maxScale;
            if ($itemMax <= $itemMin) {
                $itemMin = $minScale;
                $itemMax = $maxScale;
            }
            $isReverse = !empty($qCfg['reverse']);

            // Multi-dimension weighted option support (weights_json)
            $weightsJson = !empty($ans['weights_json'])
                ? (is_array($ans['weights_json']) ? $ans['weights_json'] : json_decode((string)$ans['weights_json'], true))
                : null;
            if (is_array($weightsJson) && !empty($weightsJson)) {
                foreach ($weightsJson as $code => $w) {
                    if (!array_key_exists((string)$code, $scores) || !is_numeric($w)) {
                        continue;
                    }
                    $val = $this->normalizeValue((float)$w, $itemMin, $itemMax, $isReverse);
                    $scores[(string)$code]  += $val;
                    $counts[(string)$code]  += 1;
                    $maxSum[(string)$code]  += $itemMax;
                    if (abs($val - $itemMax) < 0.001) {
                        $maxHits[(string)$code]++;
                    }
                }
                continue;
            }

            $code = (string)($ans['dimension_code'] ?? '');
            if ($code === '' || !array_key_exists($code, $scores)) {
                continue;
            }

            $rawVal = null;
            if (isset($ans['numeric_value']) && $ans['numeric_value'] !== null && is_numeric($ans['numeric_value'])) {
                $rawVal = (float)$ans['numeric_value'];
            } elseif (isset($ans['weight']) && $ans['weight'] !== null && is_numeric($ans['weight'])) {
                $rawVal = (float)$ans['weight'];
            }

            if ($rawVal === null || !is_finite($rawVal)) {
                continue;
            }

            $val = $this->normalizeValue($rawVal, $itemMin, $itemMax, $isReverse);
            $scores[$code] += $val;
            $counts[$code] += 1;
            $maxSum[$code] += $itemMax;
            if (abs($val - $itemMax) < 0.001) {
                $maxHits[$code]++;
            }
        }

        $percentages = [];
        foreach ($scores as $code => $sum) {
            if ($counts[$code] === 0 || $maxSum[$code] <= 0.0) {
                $percentages[$code] = 0;
                continue;
            }
            $pct = ($sum / $maxSum[$code]) * 100.0;
            $percentages[$code] = (int)max(0, min(100, round($pct)));
        }

        // Deterministic ranking: answered dimensions first, then percentage -> score -> maxHits -> sort order
        $codes = array_keys($scores);
        usort($codes, static function (string $a, string $b) use ($counts, $percentages, $scores, $maxHits, $orderMap): int {
            $aHas = $counts[$a] > 0 ? 1 : 0;
            $bHas = $counts[$b] > 0 ? 1 : 0;
            if ($bHas !== $aHas) {
                return $bHas <=> $aHas;
            }
            if ($percentages[$b] !== $percentages[$a]) {
                return $percentages[$b] <=> $percentages[$a];
            }
            if (abs($scores[$b] - $scores[$a]) > 0.0001) {
                return $scores[$b] <=> $scores[$a];
            }
            if ($maxHits[$b] !== $maxHits[$a]) {
                return $maxHits[$b] <=> $maxHits[$a];
            }
            return ($orderMap[$a] ?? 0) <=> ($orderMap[$b] ?? 0);
        });

        $primaryCode   = (isset($codes[0]) && $counts[$codes[0]] > 0) ? (string)$codes[0] : (string)($codes[0] ?? '');
        $secondaryCode = (isset($codes[1]) && $counts[$codes[1]] > 0) ? (string)$codes[1] : null;

        return [
            'scores'         => $scores,
            'percentages'    => $percentages,
            'primary_code'   => $primaryCode,
            'secondary_code' => $secondaryCode,
        ];
    }

    private function normalizeValue(float $raw, float $min, float $max, bool $reverse): float
    {
        $clamped = max($min, min($max, $raw));
        if ($reverse) {
            return ($min + $max) - $clamped;
        }
        return $clamped;
    }
}
