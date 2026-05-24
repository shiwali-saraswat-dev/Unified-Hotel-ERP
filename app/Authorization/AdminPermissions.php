<?php

namespace App\Authorization;

use App\Enums\AdminRole;

/**
 * AdminPermissions
 *
 * The single, canonical source of truth for every permission in the
 * admin panel.  Every layer that needs to make an access decision
 * (PermissionMiddleware, HasPermissions trait, sidebar Blade, unit
 * tests) reads from this one class — no permission string is defined
 * anywhere else.
 *
 * ── Naming convention ────────────────────────────────────────────────
 * Format  : <module>.<action>
 * Actions : view | create | edit | delete
 *
 * Namespace rule:
 *   'admins.*'     → admin-panel user management  (AdminsController)
 *   'users.*'      → reserved for frontend customer management
 *   'room_types.*' → RoomTypesController
 *   'rooms.*'      → RoomsController
 *   'services.*'   → ServicesController
 *   'contacts.*'   → ContactsController
 *
 * ── Note on force_delete ─────────────────────────────────────────────
 * force_delete has NO dedicated permission string.  At route level it
 * is gated by '*.delete' via PermissionMiddleware; inside the
 * controller it is further restricted to isSuperAdmin().  This two-
 * layer approach means sub_admin can never reach forceDelete() even
 * though they hold '*.delete' on some modules — the controller rejects
 * them before any DB call is made.
 *
 * ── Permission matrix ────────────────────────────────────────────────
 * ┌─────────────────────┬─────────────┬───────────┬───────┐
 * │ Permission          │ super_admin │ sub_admin │ staff │
 * ├─────────────────────┼─────────────┼───────────┼───────┤
 * │ admins.view         │      ✅      │     ✅    │   ❌  │
 * │ admins.create       │      ✅      │     ❌    │   ❌  │
 * │ admins.edit         │      ✅      │     ✅    │   ❌  │
 * │ admins.delete       │      ✅      │     ❌    │   ❌  │
 * ├─────────────────────┼─────────────┼───────────┼───────┤
 * │ room_types.view     │      ✅      │     ✅    │   ✅  │
 * │ room_types.create   │      ✅      │     ✅    │   ❌  │
 * │ room_types.edit     │      ✅      │     ✅    │   ❌  │
 * │ room_types.delete   │      ✅      │     ✅    │   ❌  │
 * ├─────────────────────┼─────────────┼───────────┼───────┤
 * │ rooms.view          │      ✅      │     ✅    │   ✅  │
 * │ rooms.create        │      ✅      │     ✅    │   ❌  │
 * │ rooms.edit          │      ✅      │     ✅    │   ❌  │
 * │ rooms.delete        │      ✅      │     ✅    │   ❌  │
 * ├─────────────────────┼─────────────┼───────────┼───────┤
 * │ services.view       │      ✅      │     ✅    │   ✅  │
 * │ services.create     │      ✅      │     ✅    │   ❌  │
 * │ services.edit       │      ✅      │     ✅    │   ❌  │
 * │ services.delete     │      ✅      │     ✅    │   ❌  │
 * ├─────────────────────┼─────────────┼───────────┼───────┤
 * │ contacts.view       │      ✅      │     ✅    │   ✅  │
 * └─────────────────────┴─────────────┴───────────┴───────┘
 */
final class AdminPermissions
{
    /**
     * Role → permission map.
     * '*' grants all permissions (super_admin wildcard).
     *
     * This is a private constant so nothing outside this class can
     * mutate or bypass it.  All reads go through the public API below.
     */
    private const MAP = [

        AdminRole::SuperAdmin->value => ['*'],

        AdminRole::SubAdmin->value => [
            // Admin-panel user management
            // sub_admin: view + edit only  (create & delete = super_admin only)
            'admins.view', 'admins.edit',

            // Room type management — full CRUD except force_delete
            'room_types.view', 'room_types.create', 'room_types.edit', 'room_types.delete',

            // Room management — full CRUD except force_delete
            'rooms.view', 'rooms.create', 'rooms.edit', 'rooms.delete',

            // Service management — full CRUD except force_delete
            'services.view', 'services.create', 'services.edit', 'services.delete',

            // Contacts — view only
            'contacts.view',
        ],

        AdminRole::Staff->value => [
            // Read-only access to operational data
            // Staff cannot create, edit, or delete anything
            'room_types.view',
            'rooms.view',
            'services.view',
            'contacts.view',
        ],

    ];

    // ─── Public API ───────────────────────────────────────────────────────────

    /**
     * Return the full permission list for the given role.
     *
     * Called by HasPermissions::getPermissions() and cached per-admin.
     * Returns ['*'] for super_admin — callers must handle the wildcard.
     *
     * @return string[]
     */
    public static function for(AdminRole $role): array
    {
        return self::MAP[$role->value] ?? [];
    }

    /**
     * Check a single permission for a given role.
     *
     * Handles the '*' wildcard so callers don't need to.
     * Used in unit tests and anywhere a role-level check is needed
     * without an Admin model instance.
     */
    public static function check(AdminRole $role, string $permission): bool
    {
        $permissions = self::for($role);

        return in_array('*', $permissions, true)
            || in_array($permission, $permissions, true);
    }

    /**
     * Return every unique, non-wildcard permission string defined in the map.
     *
     * Useful for:
     *   - Seeding a permissions table if you ever migrate to DB-driven RBAC
     *   - Asserting in tests that all route-level permissions exist in the map
     *   - Generating documentation
     *
     * @return string[]
     */
    public static function all(): array
    {
        $all = [];

        foreach (self::MAP as $permissions) {
            foreach ($permissions as $permission) {
                if ($permission !== '*') {
                    $all[] = $permission;
                }
            }
        }

        return array_values(array_unique($all));
    }

    /**
     * Return permissions grouped by module.
     *
     * Example output:
     *   [
     *     'admins'     => ['admins.view', 'admins.create', 'admins.edit', 'admins.delete'],
     *     'room_types' => ['room_types.view', ...],
     *     ...
     *   ]
     *
     * Useful for building permission-management UIs or role-summary tables.
     *
     * @return array<string, string[]>
     */
    public static function groupedByModule(): array
    {
        $grouped = [];

        foreach (self::all() as $permission) {
            [$module] = explode('.', $permission);
            $grouped[$module][] = $permission;
        }

        return $grouped;
    }
}