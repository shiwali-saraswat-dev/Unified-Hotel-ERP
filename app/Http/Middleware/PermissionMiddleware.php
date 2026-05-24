<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * PermissionMiddleware
 *
 * Route-level gate that restricts individual routes to admins who hold
 * a specific permission.  Applied inside the auth:admin group, after
 * RoleMiddleware where a role group is in play.
 *
 * Registration (bootstrap/app.php):
 *   $middleware->alias(['permission' => PermissionMiddleware::class]);
 *
 * Usage in routes (single permission):
 *   Route::middleware('permission:admins.create')->group(fn () => ...);
 *
 * Usage in routes (multiple — ALL must be held):
 *   Route::middleware('permission:admins.view,admins.edit')->group(fn () => ...);
 *
 * Flow:
 *   1. Redirect to login when no authenticated admin exists.
 *   2. Iterate over every required permission and call Admin::can().
 *      Admin::can() reads from the cached permission list resolved by
 *      HasPermissions::getPermissions() → AdminPermissions::for($role).
 *   3. Abort 403 on the first missing permission.
 *      This short-circuits; remaining permissions are not checked once
 *      one fails — consistent with the principle of least privilege.
 *
 * Note on super_admin:
 *   Admin::can() returns true for any permission when the admin holds
 *   the '*' wildcard (super_admin), so super_admin is never blocked
 *   here regardless of what permission is specified.
 */
class PermissionMiddleware
{
    /**
     * Enforce permission membership before the request reaches route logic.
     *
     * @param  string  ...$permissions  Required permission strings, e.g. 'admins.view'
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $admin = $request->user('admin');

        if (! $admin) {
            return redirect()->route('admin.login');
        }

        foreach ($permissions as $permission) {
            if (! $admin->can($permission)) {
                abort(403, "You do not have the required permission: {$permission}");
            }
        }

        return $next($request);
    }
}