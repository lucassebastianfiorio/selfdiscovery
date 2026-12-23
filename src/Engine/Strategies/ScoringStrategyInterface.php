<?php
declare(strict_types=1);

namespace App\Engine\Strategies;

interface ScoringStrategyInterface
{
    public function key(): string;

    /**
     * @param array $answers    Rows from attempt_answers joined with option metadata
     * @param array $dimensions Rows from test_dimensions for the version
     * @param array $config     Decoded scoring_config_json
     * @return array{scores: array<string,float>, percentages: array<string,int>, primary_code: string, secondary_code: ?string}
     */
    public function evaluate(array $answers, array $dimensions, array $config): array;
}

