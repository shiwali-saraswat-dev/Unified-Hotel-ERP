<?php

namespace App\Http\Middleware;

use App\Enums\AdminRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RoleMiddleware
 *
 * Route-level gate that restricts an entire group of routes to one or
 * more specific roles.  Applied in admin.php before PermissionMiddleware
 * so that unauthenticated requests and role mismatches are rejected at
 * the outermost layer without reading the permission map at all.
 *
 * Registration (bootstrap/app.php):
 *   $middleware->alias(['role' => RoleMiddleware::class]);
 *
 * Usage in routes:
 *   Route::middleware('role:super_admin,sub_admin')->group(fn () => ...);
 *
 * When to use RoleMiddleware vs PermissionMiddleware:
 *   - RoleMiddleware  → block an entire route GROUP by role
 *                       (e.g. staff cannot access /admins at all)
 *   - PermissionMiddleware → gate individual routes by action
 *                       (e.g. only 'admins.create' can reach /admins/create)
 *
 * The two work together: RoleMiddleware is the outer ring, applied once
 * per group; PermissionMiddleware is the inner ring, applied per route.
 */
class RoleMiddleware
{
    /**
     * Enforce role membership before the request reaches any route logic.
     *
     * Steps:
     *  1. Redirect to login when no authenticated admin exists.
     *  2. Convert the raw role strings passed via the middleware alias
     *     into AdminRole enum cases (fails fast on invalid role strings).
     *  3. Delegate to Admin::hasRole() which compares $admin->role->value
     *     against the allowed set — no DB query, no cache read.
     *  4. Abort 403 when the role does not match.
     *
     * @param  string  ...$roles  Allowed role values, e.g. 'super_admin', 'sub_admin'
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $admin = $request->user('admin');

        if (! $admin) {
            return redirect()->route('admin.login');
        }

        // Convert raw strings to enum cases.
        // AdminRole::from() throws ValueError on an unrecognised string,
        // surfacing misconfigured middleware aliases at development time
        // rather than silently granting or denying access.
        $allowed = array_map(
            fn (string $r) => AdminRole::from($r),
            $roles
        );

        if (! $admin->hasRole(...$allowed)) {
            abort(403, 'You do not have the required role to access this area.');
        }

        return $next($request);
    }
}