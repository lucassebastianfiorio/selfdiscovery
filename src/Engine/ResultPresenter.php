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
        // Guard against any legacy snapshot where a dimension's name was stored as its raw internal code (e.g. "FL", "NO", "GF", "RF")
        $hasAbbrevName = false;
        foreach ($dims as $c => $d) {
            $nEs = trim((string)($d['name_es'] ?? ''));
            $nEn = trim((string)($d['name_en'] ?? ''));
            if ($nEs === '' || strtoupper($nEs) === strtoupper((string)$c) || $nEn === '' || strtoupper($nEn) === strtoupper((string)$c)) {
                $hasAbbrevName = true;
                break;
            }
        }
        if ($hasAbbrevName && !empty($resultRow['test_version_id'])) {
            $dbNames = Database::fetchAll(
                'SELECT code, name_es, name_en, short_label_es, short_label_en FROM test_dimensions WHERE test_version_id = ?',
                [(int)$resultRow['test_version_id']]
            );
            foreach ($dbNames as $dn) {
                $dc = (string)$dn['code'];
                if (isset($dims[$dc])) {
                    if (!empty($dn['name_es']) && strtoupper((string)$dn['name_es']) !== strtoupper($dc)) {
                        $dims[$dc]['name_es'] = (string)$dn['name_es'];
                        $dims[$dc]['short_label_es'] = (string)$dn['name_es'];
                    }
                    if (!empty($dn['name_en']) && strtoupper((string)$dn['name_en']) !== strtoupper($dc)) {
                        $dims[$dc]['name_en'] = (string)$dn['name_en'];
                        $dims[$dc]['short_label_en'] = (string)$dn['name_en'];
                    }
                }
            }
            // Force recomputation of rich_report with the corrected full names (without mutating DB)
            unset($snapshot['rich_report_es'], $snapshot['rich_report_en']);
        }
        $primaryCode = (string)$resultRow['primary_code'];
        $modalityCode = (string)($resultRow['modality_code'] ?? $snapshot['modality_code'] ?? 'short');

        $primaryDim = $dims[$primaryCode] ?? reset($dims) ?: [];
        $primaryPct = (int)($percentages[$primaryCode] ?? 0);
        $algorithm  = (string)($resultRow['algorithm_used'] ?? $snapshot['algorithm'] ?? '');
        $secondaryCode = (string)($resultRow['secondary_code'] ?? '');
        $primaryFullSnap = $primaryDim[$isEs ? 'full_es' : 'full_en'] ?? [];

        // Server-side gate: Full report requires an active server-verified entitlement
        $isFullResult = $hasFullAccess;

        // Compute dominant wing metadata for Enneagram results (always safe to show alongside primary type)
        $wing = null;
        if ($algorithm === 'enneagram' && $secondaryCode !== '' && isset($dims[$secondaryCode])
            && preg_match('/^T([1-9])$/', $primaryCode, $pm) && preg_match('/^T([1-9])$/', $secondaryCode, $wm)) {
            $wDim = $dims[$secondaryCode];
            $wing = [
                'code'        => $secondaryCode,
                'notation'    => $pm[1] . 'w' . $wm[1],
                'percentage'  => (int)($percentages[$secondaryCode] ?? 0),
                'color_hex'   => (string)($wDim['color_hex'] ?? '#8B5CF6'),
                'name'        => (string)($isEs ? ($wDim['name_es'] ?? $secondaryCode) : ($wDim['name_en'] ?? $secondaryCode)),
                'short_label' => (string)($isEs ? ($wDim['short_label_es'] ?? $secondaryCode) : ($wDim['short_label_en'] ?? $secondaryCode)),
            ];
        }

        // Resolve frozen rich report from snapshot (or compute safely from original test_version_id for legacy snapshots)
        $richKey = $isEs ? 'rich_report_es' : 'rich_report_en';
        $richReport = is_array($snapshot[$richKey] ?? null) ? $snapshot[$richKey] : null;
        if ($richReport === null) {
            $testMeta = Database::fetchOne(
                'SELECT t.slug, tt.title FROM tests t LEFT JOIN test_translations tt ON tt.test_version_id = ? AND tt.lang = ? WHERE t.id = ? LIMIT 1',
                [(int)$resultRow['test_version_id'], $lang, (int)$resultRow['test_id']]
            );
            $versionRules = InterpretationEngine::loadVersionRules((int)$resultRow['test_version_id']);
            $richReport = InterpretationEngine::buildReport(
                (string)($testMeta['slug'] ?? ''),
                (string)($testMeta['title'] ?? ''),
                $lang,
                $percentages,
                $dims,
                $primaryCode,
                $secondaryCode !== '' ? $secondaryCode : null,
                $versionRules
            );
        }

        $output = [
            'result_token'   => (string)$resultRow['result_token'],
            'share_token'    => $resultRow['share_token'] ?? null,
            'test_id'        => (int)$resultRow['test_id'],
            'modality_code'  => $modalityCode,
            'algorithm_used' => $algorithm,
            'version_number' => (int)($snapshot['version_number'] ?? 1),
            'created_at'     => (string)$resultRow['created_at'],
            'unlocked'       => $isFullResult,
            'wing'           => $wing,
            'free_summary'   => $richReport['free_summary'] ?? null,
            'primary'        => [
                'code'       => $primaryCode,
                'percentage' => $primaryPct,
                'color_hex'  => (string)($primaryDim['color_hex'] ?? '#6258E8'),
                'icon_svg'   => (string)($primaryDim['icon_svg'] ?? ''),
                'name'       => (string)($isEs ? ($primaryDim['name_es'] ?? $primaryCode) : ($primaryDim['name_en'] ?? $primaryCode)),
                'teaser'     => (string)($isEs ? ($primaryDim['teaser_es'] ?? '') : ($primaryDim['teaser_en'] ?? '')),
                'center'     => (string)($primaryFullSnap['center'] ?? ''),
            ],
        ];

        // SERVER-SIDE SECURITY GATE: strip full_report completely unless user holds active entitlement
        if (!$isFullResult) {
            return $output;
        }

        $output['full_report'] = $richReport['full_report'] ?? null;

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
            $fullName = (string)($isEs ? ($d['name_es'] ?? '') : ($d['name_en'] ?? ''));
            $allDimensions[] = [
                'code'        => (string)$code,
                'score'       => (float)($scores[$code] ?? 0),
                'percentage'  => (int)($percentages[$code] ?? 0),
                'color_hex'   => (string)($d['color_hex'] ?? '#6258E8'),
                'icon_svg'    => (string)($d['icon_svg'] ?? ''),
                'name'        => $fullName !== '' ? $fullName : ($isEs ? 'Dimensión' : 'Dimension'),
                'short_label' => $fullName !== '' ? $fullName : ($isEs ? 'Dimensión' : 'Dimension'),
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
