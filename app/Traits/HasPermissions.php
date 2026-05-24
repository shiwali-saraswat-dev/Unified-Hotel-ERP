<?php

namespace App\Traits;

use App\Authorization\AdminPermissions;
use Illuminate\Support\Facades\Cache;

/**
 * HasPermissions
 *
 * Mixin for the Admin model that wires Eloquent's can() method to our
 * flat permission map in AdminPermissions.  Caches the resolved list
 * per admin so the permission map is only read once per 60-minute
 * window per admin, regardless of how many middleware / controller
 * checks fire on a single request.
 *
 * Cache lifecycle:
 *   - Populated on first can() call after login or cache expiry.
 *   - Busted automatically via the Admin model's booted() hook when
 *     the role column is dirtied through Eloquent.
 *   - Call clearPermissionsCache() manually after any bulk DB update
 *     that bypasses Eloquent events (e.g. Admin::where(...)->update()).
 *
 * Requires the consuming model to have:
 *   - $this->id          (int|string)
 *   - $this->role        (AdminRole backed enum, via casts())
 */
trait HasPermissions
{
    /**
     * Return the resolved permission list for this admin's role.
     *
     * Result is memoized in the cache under the key
     * "admin_permissions_{id}" for 60 minutes.  The wildcard ['*']
     * is returned as-is for super_admin — Admin::can() handles it.
     *
     * @return string[]
     */
    public function getPermissions(): array
    {
        return Cache::remember(
            "admin_permissions_{$this->id}",
            now()->addMinutes(60),
            fn () => AdminPermissions::for($this->role)
        );
    }

    /**
     * Check whether this admin holds the given permission.
     *
     * Overrides Authenticatable::can() so that $admin->can('rooms.view')
     * and Gate checks both delegate here.  The Gate::before() hook in
     * AppServiceProvider gives super_admin a blanket pass before this
     * method is even reached, but the wildcard check below acts as a
     * safety net for any path that bypasses Gate.
     *
     * @param  string  $permission  Dot-notation permission, e.g. 'rooms.view'
     * @param  mixed   $arguments   Unused; kept for Authenticatable compatibility
     */
    public function can($permission, $arguments = []): bool
    {
        $perms = $this->getPermissions();

        return in_array('*', $perms, true)
            || in_array($permission, $perms, true);
    }

    /**
     * Invalidate the cached permission list for this admin.
     *
     * Called automatically by the Admin model's booted() updating hook
     * when the role column changes.  Call manually after any operation
     * that modifies an admin's role without going through Eloquent
     * events, such as:
     *
     *   Admin::where('id', $id)->update(['role' => 'sub_admin']);
     *   // → must follow with:
     *   Admin::find($id)->clearPermissionsCache();
     */
    public function clearPermissionsCache(): void
    {
        Cache::forget("admin_permissions_{$this->id}");
    }
}