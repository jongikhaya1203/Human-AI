<?php
declare(strict_types=1);

namespace HumanAI\Core;

final class License
{
    /**
     * Returns true if the user (or their tenant) has an active license
     * for the given module code and it hasn't expired.
     */
    public static function has(int $userId, string $moduleCode): bool
    {
        $row = Database::one(
            "SELECT l.id, l.status, l.expires_at
               FROM licenses l
               JOIN modules  m ON m.id = l.module_id
               JOIN users    u ON u.id = ?
              WHERE m.code = ? AND m.is_active = 1
                AND (l.user_id = u.id OR (l.tenant_id IS NOT NULL AND l.tenant_id = u.tenant_id))
                AND l.status = 'active'
                AND (l.expires_at IS NULL OR l.expires_at > NOW())
              LIMIT 1",
            [$userId, $moduleCode]
        );
        return $row !== null;
    }

    public static function require(string $moduleCode): void
    {
        Auth::requireLogin();
        $u = Auth::user();
        if ($u && $u['role'] === 'admin') {
            return; // admins bypass
        }
        if (!$u || !self::has((int) $u['id'], $moduleCode)) {
            Response::abort(403, "You don't have an active license for the \"{$moduleCode}\" module.");
        }
    }

    /** @return array<int,array<string,mixed>> */
    public static function userLicenses(int $userId): array
    {
        return Database::all(
            "SELECT m.id AS module_id, m.code, m.name, m.description,
                    COALESCE(ul.status, tl.status) AS status,
                    COALESCE(ul.expires_at, tl.expires_at) AS expires_at,
                    CASE WHEN ul.id IS NOT NULL THEN 'user'
                         WHEN tl.id IS NOT NULL THEN 'tenant'
                         ELSE NULL END AS source
               FROM modules m
               LEFT JOIN licenses ul ON ul.module_id = m.id AND ul.user_id = ?
               LEFT JOIN users u     ON u.id = ?
               LEFT JOIN licenses tl ON tl.module_id = m.id AND tl.tenant_id = u.tenant_id
              WHERE m.is_active = 1
              ORDER BY m.name",
            [$userId, $userId]
        );
    }
}
