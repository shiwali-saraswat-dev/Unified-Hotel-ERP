<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller; // Importing BaseController

use App\Authorization\AdminPermissions;
use App\Enums\AdminRole;
use App\Enums\ActiveStatus;
use App\Helpers\CommonHelper;
use App\Http\Requests\Admin\AdminRequest;
use App\Models\Admin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

/**
 * AdminsController
 *
 * Manages admin-panel users (super_admin, sub_admin, staff).
 * NOT for frontend customers — that is a separate controller.
 *
 * Permission namespace: 'admins.*'
 *
 * ── Access matrix (mirrors AdminPermissions + routes/admin.php) ──────
 *
 * index          → admins.view    (super_admin, sub_admin)
 * create / store → admins.create  (super_admin only)
 * edit / update  → admins.edit    (super_admin, sub_admin + rank check)
 * change_status  → admins.edit    (super_admin, sub_admin)
 * destroy        → admins.delete  (super_admin only, no self-delete)
 * restore        → admins.delete  (super_admin only)
 * force_delete   → admins.delete + isSuperAdmin() (super_admin only)
 *
 * The route file (routes/admin.php) enforces the same matrix at the
 * middleware level.  The authorizeAction() calls inside each method are
 * a second, defence-in-depth check that catches direct controller
 * invocations that bypass the middleware stack (e.g. during testing or
 * when routes are restructured).
 *
 * All AJAX endpoints return a consistent JSON envelope via the base
 * Controller's jsonSuccess() / jsonError() helpers:
 *   { "success": bool, "message": string, ...extra }
 */
class AdminsController extends Controller
{
    /**
     * Display a paginated listing of admin-panel users.
     *
     * Visibility:
     *   - super_admin sees all records including soft-deleted ones.
     *   - sub_admin sees only non-deleted records.
     *
     * Filtering:
     *   - ?search= filters by name OR email (case-insensitive LIKE).
     *
     * Pagination:
     *   - ?limit= is validated and defaulted by CommonHelper::getPaginationLimit().
     *     Arbitrary values (e.g. ?limit=99999) are silently clamped to the
     *     nearest allowed option, so no extra validation is needed here.
     *   - withQueryString() preserves ?search and ?limit across page links.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request): View
    {
        $this->authorizeAction('admins.view');

        $query = auth('admin')->user()->isSuperAdmin()
            ? Admin::withTrashed()
            : Admin::query();

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $records = $query->sortable('id')
                         ->paginate(CommonHelper::getPaginationLimit($request))
                         ->withQueryString();

        return view('admin.admins.index', compact('records'));
    }

    /**
     * Show the form for creating a new admin-panel user.
     *
     * Restricted to admins.create (super_admin only per the permission matrix).
     * Passes an unsaved Admin instance so the form partial is shared between
     * create and edit without null-checks.
     *
     * @return \Illuminate\View\View
     */
    public function create(): View
    {
        $this->authorizeAction('admins.create');

        $record = new Admin();

        return view('admin.admins.create', compact('record'));
    }

    /**
     * Validate and persist a new admin-panel user.
     *
     * Validation:
     *   Handled by AdminRequest.  Field rules live there, not here.
     *
     * Privilege escalation guard:
     *   Even with admins.create, a sub_admin (if ever granted it) cannot
     *   create a super_admin account.  canAssignRole() uses the numeric
     *   rank hierarchy in AdminRole::isAtLeast().
     *
     * File upload:
     *   Delegated to uploadProfilePic() to avoid duplicating the logic
     *   that also lives in update().
     *
     * Password:
     *   The 'hashed' cast on Admin handles hashing on assignment.
     *   No Hash::make() call is needed here.
     *
     * @param  \App\Http\Requests\Admin\AdminRequest  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(AdminRequest $request): RedirectResponse
    {
        $this->authorizeAction('admins.create');

        $validated = $request->validated();

        // Privilege escalation guard — cannot promote beyond own rank
        $targetRole = AdminRole::from($validated['role']);
        abort_unless(
            auth('admin')->user()->canAssignRole($targetRole),
            403,
            'You cannot assign a role higher than your own.'
        );

        if ($request->hasFile('profile_pic')) {
            $validated['profile_pic'] = $this->uploadProfilePic($request);
        }

        Admin::create($validated);

        return redirect()
            ->route('admin.admins.index')
            ->with('success', 'Admin added successfully.');
    }

    /**
     * Show the form for editing an existing admin-panel user.
     *
     * Uses withTrashed() so soft-deleted admins can still be edited —
     * for example to correct data before restoring them.
     *
     * @param  int  $id
     * @return \Illuminate\View\View
     */
    public function edit(int $id): View
    {
        $this->authorizeAction('admins.edit');

        $record = Admin::withTrashed()->findOrFail($id);

        return view('admin.admins.edit', compact('record'));
    }

