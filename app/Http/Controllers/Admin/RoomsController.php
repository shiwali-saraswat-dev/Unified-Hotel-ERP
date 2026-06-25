<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller; // Importing BaseController

use App\Enums\RoomStatus;
use App\Helpers\CommonHelper;
use App\Http\Requests\Admin\RoomRequest;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

/**
 * RoomsController
 *
 * Manages hotel rooms, their features, images, and associated services.
 *
 * Permission namespace: 'rooms.*'
 *
 * ── Access matrix (mirrors AdminPermissions + routes/admin.php) ──────
 *
 * index          → rooms.view    (super_admin, sub_admin, staff)
 * create / store → rooms.create  (super_admin, sub_admin)
 * edit / update  → rooms.edit    (super_admin, sub_admin)
 * change_status  → rooms.edit    (super_admin, sub_admin)
 * destroy        → rooms.delete  (super_admin, sub_admin)
 * restore        → rooms.delete  (super_admin, sub_admin)
 * force_delete   → rooms.delete + isSuperAdmin() (super_admin only)
 *
 * staff holds rooms.view only — they can list rooms but cannot create,
 * edit, change status, delete, restore, or force-delete.
 * All action buttons in the index view are permission-gated via boolean
 * flags resolved once in index() and passed to Blade.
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
class RoomsController extends Controller
{
    /**
     * Display a paginated listing of rooms.
     *
     * Visibility by role:
     *   - super_admin → all records including soft-deleted (withTrashed).
     *   - sub_admin   → non-deleted records only.
     *   - staff       → non-deleted records only (rooms.view, no mutations).
     *
     * Filtering:
     *   - ?search= filters by room_number (case-insensitive LIKE).
     *
     * Pagination:
     *   - ?limit= validated and defaulted by CommonHelper::getPaginationLimit().
     *   - withQueryString() preserves ?search and ?limit across page links.
     *
     * Permission flags passed to view:
     *   Resolved once per request here — not per row in Blade.
     *   Blade uses these booleans to gate every action icon and the
     *   status-toggle script block, keeping the view logic-free.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request): View
    {
        $this->authorizeAction('rooms.view');

        $admin = auth('admin')->user();

        // super_admin sees trashed records; sub_admin and staff do not.
        // $query = $admin->isSuperAdmin()

        // super_admin and sub_admin see trashed records (both have room.delete)
        // staff sees non-deleted records only
        $query = $admin->can('rooms.delete')
            ? Room::withTrashed()
            : Room::query();

        $query->with(['room_type', 'room_feature', 'services', 'room_images', 'first_image']);

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('room_number', 'like', "%{$search}%");
            });
        }

        $records = $query
            ->sortable('id')
            ->paginate(CommonHelper::getPaginationLimit($request))
            ->withQueryString();

        return view('admin.rooms.index', [
            'records'        => $records,
            // rooms.edit  → super_admin, sub_admin  (staff = false)
            'canEdit'        => $admin->can('rooms.edit'),
            // rooms.delete → super_admin, sub_admin  (staff = false)
            'canDelete'      => $admin->can('rooms.delete'),
            'canRestore'     => $admin->can('rooms.delete'),
            // force_delete piggybacks rooms.delete at route level
            // but is further restricted to super_admin only in forceDelete()
            'canForceDelete' => $admin->isSuperAdmin(),
            // status toggle requires rooms.edit — staff cannot toggle
            'canStatus'      => $admin->can('rooms.edit'),
        ]);
    }

    /**
     * Show the form for creating a new room.
     *
     * All option arrays resolved here and passed to the view so Blade
     * contains no inline @php model calls — mirrors AdminsController::create().
     *
     * [super_admin, sub_admin]
     *
     * @return \Illuminate\View\View
     */
    public function create(): View
    {
        $this->authorizeAction('rooms.create');

        return view('admin.rooms.create', [
            'record'          => new Room(),
            'roomTypeOptions' => RoomType::getRoomTypesListing(),
            'statusOptions'   => RoomStatus::options(),
            'serviceOptions'  => Service::getServicesListing(),
        ]);
    }

    /**
     * Validate and persist a new room with its feature, images, and services.
     *
     * Wrapped in a DB transaction so a failure in any related table
     * (room_features, room_images, room_services pivot) rolls back the
     * parent room row and leaves the database consistent.
     *
     * Default status falls back to RoomStatus::Available->value when the
     * field is absent — uses the enum, not a raw string constant.
     *
     * [super_admin, sub_admin]
     *
     * @param  \App\Http\Requests\Admin\RoomRequest  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(RoomRequest $request): RedirectResponse
    {
        $this->authorizeAction('rooms.create');

        DB::beginTransaction();
        try {
            $validated = $request->validated();

            $room = Room::create([
                'room_type_id' => $validated['room_type_id'],
                'room_number'  => $validated['room_number'],
                'price'        => $validated['price'],
                'status'       => $validated['status'] ?? RoomStatus::Available->value,
            ]);

            // One-to-one: room features
            $room->room_feature()->create([
                'size'        => $validated['size']        ?? null,
                'capacity'    => $validated['capacity']    ?? null,
                'bed'         => $validated['bed']         ?? null,
                'description' => $validated['description'] ?? null,
            ]);

            // Many-to-many: services pivot
            if (!empty($validated['services'])) {
                $room->services()->sync($validated['services']);
            }

            // One-to-many: room images
            if ($request->hasFile('images')) {
                $room->room_images()->createMany(
                    $this->uploadRoomImages($request)
                );
            }

            DB::commit();

            return redirect()
                ->route('admin.rooms.index')
                ->with('success', 'Room created successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Show the form for editing an existing room.
     *
     * Uses withTrashed() so soft-deleted rooms can still be edited —
     * for example to correct data before restoring them.
     * Eager-loads all related data needed by the form to prevent
     * lazy-load queries inside the view.
     *
     * Option arrays resolved here — no @php model calls in Blade.
     *
     * [super_admin, sub_admin]
     *
     * @param  string  $id
     * @return \Illuminate\View\View
     */
    public function edit(string $id): View
    {
        $this->authorizeAction('rooms.edit');

        $record = Room::with(['room_type', 'room_feature', 'services', 'room_images'])
            ->withTrashed()
            ->findOrFail($id);

        return view('admin.rooms.edit', [
            'record'          => $record,
            'roomTypeOptions' => RoomType::getRoomTypesListing(),
            'statusOptions'   => RoomStatus::options(),
            'serviceOptions'  => Service::getServicesListing(),
        ]);
    }

    /**
     * Validate and persist changes to an existing room.
     *
     * Room feature is updated via updateOrCreate() so the method works
     * correctly even when a feature row was never inserted (defensive).
     *
     * Images: new uploads replace existing ones entirely.
     * Old files are deleted from disk before new ones are stored to
     * prevent orphaned files accumulating in storage.
     *
     * Services: synced (detach removed, attach added) on every update.
     *
     * Wrapped in a DB transaction — same reasoning as store().
     *
     * [super_admin, sub_admin]
     *
     * @param  \App\Http\Requests\Admin\RoomRequest  $request
     * @param  string  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(RoomRequest $request, string $id): RedirectResponse
    {
        $this->authorizeAction('rooms.edit');

        DB::beginTransaction();
        try {
            $validated = $request->validated();

            $room = Room::with(['room_images', 'room_feature'])
                ->withTrashed()
                ->findOrFail($id);

            $room->update([
                'room_type_id' => $validated['room_type_id'],
                'room_number'  => $validated['room_number'],
                'price'        => $validated['price'],
                'status'       => $validated['status'] ?? $room->status,
            ]);

            $room->room_feature()->updateOrCreate(
                ['room_id' => $room->id],
                [
                    'size'        => $validated['size']        ?? null,
                    'capacity'    => $validated['capacity']    ?? null,
                    'bed'         => $validated['bed']         ?? null,
                    'description' => $validated['description'] ?? null,
                ]
            );

            $room->services()->sync($validated['services'] ?? []);

            if ($request->hasFile('images')) {
                $this->deleteRoomImages($room);
                $room->room_images()->createMany(
                    $this->uploadRoomImages($request)
                );
            }

            DB::commit();

            return redirect()
                ->route('admin.rooms.index')
                ->with('success', 'Room updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Soft-delete a room (move to trash).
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
        $this->authorizeAction('rooms.delete');

        $record = Room::findOrFail($id);

        return $record->delete()
            ? $this->jsonSuccess('Room moved to trash.')
            : $this->jsonError('Unable to delete this record.');
    }

    /**
     * Restore a soft-deleted room.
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
        $this->authorizeAction('rooms.delete');

        $record = Room::withTrashed()->findOrFail($id);

        return $record->restore()
            ? $this->jsonSuccess('Room restored.')
            : $this->jsonError('Unable to restore this record.');
    }

    /**
     * Permanently delete a room from the database.
     *
     * Restricted to super_admin by the route (rooms.delete permission)
     * AND by the explicit isSuperAdmin() check here — two layers because
     * force_delete has no dedicated permission string and piggybacks on
     * rooms.delete at route level.  sub_admin holds rooms.delete for
     * soft-delete and restore but must never reach forceDelete().
     *
     * All associated image files are deleted from disk before the row is
     * wiped to prevent orphaned files accumulating in storage.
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
        // sub_admin holds rooms.delete for soft-delete/restore; this check
        // ensures forceDelete() never becomes accessible to them even if
        // the route middleware is ever loosened.
        abort_unless(
            auth('admin')->user()->isSuperAdmin(),
            403,
            'Permanent deletion is restricted to super admin.'
        );

        $record = Room::with('room_images')->withTrashed()->findOrFail($id);

        // Delete all image files from disk before wiping the DB row
        // so files cannot linger after the record is gone.
        $this->deleteRoomImages($record);

        return $record->forceDelete()
            ? $this->jsonSuccess('Record permanently deleted.')
            : $this->jsonError('Unable to permanently delete this record.');
    }

    /**
     * Cycle room status: Available → Booked → Maintenance → Available.
     *
     * Uses enum match() — not raw strings — so the cycle is type-safe and
     * fails loudly on an unexpected value rather than silently resetting
     * to a default.
     *
     * withTrashed() is used on fetch so status can be cycled on soft-deleted
     * rooms too — consistent with RoomTypesController::changeStatus().
     *
     * badgeGradientClass() returns the FULL CSS class string rather than
     * just the color suffix, so the front-end JS can call addClass() directly
     * without string concatenation:
     *
     *   RoomStatus::Available   → 'badge-gradient-success'
     *   RoomStatus::Booked      → 'badge-gradient-warning'
     *   RoomStatus::Maintenance → 'badge-gradient-danger'
     *
     * This is intentionally different from ActiveStatus::color() used in
     * ServicesController and RoomTypesController — those return 'success'/'danger'
     * and the JS prefixes 'badge-gradient-'. Both approaches are valid but
     * rooms uses badgeGradientClass() because it has 3 states, not 2,
     * making the full-class approach cleaner and less error-prone.
     *
     * Response shape:
     *   {
     *     "success":         true,
     *     "message":         "Status changed to <strong>Booked</strong>",
     *     "new_status":      "Booked",                  ← enum value for badge text
     *     "new_badge_class": "badge-gradient-warning"   ← full CSS class, add directly
     *   }
     *
     * [super_admin, sub_admin]
     *
     * @param  string  $id
     * @return \Illuminate\Http\JsonResponse  { success, message, new_status, new_badge_class }
     */
    public function changeStatus(string $id): JsonResponse
    {
        $this->authorizeAction('rooms.edit');

        // withTrashed() — status can be cycled on soft-deleted rooms too
        $record = Room::withTrashed()->findOrFail($id);

        // Type-safe cycle via enum match() — unexpected value throws UnhandledMatchError
        // rather than silently resetting, making bugs immediately visible
        $record->status = match($record->status) {
            RoomStatus::Available   => RoomStatus::Booked,
            RoomStatus::Booked      => RoomStatus::Maintenance,
            RoomStatus::Maintenance => RoomStatus::Available,
        };

        if (! $record->save()) {
            return $this->jsonError('Unable to change status.');
        }

        return $this->jsonSuccess(
            'Status changed to <strong>' . $record->status->label() . '</strong>',
            [
                // enum value string — used by JS to update badge text
                'new_status'      => $record->status->value,
                // full CSS class from badgeGradientClass() — used by JS via addClass() directly
                // no 'badge-gradient-' prefix needed on the front-end
                'new_badge_class' => $record->status->badgeGradientClass(),
            ]
        );
    }

    // ─── Private helpers ──────────────────────────────────────────────────────

    /**
     * Upload room images and return an array ready for createMany().
     *
     * Called from both store() and update() to eliminate duplicated upload
     * logic.  Creates the destination directory when absent.
     *
     * Filename format: room_{time}_{uniqid}.{ext}
     * time() + uniqid() together make collisions practically impossible
     * even under concurrent uploads within the same second.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<int, array{image: string}>
     */
    private function uploadRoomImages(Request $request): array
    {
        $destinationPath = public_path('admin/images/rooms');

        if (!File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0755, true);
        }

        $imagesData = [];

        foreach ($request->file('images') as $file) {
            $fileName     = 'room_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($destinationPath, $fileName);
            $imagesData[] = ['image' => $fileName];
        }

        return $imagesData;
    }

    /**
     * Delete all image files for a room from disk and remove their DB records.
     *
     * Called from update() before replacing images, and from forceDelete()
     * before wiping the room row, to prevent orphaned files.
     *
     * Safe to call when room_images is empty — the foreach no-ops silently.
     *
     * @param  \App\Models\Room  $room
     */
    private function deleteRoomImages(Room $room): void
    {
        $destinationPath = public_path('admin/images/rooms');

        foreach ($room->room_images ?? [] as $img) {
            $path = $destinationPath . '/' . $img->image;
            if (File::exists($path)) {
                File::delete($path);
            }
        }

        $room->room_images()->delete();
    }
}