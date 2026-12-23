<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\Database;
use App\Core\Security;
use App\Models\User;

/**
 * Consent-verified partner invitation & compatibility engine.
 * Never links accounts automatically by email similarity.
 */
final class PartnerService
{
    public static function createInvitation(int $inviterUserId, array $resultRow, ?string $inviteeEmail, string $lang, string $ipHash): array
    {
        if (!Security::checkRateLimit('partner_invite_' . $inviterUserId, 10, 3600)) {
            return ['ok' => false, 'error' => $lang === 'es' ? 'Has alcanzado el límite horario de invitaciones.' : 'Hourly invitation limit reached.'];
        }

        $inviter = User::findById($inviterUserId);
        if ($inviter === null) {
            return ['ok' => false, 'error' => 'User not found.'];
        }

        $cleanEmail = $inviteeEmail !== null ? strtolower(trim($inviteeEmail)) : '';
        if ($cleanEmail !== '' && $cleanEmail === strtolower((string)$inviter['email'])) {
            return ['ok' => false, 'error' => $lang === 'es' ? 'No puedes invitarte a ti mismo.' : 'You cannot invite yourself.'];
        }

        $rawToken = Security::randomToken(32);
        $tokenHash = hash('sha256', $rawToken);
        $now = gmdate('Y-m-d H:i:s');
        $expiresAt = gmdate('Y-m-d H:i:s', time() + (7 * 86400));

        Database::query(
            "INSERT INTO partner_invitations (token_hash, inviter_user_id, inviter_result_id, test_id, invitee_email, status, expires_at, created_at)
             VALUES (?, ?, ?, ?, ?, 'pending', ?, ?)",
            [$tokenHash, $inviterUserId, (int)$resultRow['id'], (int)$resultRow['test_id'], $cleanEmail !== '' ? $cleanEmail : null, $expiresAt, $now]
        );
        $invId = Database::lastInsertId();

        $inviteUrl = App::getInstance()->url('/invite/' . $rawToken, $lang);

        if ($cleanEmail !== '' && filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
            $subject = $lang === 'es'
                ? $inviter['first_name'] . ' te invitó a comparar sus resultados'
                : $inviter['first_name'] . ' invited you to compare results';
            EmailService::sendTemplate($cleanEmail, $subject, 'partner-invite', [
                'inviterName' => (string)$inviter['first_name'],
                'inviteUrl'   => $inviteUrl,
                'lang'        => $lang,
            ]);
        }

        AnalyticsService::track('partner_invited', [
            'user_id' => $inviterUserId,
            'test_id' => (int)$resultRow['test_id'],
            'lang'    => $lang,
        ]);
        AuditService::log($inviterUserId, 'partner_invitation_created', 'partner_invitation', $invId, $ipHash);

        return ['ok' => true, 'invite_url' => $inviteUrl, 'invitation_id' => $invId];
    }

    public static function findPendingByToken(string $rawToken): ?array
    {
        if ($rawToken === '') {
            return null;
        }
        $hash = hash('sha256', $rawToken);
        $inv = Database::fetchOne(
            "SELECT pi.*, u.first_name AS inviter_name, t.slug AS test_slug
             FROM partner_invitations pi
             INNER JOIN users u ON u.id = pi.inviter_user_id
             INNER JOIN tests t ON t.id = pi.test_id
             WHERE pi.token_hash = ? AND pi.status = 'pending' AND pi.expires_at > ?
             LIMIT 1",
            [$hash, gmdate('Y-m-d H:i:s')]
        );
        return $inv;
    }

    public static function acceptInvitation(array $invitation, int $accepterUserId, array $accepterResult, string $ipHash): int
    {
        if ((int)$invitation['inviter_user_id'] === $accepterUserId) {
            throw new \RuntimeException('Cannot accept your own invitation.');
        }

        $inviterResult = Database::fetchOne('SELECT * FROM test_results WHERE id = ?', [(int)$invitation['inviter_result_id']]);
        if ($inviterResult === null) {
            throw new \RuntimeException('Inviter result missing.');
        }

        $pctA = json_decode((string)$inviterResult['percentages_json'], true) ?: [];
        $pctB = json_decode((string)$accepterResult['percentages_json'], true) ?: [];
        $snapshotA = json_decode((string)$inviterResult['interpretation_snapshot_json'], true) ?: [];

        // Compute alignment score (0-100) across shared dimensions
        $dims = array_unique(array_merge(array_keys($pctA), array_keys($pctB)));
        $diffSum = 0;
        $comparison = [];
        foreach ($dims as $code) {
            $va = (int)($pctA[$code] ?? 0);
            $vb = (int)($pctB[$code] ?? 0);
            $diffSum += abs($va - $vb);
            $comparison[$code] = [
                'a'       => $va,
                'b'       => $vb,
                'name_en' => $snapshotA['dimensions'][$code]['name_en'] ?? $code,
                'name_es' => $snapshotA['dimensions'][$code]['name_es'] ?? $code,
                'color'   => $snapshotA['dimensions'][$code]['color_hex'] ?? '#FD4439',
            ];
        }
        $alignment = max(0, min(100, (int)round(100 - ($diffSum / 2))));

        $compatSnapshot = [
            'alignment_score' => $alignment,
            'primary_a'       => (string)$inviterResult['primary_code'],
            'primary_b'       => (string)$accepterResult['primary_code'],
            'comparison'      => $comparison,
        ];

        $now = gmdate('Y-m-d H:i:s');
        $linkId = (int)Database::transaction(function () use ($invitation, $accepterUserId, $accepterResult, $compatSnapshot, $ipHash, $now): int {
            User::recordConsent($accepterUserId, 'partner_share', '1.0', $ipHash);

            Database::query(
                "UPDATE partner_invitations SET status = 'accepted', accepted_by_user_id = ?, accepted_at = ? WHERE id = ?",
                [$accepterUserId, $now, (int)$invitation['id']]
            );

            Database::query(
                "INSERT INTO couple_links (invitation_id, test_id, user_a_id, result_a_id, user_b_id, result_b_id, consent_a, consent_b, compatibility_snapshot_json, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, 1, 1, ?, 'active', ?)",
                [
                    (int)$invitation['id'],
                    (int)$invitation['test_id'],
                    (int)$invitation['inviter_user_id'],
                    (int)$invitation['inviter_result_id'],
                    $accepterUserId,
                    (int)$accepterResult['id'],
                    json_encode($compatSnapshot, JSON_UNESCAPED_UNICODE),
                    $now,
                ]
            );

            return Database::lastInsertId();
        });

        AnalyticsService::track('partner_completed', [
            'user_id' => $accepterUserId,
            'test_id' => (int)$invitation['test_id'],
        ]);
        AuditService::log($accepterUserId, 'partner_invitation_accepted', 'couple_link', $linkId, $ipHash);

        return $linkId;
    }

    public static function unlink(int $coupleLinkId, int $actorUserId, string $ipHash): bool
    {
        $link = Database::fetchOne(
            'SELECT id, user_a_id, user_b_id FROM couple_links WHERE id = ? LIMIT 1',
            [$coupleLinkId]
        );
        if ($link === null || ((int)$link['user_a_id'] !== $actorUserId && (int)$link['user_b_id'] !== $actorUserId)) {
            return false;
        }
        Database::query("UPDATE couple_links SET status = 'unlinked' WHERE id = ?", [$coupleLinkId]);
        AuditService::log($actorUserId, 'couple_unlinked', 'couple_link', $coupleLinkId, $ipHash);
        return true;
    }
}

