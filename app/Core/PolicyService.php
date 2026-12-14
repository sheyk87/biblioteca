<?php
declare(strict_types=1);

namespace App\Core;

final class PolicyService
{
    public static function isAdmin(?array $user): bool
    {
        if (!$user) {
            return false;
        }
        return (int) $user['is_admin'] === 1 || in_array('administrators', $user['groups'] ?? [], true);
    }

    public static function hasAnyRole(?array $user, array $slugs): bool
    {
        if (self::isAdmin($user)) {
            return true;
        }
        if (!$user) {
            return false;
        }
        $userGroups = $user['groups'] ?? [];
        foreach ($slugs as $slug) {
            if (in_array($slug, $userGroups, true)) {
                return true;
            }
        }
        return false;
    }

    public static function isAuditor(?array $user): bool
    {
        return self::hasAnyRole($user, ['auditores']);
    }

    public static function isCrisResearcher(?array $user): bool
    {
        return self::hasAnyRole($user, ['investigadores_cris', 'metadata_editors']);
    }

    public static function canReadItem(array $item, ?array $user): bool
    {
        $status = (string) ($item['status'] ?? 'workspace');
        if ($status === 'archived' && (int) ($item['in_archive'] ?? 0) === 1 && (int) ($item['discoverable'] ?? 1) === 1) {
            return true;
        }
        if (self::isAdmin($user)) {
            return true;
        }
        if (!$user) {
            return false;
        }
        if ((int) $item['submitter_id'] === (int) $user['id']) {
            return true;
        }
        if (str_starts_with($status, 'workflow_') && self::hasAnyRole($user, ['reviewers', 'metadata_editors'])) {
            return true;
        }
        return false;
    }

    public static function canEditItem(array $item, ?array $user): bool
    {
        if (self::isAdmin($user)) {
            return true;
        }
        if (!$user) {
            return false;
        }
        if ($item['status'] === 'workspace' && (int) $item['submitter_id'] === (int) $user['id']) {
            return true;
        }
        if (in_array($item['status'], ['workflow_step1', 'workflow_step2', 'workflow_step3'], true)
            && self::hasAnyRole($user, ['reviewers', 'metadata_editors'])) {
            return true;
        }
        return false;
    }

    public static function canReadBitstream(array $bitstream, array $item, ?array $user): array
    {
        $effectiveAccess = ($bitstream['access_level'] ?? 'inherit') === 'inherit'
            ? ($item['access_level'] ?? 'open')
            : $bitstream['access_level'];

        $embargoUntil = !empty($bitstream['embargo_until'])
            ? $bitstream['embargo_until']
            : ($item['embargo_until'] ?? null);

        if (self::isAdmin($user)) {
            return ['allowed' => true, 'reason' => 'admin', 'effective_access' => $effectiveAccess, 'embargo_until' => $embargoUntil];
        }

        if ($user && (int) $item['submitter_id'] === (int) $user['id']) {
            return ['allowed' => true, 'reason' => 'submitter', 'effective_access' => $effectiveAccess, 'embargo_until' => $embargoUntil];
        }

        if ($user && str_starts_with((string) $item['status'], 'workflow_') && self::hasAnyRole($user, ['reviewers', 'metadata_editors'])) {
            return ['allowed' => true, 'reason' => 'workflow', 'effective_access' => $effectiveAccess, 'embargo_until' => $embargoUntil];
        }

        if ((int) ($item['in_archive'] ?? 0) !== 1 || $item['status'] === 'withdrawn') {
            return ['allowed' => false, 'reason' => 'not_archived', 'effective_access' => $effectiveAccess, 'embargo_until' => $embargoUntil];
        }

        if ($effectiveAccess === 'open') {
            return ['allowed' => true, 'reason' => 'open', 'effective_access' => 'open', 'embargo_until' => null];
        }

        if ($effectiveAccess === 'embargo') {
            if ($embargoUntil !== null && $embargoUntil <= date('Y-m-d')) {
                return ['allowed' => true, 'reason' => 'embargo_lifted', 'effective_access' => 'open', 'embargo_until' => $embargoUntil];
            }
            return ['allowed' => false, 'reason' => 'embargoed', 'effective_access' => 'embargo', 'embargo_until' => $embargoUntil];
        }

        if ($effectiveAccess === 'campus') {
            if ($user !== null) {
                return ['allowed' => true, 'reason' => 'campus_authenticated', 'effective_access' => 'campus', 'embargo_until' => null];
            }
            return ['allowed' => false, 'reason' => 'campus_login_required', 'effective_access' => 'campus', 'embargo_until' => null];
        }

        // Check explicit resource_policies for restricted files
        if ($user !== null) {
            $pdo = Database::connection();
            $groupIds = $user['group_ids'] ?? [];
            $today = date('Y-m-d');
            $sql = 'SELECT id FROM resource_policies
                    WHERE resource_type = ? AND resource_id = ? AND action = ?
                      AND (start_date IS NULL OR start_date <= ?)
                      AND (end_date IS NULL OR end_date >= ?)
                      AND (eperson_id = ?' . (count($groupIds) > 0 ? ' OR group_id IN (' . implode(',', array_fill(0, count($groupIds), '?')) . ')' : '') . ')
                    LIMIT 1';
            $params = array_merge(['bitstream', (int) $bitstream['id'], 'READ', $today, $today, (int) $user['id']], $groupIds);
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            if ($stmt->fetchColumn()) {
                return ['allowed' => true, 'reason' => 'explicit_policy', 'effective_access' => 'restricted', 'embargo_until' => null];
            }
        }

        return ['allowed' => false, 'reason' => 'restricted', 'effective_access' => 'restricted', 'embargo_until' => null];
    }

    public static function canSubmitToCollection(int $collectionId, ?array $user): bool
    {
        if (!$user) {
            return false;
        }
        if (self::isAdmin($user) || self::hasAnyRole($user, ['submitters', 'reviewers', 'metadata_editors'])) {
            return true;
        }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM collection_roles WHERE collection_id = ? AND role_type IN ("submitter","admin") AND eperson_id = ? LIMIT 1');
        $stmt->execute([$collectionId, (int) $user['id']]);
        return (bool) $stmt->fetchColumn();
    }

    public static function canActOnWorkflowStep(array $wfItem, ?array $user): bool
    {
        if (!$user) {
            return false;
        }
        if (self::isAdmin($user)) {
            return true;
        }
        return match ($wfItem['current_step']) {
            'step1_review' => self::hasAnyRole($user, ['reviewers', 'metadata_editors']),
            'step2_edit' => self::hasAnyRole($user, ['metadata_editors']),
            'step3_approve' => self::hasAnyRole($user, ['metadata_editors']),
            default => false,
        };
    }
}
