<?php
declare(strict_types=1);

namespace App\Engine;

use App\Core\Database;

/**
 * Strictly enforces server-side separation between Free summary and Full permanent report.
 * When a user purchases Full access for a test, their original completed attempt unlocks
 * its full multi-dimension report immediately using the answers already stored.
 */
final class ResultPresenter
{
    public static function present(array $resultRow, string $lang, bool $hasFullAccess): array
    {
        $isEs = $lang === 'es';
        $scores = json_decode((string)$resultRow['scores_json'], true) ?: [];
        $percentages = json_decode((string)$resultRow['percentages_json'], true) ?: [];
        $snapshot = json_decode((string)$resultRow['interpretation_snapshot_json'], true) ?: [];
        $dims = $snapshot['dimensions'] ?? [];
        $primaryCode = (string)$resultRow['primary_code'];
        $modalityCode = (string)($resultRow['modality_code'] ?? $snapshot['modality_code'] ?? 'short');

        $primaryDim = $dims[$primaryCode] ?? reset($dims) ?: [];
        $primaryPct = (int)($percentages[$primaryCode] ?? 0);

        // Server-side gate: Full report requires an active server-verified entitlement
        $isFullResult = $hasFullAccess;

        $output = [
            'result_token'   => (string)$resultRow['result_token'],
            'share_token'    => $resultRow['share_token'] ?? null,
            'test_id'        => (int)$resultRow['test_id'],
            'modality_code'  => $modalityCode,
            'version_number' => (int)($snapshot['version_number'] ?? 1),
            'created_at'     => (string)$resultRow['created_at'],
            'unlocked'       => $isFullResult,
            'primary'        => [
                'code'       => $primaryCode,
                'percentage' => $primaryPct,
                'color_hex'  => (string)($primaryDim['color_hex'] ?? '#6258E8'),
                'icon_svg'   => (string)($primaryDim['icon_svg'] ?? ''),
                'name'       => (string)($isEs ? ($primaryDim['name_es'] ?? $primaryCode) : ($primaryDim['name_en'] ?? $primaryCode)),
                'teaser'     => (string)($isEs ? ($primaryDim['teaser_es'] ?? '') : ($primaryDim['teaser_en'] ?? '')),
            ],
        ];

        if (!$isFullResult) {
            return $output;
        }

        // Fallback for legacy Free snapshots created before full_en/full_es were stored in every snapshot:
        // read from the exact original test_version_id so historical version integrity is preserved.
        $needsFallback = empty($primaryDim[$isEs ? 'full_es' : 'full_en']);
        $fallbackByCode = [];
        if ($needsFallback && !empty($resultRow['test_version_id'])) {
            $dbDims = Database::fetchAll(
                'SELECT code, full_report_json_en, full_report_json_es FROM test_dimensions WHERE test_version_id = ?',
                [(int)$resultRow['test_version_id']]
            );
            foreach ($dbDims as $dd) {
                $fallbackByCode[(string)$dd['code']] = [
                    'full_en' => !empty($dd['full_report_json_en']) ? (json_decode((string)$dd['full_report_json_en'], true) ?: []) : [],
                    'full_es' => !empty($dd['full_report_json_es']) ? (json_decode((string)$dd['full_report_json_es'], true) ?: []) : [],
                ];
            }
        }

        // Full unlocked breakdown sorted descending by percentage
        $allDimensions = [];
        foreach ($dims as $code => $d) {
            $fullKey = $isEs ? 'full_es' : 'full_en';
            $fullData = !empty($d[$fullKey]) ? $d[$fullKey] : ($fallbackByCode[(string)$code][$fullKey] ?? []);
            $allDimensions[] = [
                'code'        => (string)$code,
                'score'       => (float)($scores[$code] ?? 0),
                'percentage'  => (int)($percentages[$code] ?? 0),
                'color_hex'   => (string)($d['color_hex'] ?? '#6258E8'),
                'icon_svg'    => (string)($d['icon_svg'] ?? ''),
                'name'        => (string)($isEs ? ($d['name_es'] ?? $code) : ($d['name_en'] ?? $code)),
                'short_label' => (string)($isEs ? ($d['short_label_es'] ?? $code) : ($d['short_label_en'] ?? $code)),
                'teaser'      => (string)($isEs ? ($d['teaser_es'] ?? '') : ($d['teaser_en'] ?? '')),
                'full'        => $fullData,
            ];
        }

        usort($allDimensions, static fn(array $a, array $b): int => $b['percentage'] <=> $a['percentage']);

        $primaryFullKey = $isEs ? 'full_es' : 'full_en';
        $output['dimensions'] = $allDimensions;
        $output['primary']['full'] = !empty($primaryDim[$primaryFullKey])
            ? $primaryDim[$primaryFullKey]
            : ($fallbackByCode[$primaryCode][$primaryFullKey] ?? []);

        return $output;
    }
}
