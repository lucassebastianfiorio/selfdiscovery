<?php
declare(strict_types=1);

namespace App\Engine\Strategies;

/**
 * Extensible strategy for rule-based / threshold archetype tests (e.g. Attachment Style).
 */
final class ArchetypeRuleStrategy implements ScoringStrategyInterface
{
    public function key(): string
    {
        return 'archetype_rule';
    }

    public function evaluate(array $answers, array $dimensions, array $config): array
    {
        $baseStrategy = (string)($config['base_strategy'] ?? 'dimension_percentage');
        $base = $baseStrategy === 'weighted_trait'
            ? (new WeightedTraitStrategy())->evaluate($answers, $dimensions, $config)
            : (new DimensionPercentageStrategy())->evaluate($answers, $dimensions, $config);

        $rules = is_array($config['rules'] ?? null) ? $config['rules'] : [];

        foreach ($rules as $rule) {
            $target = (string)($rule['result_code'] ?? '');
            $conditions = is_array($rule['when'] ?? null) ? $rule['when'] : [];
            if ($target === '' || empty($conditions)) {
                continue;
            }
            $matched = true;
            foreach ($conditions as $dimCode => $bound) {
                $pct = (int)($base['percentages'][$dimCode] ?? 0);
                if (is_array($bound)) {
                    if (isset($bound['min']) && $pct < (int)$bound['min']) {
                        $matched = false;
                        break;
                    }
                    if (isset($bound['max']) && $pct > (int)$bound['max']) {
                        $matched = false;
                        break;
                    }
                } else {
                    if ($pct < (int)$bound) {
                        $matched = false;
                        break;
                    }
                }
            }
            if ($matched) {
                $base['primary_code'] = $target;
                break;
            }
        }

        return $base;
    }
}

