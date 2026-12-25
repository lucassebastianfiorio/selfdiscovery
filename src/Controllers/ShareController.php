<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\AnalyticsService;
use App\Services\AuthService;

/**
 * Public, non-sensitive share card for finalized results (exposes only primary profile & teaser, zero PII or Full report data).
 */
final class ShareController
{
    public function show(Request $request): void
    {
        $shareToken = (string)$request->param('token', '');
        if ($shareToken === '') {
            Response::abort(404);
        }

        $row = Database::fetchOne(
            "SELECT r.test_id, r.test_version_id, r.modality_code, r.primary_code, r.percentages_json, r.interpretation_snapshot_json,
                    t.slug AS test_slug, tt.title AS test_title
             FROM test_results r
             INNER JOIN tests t ON t.id = r.test_id
             LEFT JOIN test_translations tt ON tt.test_version_id = r.test_version_id AND tt.lang = ?
             WHERE r.share_token = ?
             LIMIT 1",
            [$request->lang(), $shareToken]
        );

        if ($row === null) {
            Response::abort(404);
        }

        $lang = $request->lang();
        $isEs = $lang === 'es';
        $snap = json_decode((string)$row['interpretation_snapshot_json'], true) ?: [];
        $code = (string)$row['primary_code'];
        $dim = $snap['dimensions'][$code] ?? [];

        AnalyticsService::track('free_result_shared', [
            'test_id'       => (int)$row['test_id'],
            'modality_code' => (string)($row['modality_code'] ?? 'short'),
            'lang'          => $lang,
        ]);

        Response::view('evaluation/share-card', [
            'request'     => $request,
            'pageTitle'   => ($row['test_title'] ?? 'Assessment') . ' — ' . ($isEs ? ($dim['name_es'] ?? $code) : ($dim['name_en'] ?? $code)),
            'testSlug'    => (string)$row['test_slug'],
            'testTitle'   => (string)($row['test_title'] ?? $row['test_slug']),
            'primaryName' => (string)($isEs ? ($dim['name_es'] ?? $code) : ($dim['name_en'] ?? $code)),
            'primaryDesc' => (string)($isEs ? ($dim['teaser_es'] ?? '') : ($dim['teaser_en'] ?? '')),
            'colorHex'    => (string)($dim['color_hex'] ?? '#FD4439'),
            'user'        => AuthService::currentUser(),
        ]);
    }
}

