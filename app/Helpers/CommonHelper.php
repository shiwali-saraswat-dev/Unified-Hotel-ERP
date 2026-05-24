<?php

namespace App\Helpers;

use App\Enums\ActiveStatus;
use App\Enums\AdminRole;
use App\Enums\RoomStatus;

class CommonHelper
{
    // ─── Pagination ───────────────────────────────────────────────────────────

    /**
     * Allowed pagination limits shown in the "per page" dropdown.
     * The FIRST value is the application-wide default — used by getPaginationLimit().
     * To change the default site-wide, change only this array's first element.
     */
    private const LIMIT_OPTIONS = [3, 10, 20, 30, 50, 70, 100];

    /**
     * Returns the validated pagination limit for the current request.
     * Falls back to the first value in LIMIT_OPTIONS when the requested
     * limit is absent or not in the allowed set.
     *
     * Usage in any controller:
     *   $limit = CommonHelper::getPaginationLimit($request);
     *   Model::paginate($limit);
     */
    public static function getPaginationLimit(?\Illuminate\Http\Request $request = null): int
    {
        $requested = (int) ($request?->query('limit') ?? 0);

        return in_array($requested, self::LIMIT_OPTIONS, true)
            ? $requested
            : self::LIMIT_OPTIONS[0];
    }

    /**
     * Returns limit options as [value => label] for select dropdowns.
     * Driven by the same LIMIT_OPTIONS array — no duplication.
     */
    public static function getLimitOption(): array
    {
        return array_combine(
            array_map('strval', self::LIMIT_OPTIONS),
            array_map('strval', self::LIMIT_OPTIONS),
        );
    }

    // Role options (source of truth = AdminRole enum)
    public static function getAdminRoleOption(): array
    {
        return AdminRole::assignableOptions();
    }

    // Status options (source of truth = ActiveStatus enum)
    public static function getStatusOption(): array
    {
        return ActiveStatus::options();
    }

    // Room status options (source of truth = RoomStatus enum)
    public static function getRoomStatusOption(): array
    {
        return RoomStatus::options();
    }
}