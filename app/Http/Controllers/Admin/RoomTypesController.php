<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller; // Importing BaseController

use App\Enums\ActiveStatus;
use App\Helpers\CommonHelper;
use App\Http\Requests\Admin\RoomTypeRequest;
use App\Models\RoomType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * RoomTypesController
 *
 * Manages hotel room types.
 *
 * Permission namespace: 'room_types.*'
 *
 * ── Access matrix (mirrors AdminPermissions + routes/admin.php) ──────
 *
 * index          → room_types.view    (super_admin, sub_admin, staff)
 * create / store → room_types.create  (super_admin, sub_admin)
 * edit / update  → room_types.edit    (super_admin, sub_admin)
 * change_status  → room_types.edit    (super_admin, sub_admin)
 * destroy        → room_types.delete  (super_admin, sub_admin)
 * restore        → room_types.delete  (super_admin, sub_admin)
 * force_delete   → room_types.delete + isSuperAdmin() (super_admin only)
 *
 * staff holds room_types.view only — they can list room types but cannot
 * create, edit, change status, delete, restore, or force-delete.
 *
 * The route file (routes/admin.php) enforces the same matrix at the
 * middleware level.  The authorizeAction() calls inside each method are
 * a second, defence-in-depth check that catches direct controller
 * invocations that bypass the middleware stack.
 *
 * All AJAX endpoints return a consistent JSON envelope via the base
 * Controller's jsonSuccess() / jsonError() helpers:
 *   { "success": bool, "message": string, ...extra }
 */
class RoomTypesController extends Controller
{
    /**
     * Display a paginated listing of room types.
     *
     * Visibility by role:
     *   - super_admin → all records including soft-deleted (withTrashed).
     *   - sub_admin   → non-deleted records only.
     *   - staff       → non-deleted records only (room_types.view, no mutations).
     *
     * Filtering:
     *   - ?search= filters by name (case-insensitive LIKE).
     *
     * Pagination:
     *   - ?limit= validated and defaulted by CommonHelper::getPaginationLimit().
     *   - withQueryString() preserves ?search and ?limit across page links.
     *
     * Permission flags passed to view:
     *   Resolved once per request — not per row in Blade.
     *   Blade uses these booleans to gate every action icon and the
     *   status-toggle script block, keeping the view logic-free.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request): View
    {
        $this->authorizeAction('room_types.view');

        $admin = auth('admin')->user();

        // super_admin and sub_admin see trashed records (both have room_types.delete)
        // staff sees non-deleted records only
        $query = $admin->can('room_types.delete')
            ? RoomType::withTrashed()
            : RoomType::query();

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        $records = $query
            ->sortable('id')
            ->paginate(CommonHelper::getPaginationLimit($request))
            ->withQueryString();

        return view('admin.room_types.index', [
            'records'        => $records,
            // room_types.edit   → super_admin, sub_admin  (staff = false)
            'canEdit'        => $admin->can('room_types.edit'),
            // room_types.delete → super_admin, sub_admin  (staff = false)
            'canDelete'      => $admin->can('room_types.delete'),
            'canRestore'     => $admin->can('room_types.delete'),
            // force_delete piggybacks room_types.delete at route level
            // but is further restricted to super_admin only in forceDelete()
            'canForceDelete' => $admin->isSuperAdmin(),
            // status toggle requires room_types.edit — staff cannot toggle
            'canStatus'      => $admin->can('room_types.edit'),
        ]);
    }

    /**
     * Show the form for creating a new room type.
     *
     * Passes an unsaved RoomType instance so the form partial can be
     * shared between create and edit without null-checks.
     *
     * [super_admin, sub_admin]
     *
     * @return \Illuminate\View\View
     */
    public function create(): View
    {
        $this->authorizeAction('room_types.create');

        $record = new RoomType();

        return view('admin.room_types.create', compact('record'));
    }

    /**
     * Validate and persist a new room type.
     *
     * Validation handled by RoomTypeRequest — field rules live there.
     * Uses Eloquent mass-assignment via fill() + validated() so adding
     * new fillable fields requires no controller change.
     *
     * [super_admin, sub_admin]
     *
     * @param  \App\Http\Requests\Admin\RoomTypeRequest  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(RoomTypeRequest $request): RedirectResponse
    {
        $this->authorizeAction('room_types.create');

        RoomType::create($request->validated());

        return redirect()
            ->route('admin.room_types.index')
            ->with('success', 'Room type added successfully.');
    }

    /**
     * Show the form for editing an existing room type.
     *
     * Uses withTrashed() so soft-deleted room types can still be edited —
     * for example to correct data before restoring them.
     *
     * [super_admin, sub_admin]
     *
     * @param  string  $id
     * @return \Illuminate\View\View
     */
    public function edit(string $id): View
    {
        $this->authorizeAction('room_types.edit');

        $record = RoomType::withTrashed()->findOrFail($id);

        return view('admin.room_types.edit', compact('record'));
    }