    /**
     * Validate and persist changes to an existing admin-panel user.
     *
     * Password handling:
     *   When the password field is blank the key is removed from $validated
     *   so Eloquent's update() leaves the existing hashed value untouched.
     *   When provided, the 'hashed' cast hashes it automatically on write.
     *
     * Profile picture:
     *   When a new file is uploaded, the old file is deleted from disk
     *   before the new one is stored, preventing orphaned files.
     *
     * Privilege escalation:
     *   A sub_admin cannot change anyone's role to super_admin even when
     *   they hold admins.edit.
     *
     * @param  \App\Http\Requests\Admin\AdminRequest  $request
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(AdminRequest $request, int $id): RedirectResponse
    {
        $this->authorizeAction('admins.edit');

        $admin     = Admin::withTrashed()->findOrFail($id);
        $validated = $request->validated();

        // Privilege escalation guard — cannot promote beyond own rank
        $targetRole = AdminRole::from($validated['role']);
        abort_unless(
            auth('admin')->user()->canAssignRole($targetRole),
            403,
            'You cannot assign a role higher than your own.'
        );

        // Drop the password key entirely when left blank — do not overwrite
        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        if ($request->hasFile('profile_pic')) {
            $this->deleteProfilePic($admin->profile_pic);
            $validated['profile_pic'] = $this->uploadProfilePic($request);
        }

        $admin->update($validated);

        return redirect()
            ->route('admin.admins.index')
            ->with('success', 'Admin updated successfully.');
    }

    /**
     * Soft-delete an admin-panel user (move to trash).
     *
     * Self-deletion guard:
     *   An admin cannot delete their own account; doing so would lock them
     *   out of the panel immediately with no way to undo via the UI.
     *
     * The record remains in the DB with deleted_at set and can be recovered
     * via restore().  Returns JSON consumed by the front-end AJAX handler.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse  { success, message }
     */
    public function destroy(int $id): JsonResponse
    {
        $this->authorizeAction('admins.delete');

        $record = Admin::findOrFail($id);

        abort_if(
            $record->id === auth('admin')->id(),
            403,
            'You cannot delete your own account.'
        );

        return $record->delete()
            ? $this->jsonSuccess('Admin moved to trash.')
            : $this->jsonError('Unable to delete this record.');
    }

    /**
     * Restore a soft-deleted admin-panel user.
     *
     * withTrashed() is required — without it Eloquent's global soft-delete
     * scope excludes trashed records and findOrFail() returns a 404.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse  { success, message }
     */
    public function restore(int $id): JsonResponse
    {
        $this->authorizeAction('admins.delete');

        $record = Admin::withTrashed()->findOrFail($id);

        return $record->restore()
            ? $this->jsonSuccess('Admin restored.')
            : $this->jsonError('Unable to restore this record.');
    }

    /**
     * Permanently delete an admin-panel user from the database.
     *
     * Restricted to super_admin by the route (admins.delete permission)
     * AND by the explicit isSuperAdmin() check here — two layers because
     * force_delete has no dedicated permission string and piggybacks on
     * admins.delete at route level.
     *
     * Profile picture is deleted from disk before the row is wiped to
     * prevent orphaned files accumulating in storage.
     *
     * This action is irreversible.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse  { success, message }
     */
    public function forceDelete(int $id): JsonResponse
    {
        // Extra hard-gate: force_delete is super_admin only, always.
        // sub_admin may hold admins.delete in future permission changes;
        // this check ensures forceDelete never becomes accessible to them.
        abort_unless(
            auth('admin')->user()->isSuperAdmin(),
            403,
            'Permanent deletion is restricted to super admin.'
        );

        $record = Admin::withTrashed()->findOrFail($id);

        // Remove the profile picture before wiping the row so the file
        // cannot linger on disk after the DB record is gone.
        $this->deleteProfilePic($record->profile_pic);

        return $record->forceDelete()
            ? $this->jsonSuccess('Record permanently deleted.')
            : $this->jsonError('Unable to permanently delete this record.');
    }

    /**
     * Toggle the active / inactive status of an admin-panel user.
     *
     * Uses the ActiveStatus enum for comparison — not raw strings — so a
     * DB value casing change cannot silently break the toggle logic.
     *
     * Returns the new status value in the JSON payload so the front-end
     * can update the UI badge without a page reload.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse  { success, message, new_status? }
     */
    public function changeStatus(int $id): JsonResponse
    {
        $this->authorizeAction('admins.edit');

        $record = Admin::findOrFail($id);

        $record->status = $record->status === ActiveStatus::Active
            ? ActiveStatus::Inactive
            : ActiveStatus::Active;

        if (! $record->save()) {
            return $this->jsonError('Unable to change status.');
        }

        return $this->jsonSuccess(
            'Status changed to <strong>' . $record->status->label() . '</strong>',
            ['new_status' => $record->status->value]
        );
    }

    // ─── Private helpers ──────────────────────────────────────────────────────

    /**
     * Upload a profile picture to the admin image directory.
     *
     * Called from both store() and update() to eliminate duplicated upload
     * logic.  The destination directory is created when it does not yet exist
     * so no manual setup is required after deployment.
     *
     * Filename format: admin_{time}_{uniqid}.{ext}
     * time() + uniqid() together make collisions practically impossible even
     * under concurrent uploads within the same second.
     *
     * Returns only the filename (not the full path); the model accessor
     * getProfilePicUrlAttribute() builds the public URL on read.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string  e.g. "admin_1714900000_abc123ef.jpg"
     */
    private function uploadProfilePic(Request $request): string
    {
        $file            = $request->file('profile_pic');
        $destinationPath = public_path(Admin::PROFILE_PIC_PATH);

        if (! File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0755, true);
        }

        $fileName = 'admin_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->move($destinationPath, $fileName);

        return $fileName;
    }

    /**
     * Delete a profile picture file from disk.
     *
     * Safe to call unconditionally — no-ops silently when $filename is
     * null / empty, or when the file no longer exists on disk.
     *
     * Called from update() before replacing a picture, and from
     * forceDelete() before wiping the DB row, to prevent orphaned files.
     *
     * @param  string|null  $filename  Stored filename (not a full path).
     */
    private function deleteProfilePic(?string $filename): void
    {
        if (empty($filename)) {
            return;
        }

        $path = public_path(Admin::PROFILE_PIC_PATH . '/' . $filename);

        if (File::exists($path)) {
            File::delete($path);
        }
    }

}