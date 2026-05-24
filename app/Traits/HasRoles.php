<?php

namespace App\Traits;

use App\Enums\AdminRole;

/**
 * HasRoles
 *
 * Mixin for the Admin model that provides role-checking helpers on top
 * of the AdminRole backed enum.  Keeps role logic off the model class
 * body while remaining available to every caller via $admin->hasRole(),
 * $admin->isSuperAdmin(), etc.
 *
 * Requires the consuming model to have:
 *   - $this->role  (AdminRole backed enum, via casts())
 */
trait HasRoles
{
    /**
     * Return true when this admin holds at least one of the given roles.
     *
     * Accepts AdminRole enum cases, raw strings, or any mix:
     *
     *   $admin->hasRole('super_admin')
     *   $admin->hasRole(AdminRole::SuperAdmin)
     *   $admin->hasRole(AdminRole::SuperAdmin, AdminRole::SubAdmin)
     *
     * Used by RoleMiddleware to gate entire route groups.  Not a
     * replacement for permission checks — use can() for action-level
     * decisions; use hasRole() only when the restriction is genuinely
     * role-wide (e.g. "only super_admin can access /settings").
     *
     * @param  AdminRole|string  ...$roles
     */
    public function hasRole(AdminRole|string ...$roles): bool
    {
        return in_array(
            $this->role->value,
            array_map(
                fn ($r) => $r instanceof AdminRole ? $r->value : $r,
                $roles
            ),
            true
        );
    }

    /**
     * Return true when this admin's role has privilege >= $target.
     *
     * Delegates to AdminRole::isAtLeast() which uses a numeric rank
     * hierarchy (staff=1, sub_admin=2, super_admin=3).
     *
     * Use in store() / update() to block privilege escalation:
     *
     *   $targetRole = AdminRole::from($validated['role']);
     *   abort_unless(auth('admin')->user()->canAssignRole($targetRole), 403);
     *
     * This prevents a sub_admin from creating or promoting another
     * admin to super_admin via a crafted form POST.
     */
    public function canAssignRole(AdminRole $target): bool
    {
        return $this->role->isAtLeast($target);
    }

    // ─── Convenience role checks ──────────────────────────────────────────────
    // Use these in Blade and controllers for readability.
    // Prefer can() for permission decisions; use these only when the logic
    // is truly role-wide rather than permission-based.

    /** True when this admin is a super_admin. */
    public function isSuperAdmin(): bool { return $this->role === AdminRole::SuperAdmin; }

    /** True when this admin is a sub_admin. */
    public function isSubAdmin(): bool { return $this->role === AdminRole::SubAdmin; }

    /** True when this admin is staff. */
    public function isStaff(): bool { return $this->role === AdminRole::Staff; }
}