    /**
     * Validate and persist changes to an existing room type.
     *
     * Uses fill() + save() on the fetched model so Eloquent dirty-checking
     * fires correctly and only changed columns are written to the DB.
     *
     * withTrashed() used on fetch so soft-deleted room types can be edited
     * before being restored.
     *
     * [super_admin, sub_admin]
     *
     * @param  \App\Http\Requests\Admin\RoomTypeRequest  $request
     * @param  string  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(RoomTypeRequest $request, string $id): RedirectResponse
    {
        $this->authorizeAction('room_types.edit');

        $roomType = RoomType::withTrashed()->findOrFail($id);

        $roomType->fill($request->validated())->save();

        return redirect()
            ->route('admin.room_types.index')
            ->with('success', 'Room type updated successfully.');
    }

    /**
     * Soft-delete a room type (move to trash).
     *
     * Record remains in the DB with deleted_at set and can be recovered
     * via restore().  Returns JSON consumed by the front-end AJAX handler.
     *
     * [super_admin, sub_admin]
     *
     * @param  string  $id
     * @return \Illuminate\Http\JsonResponse  { success, message }
     */
    public function destroy(string $id): JsonResponse
    {
        $this->authorizeAction('room_types.delete');

        $record = RoomType::findOrFail($id);

        return $record->delete()
            ? $this->jsonSuccess('Room type moved to trash.')
            : $this->jsonError('Unable to delete this record.');
    }

    /**
     * Restore a soft-deleted room type.
     *
     * withTrashed() is required — without it Eloquent's global soft-delete
     * scope excludes trashed records and findOrFail() returns a 404.
     *
     * [super_admin, sub_admin]
     *
     * @param  string  $id
     * @return \Illuminate\Http\JsonResponse  { success, message }
     */
    public function restore(string $id): JsonResponse
    {
        $this->authorizeAction('room_types.delete');

        $record = RoomType::withTrashed()->findOrFail($id);

        return $record->restore()
            ? $this->jsonSuccess('Room type restored.')
            : $this->jsonError('Unable to restore this record.');
    }

    /**
     * Permanently delete a room type from the database.
     *
     * Restricted to super_admin by the route (room_types.delete permission)
     * AND by the explicit isSuperAdmin() check here — two layers because
     * force_delete has no dedicated permission string and piggybacks on
     * room_types.delete at route level.  sub_admin holds room_types.delete
     * for soft-delete and restore but must never reach forceDelete().
     *
     * This action is irreversible.
     *
     * [super_admin only]
     *
     * @param  string  $id
     * @return \Illuminate\Http\JsonResponse  { success, message }
     */
    public function forceDelete(string $id): JsonResponse
    {
        // Extra hard-gate: force_delete is super_admin only, always.
        // sub_admin holds room_types.delete for soft-delete/restore; this
        // check ensures forceDelete() never becomes accessible to them even
        // if the route middleware is ever loosened.
        abort_unless(
            auth('admin')->user()->isSuperAdmin(),
            403,
            'Permanent deletion is restricted to super admin.'
        );

        $record = RoomType::withTrashed()->findOrFail($id);

        return $record->forceDelete()
            ? $this->jsonSuccess('Record permanently deleted.')
            : $this->jsonError('Unable to permanently delete this record.');
    }

    /**
     * Toggle the active / inactive status of a room type.
     *
     * Uses the ActiveStatus enum for comparison — not raw strings — so a
     * DB value casing change cannot silently break the toggle logic.
     *
     * withTrashed() is used on fetch so status can be toggled on soft-deleted
     * records too — an admin may need to deactivate a trashed room type before
     * permanently deleting it, or reactivate it before restoring.
     *
     * Returns the new status value AND badge class in the JSON payload so the
     * front-end can update both the badge text and CSS class without a page
     * reload or its own hardcoded status→class map.
     *
     * Response shape:
     *   {
     *     "success":        true,
     *     "message":        "Status changed to <strong>Inactive</strong>",
     *     "new_status":     "Inactive",        ← enum value string for badge text
     *     "new_badge_class":"danger"           ← from color(), used as badge-gradient-{class}
     *   }
     *
     * [super_admin, sub_admin]
     *
     * @param  string  $id
     * @return \Illuminate\Http\JsonResponse  { success, message, new_status, new_badge_class }
     */
    public function changeStatus(string $id): JsonResponse
    {
        $this->authorizeAction('room_types.edit');

        $record = RoomType::withTrashed()->findOrFail($id);

        $record->status = $record->status === ActiveStatus::Active
            ? ActiveStatus::Inactive
            : ActiveStatus::Active;

        if (! $record->save()) {
            return $this->jsonError('Unable to change status.');
        }

        return $this->jsonSuccess(
            'Status changed to <strong>' . $record->status->label() . '</strong>',
            [
                'new_status'      => $record->status->value, // 'Active' or 'Inactive'
                'new_badge_class' => $record->status->badgeGradientClass(), // 'success' or 'danger'
            ]
        );
    }
}