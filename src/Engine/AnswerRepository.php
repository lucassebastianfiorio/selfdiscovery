<?php
declare(strict_types=1);

namespace App\Engine;

use App\Core\Database;
use App\Core\Security;

final class AnswerRepository
{
    private const GUEST_COOKIE = 'SDT_GUEST';
    private const GUEST_TTL    = 1209600; // 14 days
    private static ?string $cachedGuestHash = null;

    public static function resetGuestCache(): void
    {
        self::$cachedGuestHash = null;
    }

    public static function guestSessionHash(): string
    {
        if (self::$cachedGuestHash !== null) {
            return self::$cachedGuestHash;
        }

        Security::startSession();

        $token = null;
        if (!empty($_SESSION['_guest_sid']) && is_string($_SESSION['_guest_sid']) && strlen($_SESSION['_guest_sid']) >= 32) {
            $token = $_SESSION['_guest_sid'];
        } elseif (!empty($_COOKIE[self::GUEST_COOKIE]) && is_string($_COOKIE[self::GUEST_COOKIE]) && preg_match('/^[a-f0-9]{48,64}$/', $_COOKIE[self::GUEST_COOKIE])) {
            $token = $_COOKIE[self::GUEST_COOKIE];
            $_SESSION['_guest_sid'] = $token;
        }

        if ($token === null) {
            $token = Security::randomToken(24);
            $_SESSION['_guest_sid'] = $token;
        }

        // Persist guest token in an HttpOnly cookie so closing/reopening the browser preserves the attempt
        if (!headers_sent() && (($_COOKIE[self::GUEST_COOKIE] ?? '') !== $token)) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
            $cookiePath = \App\Core\App::getInstance()->basePath();
            if ($cookiePath === '') {
                $cookiePath = '/';
            }
            setcookie(self::GUEST_COOKIE, $token, [
                'expires'  => time() + self::GUEST_TTL,
                'path'     => $cookiePath,
                'domain'   => '',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            $_COOKIE[self::GUEST_COOKIE] = $token;
        }

        self::$cachedGuestHash = hash('sha256', $token);
        return self::$cachedGuestHash;
    }

    public static function findOrCreateAttempt(array $test, array $version, array $variant, string $lang, ?array $user, bool $forceNew = false): array
    {
        $userId = $user !== null ? (int)$user['id'] : null;
        $guestHash = self::guestSessionHash();

        if (!$forceNew) {
            $existing = $userId !== null
                ? Database::fetchOne(
                    "SELECT * FROM test_attempts
                     WHERE user_id = ? AND test_id = ? AND test_version_id = ? AND variant_id = ? AND status IN ('started','in_progress')
                     ORDER BY id DESC LIMIT 1",
                    [$userId, (int)$test['id'], (int)$version['id'], (int)$variant['id']]
                )
                : Database::fetchOne(
                    "SELECT * FROM test_attempts
                     WHERE guest_session_hash = ? AND user_id IS NULL AND test_id = ? AND test_version_id = ? AND variant_id = ? AND status IN ('started','in_progress')
                     ORDER BY id DESC LIMIT 1",
                    [$guestHash, (int)$test['id'], (int)$version['id'], (int)$variant['id']]
                );

            if ($existing !== null) {
                return $existing;
            }
        }

        $questions = QuestionEngine::getVariantQuestions((int)$variant['id'], $lang);
        $limit = !empty($variant['question_limit']) ? (int)$variant['question_limit'] : 0;
        $order = array_map(static fn(array $q): int => (int)$q['id'], $questions);
        if ((int)$variant['shuffle_questions'] === 1) {
            shuffle($order);
        }
        if ($limit > 0 && count($order) > $limit) {
            $order = array_slice($order, 0, $limit);
        }

        $uuid = self::generateUuidV4();
        $now = gmdate('Y-m-d H:i:s');
        $isAdmin = ($user !== null && $user['role'] === 'admin') ? 1 : 0;
        $modalityCode = (string)($variant['modality_code'] ?? $variant['slug'] ?? 'short');

        Database::query(
            'INSERT INTO test_attempts (attempt_uuid, user_id, guest_session_hash, test_id, test_version_id, variant_id, modality_code, lang, status, current_question_index, question_order_json, is_admin_test, started_at, last_activity_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'started\', 0, ?, ?, ?, ?)',
            [
                $uuid,
                $userId,
                $guestHash,
                (int)$test['id'],
                (int)$version['id'],
                (int)$variant['id'],
                $modalityCode,
                $lang,
                json_encode($order),
                $isAdmin,
                $now,
                $now,
            ]
        );

        return Database::fetchOne('SELECT * FROM test_attempts WHERE id = ?', [Database::lastInsertId()]);
    }

    public static function saveAnswer(int $attemptId, int $questionId, ?int $optionId, ?array $selectedOptions, ?float $numericValue, int $nextIndex): void
    {
        $now = gmdate('Y-m-d H:i:s');
        Database::query(
            'INSERT INTO attempt_answers (attempt_id, question_id, option_id, selected_options_json, numeric_value, answered_at)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                option_id = VALUES(option_id),
                selected_options_json = VALUES(selected_options_json),
                numeric_value = VALUES(numeric_value),
                answered_at = VALUES(answered_at)',
            [
                $attemptId,
                $questionId,
                $optionId,
                $selectedOptions !== null ? json_encode($selectedOptions) : null,
                $numericValue,
                $now,
            ]
        );

        Database::query(
            "UPDATE test_attempts
             SET status = IF(status = 'completed', 'completed', 'in_progress'),
                 current_question_index = GREATEST(current_question_index, ?),
                 last_activity_at = ?
             WHERE id = ?",
            [$nextIndex, $now, $attemptId]
        );
    }

    public static function getAnswersMap(int $attemptId): array
    {
        $rows = Database::fetchAll(
            'SELECT question_id, option_id, selected_options_json, numeric_value FROM attempt_answers WHERE attempt_id = ?',
            [$attemptId]
        );
        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row['question_id']] = [
                'option_id'        => $row['option_id'] !== null ? (int)$row['option_id'] : null,
                'selected_options' => !empty($row['selected_options_json']) ? json_decode((string)$row['selected_options_json'], true) : null,
                'numeric_value'    => $row['numeric_value'] !== null ? (float)$row['numeric_value'] : null,
            ];
        }
        return $map;
    }

    public static function finalizeAttempt(array $attempt): array
    {
        $existing = Database::fetchOne('SELECT * FROM test_results WHERE attempt_id = ? LIMIT 1', [(int)$attempt['id']]);
        if ($existing !== null) {
            return $existing;
        }

        $version = Database::fetchOne('SELECT * FROM test_versions WHERE id = ?', [(int)$attempt['test_version_id']]);
        $modality = Database::fetchOne('SELECT * FROM test_modalities WHERE id = ?', [(int)$attempt['variant_id']]);
        $modalityCode = (string)($attempt['modality_code'] ?? $modality['modality_code'] ?? 'short');
        $dimensions = Database::fetchAll(
            'SELECT * FROM test_dimensions WHERE test_version_id = ? ORDER BY sort_order ASC, id ASC',
            [(int)$attempt['test_version_id']]
        );

        $enrichedAnswers = Database::fetchAll(
            'SELECT aa.question_id, aa.option_id, aa.selected_options_json, aa.numeric_value,
                    o.dimension_code, o.weight, o.weights_json,
                    q.config_json AS question_config_json
             FROM attempt_answers aa
             LEFT JOIN test_options o ON o.id = aa.option_id
             LEFT JOIN test_questions q ON q.id = aa.question_id
             WHERE aa.attempt_id = ?',
            [(int)$attempt['id']]
        );

        // Batch-expand multiple_choice selected_options_json in a single query (zero N+1)
        $allMultiOptIds = [];
        foreach ($enrichedAnswers as $row) {
            if (!empty($row['selected_options_json'])) {
                $optIds = json_decode((string)$row['selected_options_json'], true);
                if (is_array($optIds)) {
                    foreach ($optIds as $oid) {
                        $allMultiOptIds[(int)$oid] = (int)$oid;
                    }
                }
            }
        }
        $multiOptsById = [];
        if (!empty($allMultiOptIds)) {
            $idList = array_values($allMultiOptIds);
            $ph = implode(',', array_fill(0, count($idList), '?'));
            $multiRows = Database::fetchAll(
                "SELECT id, dimension_code, weight, weights_json FROM test_options WHERE id IN ({$ph})",
                $idList
            );
            foreach ($multiRows as $mr) {
                $multiOptsById[(int)$mr['id']] = $mr;
            }
        }

        $expanded = [];
        foreach ($enrichedAnswers as $row) {
            if (!empty($row['selected_options_json'])) {
                $optIds = json_decode((string)$row['selected_options_json'], true);
                if (is_array($optIds) && !empty($optIds)) {
                    foreach ($optIds as $oid) {
                        $mo = $multiOptsById[(int)$oid] ?? null;
                        if ($mo !== null) {
                            $expanded[] = [
                                'dimension_code'       => $mo['dimension_code'],
                                'weight'               => $mo['weight'],
                                'weights_json'         => $mo['weights_json'],
                                'numeric_value'        => $row['numeric_value'],
                                'question_config_json' => $row['question_config_json'] ?? null,
                            ];
                        }
                    }
                    continue;
                }
            }
            $expanded[] = $row;
        }

        // Per-modality scoring algorithm & config (falls back to version defaults)
        $algorithm = !empty($modality['scoring_algorithm']) ? (string)$modality['scoring_algorithm'] : (string)$version['scoring_algorithm'];
        $scoringConfig = !empty($modality['scoring_config_json'])
            ? (json_decode((string)$modality['scoring_config_json'], true) ?: [])
            : (!empty($version['scoring_config_json']) ? (json_decode((string)$version['scoring_config_json'], true) ?: []) : []);

        $engine = new ScoringEngine();
        $eval = $engine->evaluate($algorithm, $expanded, $dimensions, $scoringConfig);

        // Build immutable interpretation snapshot (both EN & ES frozen forever, scoped to modality)
        $snapshot = [
            'version_number'  => (int)$version['version_number'],
            'modality_code'   => $modalityCode,
            'result_template' => (string)($modality['result_template'] ?? ($modalityCode === 'full' ? 'dimensions_donut' : 'summary_card')),
            'algorithm'       => $algorithm,
            'dimensions'      => [],
        ];
        foreach ($dimensions as $dim) {
            $code = (string)$dim['code'];
            $entry = [
                'code'           => $code,
                'color_hex'      => (string)$dim['color_hex'],
                'icon_svg'       => (string)($dim['icon_svg'] ?? ''),
                'name_en'        => (string)$dim['name_en'],
                'name_es'        => (string)$dim['name_es'],
                'short_label_en' => (string)$dim['short_label_en'],
                'short_label_es' => (string)$dim['short_label_es'],
                'teaser_en'      => (string)($dim['teaser_en'] ?? ''),
                'teaser_es'      => (string)($dim['teaser_es'] ?? ''),
            ];
            // Always snapshot full_report data immutably so upgrading a Free attempt to Full
            // unlocks the full report from the exact original answers without retaking the quiz.
            // Server-side ResultPresenter strips full_en/full_es unless the user has an active entitlement.
            $entry['full_en'] = !empty($dim['full_report_json_en']) ? (json_decode((string)$dim['full_report_json_en'], true) ?: []) : [];
            $entry['full_es'] = !empty($dim['full_report_json_es']) ? (json_decode((string)$dim['full_report_json_es'], true) ?: []) : [];
            $snapshot['dimensions'][$code] = $entry;
        }

        // Freeze versioned rich interpretation (ES & EN) immutably in the result snapshot
        $testRow = Database::fetchOne('SELECT slug FROM tests WHERE id = ? LIMIT 1', [(int)$attempt['test_id']]);
        $testSlug = (string)($testRow['slug'] ?? '');
        $trRows = Database::fetchAll('SELECT lang, title FROM test_translations WHERE test_version_id = ?', [(int)$attempt['test_version_id']]);
        $titles = array_column($trRows, 'title', 'lang');
        $versionRules = InterpretationEngine::loadVersionRules((int)$attempt['test_version_id']);

        $snapshot['rich_report_es'] = InterpretationEngine::buildReport(
            $testSlug,
            (string)($titles['es'] ?? $testSlug),
            'es',
            $eval['percentages'],
            $snapshot['dimensions'],
            (string)$eval['primary_code'],
            $eval['secondary_code'] !== null ? (string)$eval['secondary_code'] : null,
            $versionRules
        );
        $snapshot['rich_report_en'] = InterpretationEngine::buildReport(
            $testSlug,
            (string)($titles['en'] ?? $testSlug),
            'en',
            $eval['percentages'],
            $snapshot['dimensions'],
            (string)$eval['primary_code'],
            $eval['secondary_code'] !== null ? (string)$eval['secondary_code'] : null,
            $versionRules
        );

        $token = Security::randomToken(32);
        // Generate a non-sensitive public share token for all finalized results (ShareController only exposes primary profile + teaser, never PII or Full report)
        $shareToken = substr(Security::randomToken(16), 0, 24);
        $now = gmdate('Y-m-d H:i:s');

        Database::transaction(function () use ($attempt, $algorithm, $modalityCode, $eval, $snapshot, $token, $shareToken, $now): void {
            Database::query(
                "UPDATE test_attempts SET status = 'completed', completed_at = ?, last_activity_at = ? WHERE id = ?",
                [$now, $now, (int)$attempt['id']]
            );

            Database::query(
                'INSERT INTO test_results (result_token, share_token, attempt_id, user_id, guest_session_hash, test_id, test_version_id, modality_id, modality_code, lang, algorithm_used, scores_json, percentages_json, primary_code, secondary_code, interpretation_snapshot_json, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $token,
                    $shareToken,
                    (int)$attempt['id'],
                    $attempt['user_id'] !== null ? (int)$attempt['user_id'] : null,
                    $attempt['guest_session_hash'],
                    (int)$attempt['test_id'],
                    (int)$attempt['test_version_id'],
                    (int)$attempt['variant_id'],
                    $modalityCode,
                    (string)$attempt['lang'],
                    $algorithm,
                    json_encode($eval['scores'], JSON_UNESCAPED_UNICODE),
                    json_encode($eval['percentages'], JSON_UNESCAPED_UNICODE),
                    (string)$eval['primary_code'],
                    $eval['secondary_code'],
                    json_encode($snapshot, JSON_UNESCAPED_UNICODE),
                    $now,
                ]
            );
        });

        return Database::fetchOne('SELECT * FROM test_results WHERE result_token = ?', [$token]);
    }

    /**
     * Claim guest attempts and results when a user registers or logs in.
     * If a specific result token is provided, validates ownership and prevents hijacking another user's attempt.
     *
     * @return array{claimed_results:int, token_status:string}
     */
    public static function attachGuestRecordsToUser(int $userId, ?string $specificResultToken = null): array
    {
        $guestHash = self::guestSessionHash();
        $claimedResults = 0;

        Database::transaction(function () use ($userId, $guestHash, &$claimedResults): void {
            Database::query(
                'UPDATE test_attempts SET user_id = ? WHERE guest_session_hash = ? AND user_id IS NULL',
                [$userId, $guestHash]
            );
            $stmt = Database::query(
                'UPDATE test_results SET user_id = ? WHERE guest_session_hash = ? AND user_id IS NULL',
                [$userId, $guestHash]
            );
            $claimedResults = $stmt->rowCount();
        });

        $tokenStatus = 'none';
        if ($specificResultToken !== null && $specificResultToken !== '') {
            $res = Database::fetchOne(
                'SELECT id, user_id, guest_session_hash FROM test_results WHERE result_token = ? LIMIT 1',
                [$specificResultToken]
            );
            if ($res === null) {
                $tokenStatus = 'not_found';
            } elseif ((int)($res['user_id'] ?? 0) === $userId) {
                $tokenStatus = 'owned';
            } elseif ($res['user_id'] !== null) {
                $tokenStatus = 'owned_by_other';
            } else {
                // Guest result whose cookie/session hash did not match: cannot claim blindly
                $tokenStatus = 'not_claimable';
            }
        }

        return [
            'claimed_results' => $claimedResults,
            'token_status'    => $tokenStatus,
        ];
    }

    /**
     * Returns a map of test_id => latest completed result info for the current user (or guest cookie).
     * Single lightweight query — zero N+1 overhead.
     *
     * @return array<int, array{result_token:string, created_at:string}>
     */
    public static function completedTestMap(?int $userId): array
    {
        if ($userId !== null && $userId > 0) {
            $rows = Database::fetchAll(
                'SELECT test_id, result_token, created_at
                 FROM test_results
                 WHERE user_id = ?
                 ORDER BY id DESC',
                [$userId]
            );
        } else {
            $guestHash = self::guestSessionHash();
            $rows = Database::fetchAll(
                'SELECT test_id, result_token, created_at
                 FROM test_results
                 WHERE user_id IS NULL AND guest_session_hash = ?
                 ORDER BY id DESC',
                [$guestHash]
            );
        }

        $map = [];
        foreach ($rows as $r) {
            $tid = (int)$r['test_id'];
            if (!isset($map[$tid])) {
                $map[$tid] = [
                    'result_token' => (string)$r['result_token'],
                    'created_at'   => (string)$r['created_at'],
                ];
            }
        }
        return $map;
    }

    private static function generateUuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}

