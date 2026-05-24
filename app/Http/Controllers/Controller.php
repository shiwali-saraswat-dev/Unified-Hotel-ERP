<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

abstract class Controller
{
    // ─── Permission helper ────────────────────────────────────────────────────

    /**
     * Abort with 403 when the authenticated admin lacks the given permission.
     *
     * Centralises the permission check so all child controllers call a single
     * line rather than repeating abort_unless(...can(...)) everywhere.
     * Delegates to Admin::can() which reads the AdminPermissions MAP.
     * super_admin bypasses all checks transparently via the wildcard '*'
     * permission — no special-casing needed in controllers.
     *
     * Usage:
     *   $this->authorizeAction('rooms.create');
     *   $this->authorizeAction('admins.delete');
     *
     * @param  string  $permission  Dot-notation permission string e.g. 'rooms.create'
     * @return void
     */
    protected function authorizeAction(string $permission): void
    {
        abort_unless(
            auth('admin')->user()->can($permission),
            403,
            "Missing permission: {$permission}"
        );
    }

    // ─── JSON response helpers ────────────────────────────────────────────────

    /**
     * Build a standard JSON success response.
     *
     * @param  string               $message
     * @param  array<string,mixed>  $extra
     * @param  int                  $status
     * @return \Illuminate\Http\JsonResponse
     */
    protected function jsonSuccess(
        string $message,
        array  $extra  = [],
        int    $status = 200
    ): JsonResponse {
        return response()->json(
            array_merge(['success' => true, 'message' => $message], $extra),
            $status
        );
    }

    /**
     * Build a standard JSON error response.
     *
     * @param  string               $message
     * @param  array<string,mixed>  $extra
     * @param  int                  $status
     * @return \Illuminate\Http\JsonResponse
     */
    protected function jsonError(
        string $message,
        array  $extra  = [],
        int    $status = 422
    ): JsonResponse {
        return response()->json(
            array_merge(['success' => false, 'message' => $message], $extra),
            $status
        );
    }
}