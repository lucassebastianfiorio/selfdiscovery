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

    /**
     * Generates structured, bilingual (neutral ES / EN) editorial interaction insights
     * for an unlocked couple report based on both partners' dimension distributions.
     */
    public static function buildInsights(array $compat, string $nameA, string $nameB, string $lang): array
    {
        $isEs = $lang === 'es';
        $alignment = (int)($compat['alignment_score'] ?? 0);
        $comparison = is_array($compat['comparison'] ?? null) ? $compat['comparison'] : [];
        $primaryA = (string)($compat['primary_a'] ?? '');
        $primaryB = (string)($compat['primary_b'] ?? '');

        $dimName = static function (string $code) use ($comparison, $isEs): string {
            $row = $comparison[$code] ?? null;
            if (!is_array($row)) {
                return $code;
            }
            return (string)($isEs ? ($row['name_es'] ?? $code) : ($row['name_en'] ?? $code));
        };

        $primNameA = $dimName($primaryA);
        $primNameB = $dimName($primaryB);

        // 1. Editorial overview by alignment band
        if ($alignment >= 75) {
            $bandLabel = $isEs ? 'Alta sintonía natural' : 'High Natural Alignment';
            $summary = $isEs
                ? "{$nameA} ({$primNameA}) y {$nameB} ({$primNameB}) comparten una frecuencia muy similar en la forma de interpretar el vínculo. Esta cercanía facilita el entendimiento cotidiano; el principal reto será mantener la intencionalidad y evitar dar por sentado lo que el otro necesita."
                : "{$nameA} ({$primNameA}) and {$nameB} ({$primNameB}) share a closely aligned rhythm in how you experience connection. Everyday understanding tends to flow naturally; the main opportunity is staying intentional rather than taking shared habits for granted.";
        } elseif ($alignment >= 45) {
            $bandLabel = $isEs ? 'Equilibrio complementario' : 'Balanced Complementarity';
            $summary = $isEs
                ? "{$nameA} ({$primNameA}) y {$nameB} ({$primNameB}) combinan puntos de encuentro claros con diferencias enriquecedoras. Entender cómo cada uno expresa cuidado permite traducir los gestos cotidianos sin malentendidos."
                : "{$nameA} ({$primNameA}) and {$nameB} ({$primNameB}) blend clear common ground with enriching differences. Understanding how each partner expresses care helps translate everyday gestures without misreading intentions.";
        } else {
            $bandLabel = $isEs ? 'Estilos muy complementarios' : 'Highly Complementary Styles';
            $summary = $isEs
                ? "{$nameA} ({$primNameA}) y {$nameB} ({$primNameB}) expresan y reciben el vínculo desde prioridades muy distintas. La diferencia no indica incompatibilidad, sino una oportunidad para crear acuerdos explícitos y aprender el idioma emocional del otro."
                : "{$nameA} ({$primNameA}) and {$nameB} ({$primNameB}) approach connection from distinctly different priorities. Contrast does not mean incompatibility—it invites explicit agreements and learning each other's emotional language.";
        }

        // 2. Analyze shared strengths (smallest gaps) and bridge areas (largest gaps)
        $ranked = [];
        foreach ($comparison as $code => $row) {
            $a = (int)($row['a'] ?? 0);
            $b = (int)($row['b'] ?? 0);
            $ranked[] = [
                'code' => (string)$code,
                'name' => $dimName((string)$code),
                'a'    => $a,
                'b'    => $b,
                'gap'  => abs($a - $b),
                'avg'  => ($a + $b) / 2.0,
            ];
        }

        $closest = $ranked;
        usort($closest, static function (array $x, array $y): int {
            $cmp = $x['gap'] <=> $y['gap'];
            return $cmp !== 0 ? $cmp : ($y['avg'] <=> $x['avg']);
        });

        $sharedStrengths = [];
        foreach (array_slice($closest, 0, 2) as $item) {
            if ($item['gap'] <= 20) {
                $sharedStrengths[] = [
                    'title' => $item['name'],
                    'text'  => $isEs
                        ? "Ambos coinciden con una diferencia mínima ({$item['a']}% vs. {$item['b']}%). Es un terreno seguro para reforzar acuerdos y celebrar lo que ya fluye bien."
                        : "You both align closely here ({$item['a']}% vs. {$item['b']}%). This is reliable common ground you can lean on when navigating busier seasons.",
                ];
            }
        }

        $widest = $ranked;
        usort($widest, static fn(array $x, array $y): int => $y['gap'] <=> $x['gap']);

        $bridgeAreas = [];
        foreach (array_slice($widest, 0, 2) as $item) {
            if ($item['gap'] >= 10) {
                $higherName = $item['a'] >= $item['b'] ? $nameA : $nameB;
                $lowerName  = $item['a'] >= $item['b'] ? $nameB : $nameA;
                $bridgeAreas[] = [
                    'title' => $item['name'],
                    'text'  => $isEs
                        ? "{$higherName} puntúa más alto en esta dimensión ({$item['a']}% / {$item['b']}%). Cuando {$lowerName} ofrece gestos pequeños pero constantes en esta área, el impacto emocional se multiplica."
                        : "{$higherName} places higher weight on this dimension ({$item['a']}% / {$item['b']}%). Small, deliberate gestures from {$lowerName} in this area carry outsized positive impact.",
                ];
            }
        }

        // 3. Curated communication strategies & weekly rituals
        $samePrimary = $primaryA !== '' && $primaryA === $primaryB;
        $strategies = [];
        if ($samePrimary) {
            $strategies[] = $isEs
                ? "Al compartir {$primNameA} como prioridad principal, hablen con claridad sobre los pequeños matices: incluso el mismo perfil puede expresarse de formas distintas."
                : "Because you both prioritize {$primNameA}, discuss the subtle nuances—even the same primary profile can look different in day-to-day habits.";
        } else {
            $strategies[] = $isEs
                ? "Traduce el cariño en el idioma del otro: {$nameA} recarga energía a través de {$primNameA}, mientras que {$nameB} lo hace especialmente mediante {$primNameB}."
                : "Translate care into your partner's language: {$nameA} feels most supported through {$primNameA}, while {$nameB} responds most strongly to {$primNameB}.";
        }

        $strategies[] = $isEs
            ? 'Eviten interpretar la ausencia de un gesto propio como falta de interés; pregunten con curiosidad cómo se ha sentido el otro esta semana.'
            : 'Avoid reading the absence of your preferred gesture as lack of care; ask with curiosity how your partner has felt supported this week.';

        $strategies[] = $isEs
            ? 'Acuerden una señal simple y sin reproches para pedir apoyo cuando el estrés diario reduzca la energía disponible.'
            : 'Agree on a simple, blame-free signal to ask for support when daily stress temporarily lowers your bandwidth.';

        $rituals = [
            $isEs
                ? "Ritual para {$nameA}: planifica una acción concreta de {$primNameA} al menos dos veces esta semana sin esperar a que lo pida."
                : "Ritual for {$nameA}: initiate one concrete {$primNameA} gesture at least twice this week without waiting to be asked.",
            $isEs
                ? "Ritual para {$nameB}: dedica un momento intencional enfocado en {$primNameB} y pregunta después qué detalle resonó más."
                : "Ritual for {$nameB}: create one intentional moment centered on {$primNameB} and ask afterward what resonated most.",
            $isEs
                ? 'Chequeo semanal de 15 minutos sin pantallas: cada persona comparte una cosa que agradeció y un ajuste pequeño para la semana siguiente.'
                : '15-minute screen-free weekly check-in: each partner shares one appreciation and one small request for the week ahead.',
        ];

        return [
            'band_label'       => $bandLabel,
            'summary'          => $summary,
            'shared_strengths' => $sharedStrengths,
            'bridge_areas'     => $bridgeAreas,
            'strategies'       => $strategies,
            'rituals'          => $rituals,
        ];
    }
}

