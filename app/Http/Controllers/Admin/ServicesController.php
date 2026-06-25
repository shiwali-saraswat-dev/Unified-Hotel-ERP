<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller; // Importing BaseController

use App\Enums\ActiveStatus;
use App\Helpers\CommonHelper;
use App\Http\Requests\Admin\ServiceRequest;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ServicesController
 *
 * Manages hotel services.
 *
 * Permission namespace: 'services.*'
 *
 * ── Access matrix (mirrors AdminPermissions + routes/admin.php) ──────
 *
 * index          → services.view    (super_admin, sub_admin, staff)
 * create / store → services.create  (super_admin, sub_admin)
 * edit / update  → services.edit    (super_admin, sub_admin)
 * change_status  → services.edit    (super_admin, sub_admin)
 * destroy        → services.delete  (super_admin, sub_admin)
 * restore        → services.delete  (super_admin, sub_admin)
 * force_delete   → services.delete + isSuperAdmin() (super_admin only)
 *
 * staff holds services.view only — they can list services but cannot
 * create, edit, change status, delete, restore, or force-delete.
 *
 * The route file (routes/admin.php) enforces the same matrix at the
 * middleware level. The authorizeAction() calls inside each method are
 * a second, defence-in-depth check that catches direct controller
 * invocations that bypass the middleware stack.
 *
 * All AJAX endpoints return a consistent JSON envelope via the base
 * Controller's jsonSuccess() / jsonError() helpers:
 *   { "success": bool, "message": string, ...extra }
 */
class ServicesController extends Controller
{
    /**
     * Display a paginated listing of services.
     *
     * Visibility by role:
     *   - super_admin → all records including soft-deleted (withTrashed).
     *   - sub_admin   → non-deleted records only.
     *   - staff       → non-deleted records only (services.view, no mutations).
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
        $this->authorizeAction('services.view');

        $admin = auth('admin')->user();

        // super_admin and sub_admin see trashed records (both have services.delete)
        // staff sees non-deleted records only
        $query = $admin->can('services.delete')
            ? Service::withTrashed()
            : Service::query();

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        $records = $query
            ->sortable('id')
            ->paginate(CommonHelper::getPaginationLimit($request))
            ->withQueryString();

        return view('admin.services.index', [
            'records'        => $records,
            'canEdit'        => $admin->can('services.edit'),
            'canDelete'      => $admin->can('services.delete'),
            'canRestore'     => $admin->can('services.delete'),
            'canForceDelete' => $admin->isSuperAdmin(),
            'canStatus'      => $admin->can('services.edit'),
        ]);
    }
    

    /**
     * Show the form for creating a new service.
     *
     * Passes an unsaved Service instance so the form partial can be
     * shared between create and edit without null-checks.
     *
     * [super_admin, sub_admin]
     *
     * @return \Illuminate\View\View
     */
    public function create(): View
    {
        $this->authorizeAction('services.create');

        $record = new Service();

        return view('admin.services.create', compact('record'));
    }

    /**
     * Validate and persist a new service.
     *
     * [super_admin, sub_admin]
     *
     * @param  \App\Http\Requests\Admin\ServiceRequest  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(ServiceRequest $request): RedirectResponse
    {
        $this->authorizeAction('services.create');

        Service::create($request->validated());

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'Service added successfully.');
    }

    /**
     * Show the form for editing an existing service.
     *
     * Uses withTrashed() so soft-deleted services can still be edited —
     * for example to correct data before restoring them.
     *
     * [super_admin, sub_admin]
     *
     * @param  string  $id
     * @return \Illuminate\View\View
     */
    public function edit(string $id): View
    {
        $this->authorizeAction('services.edit');

        $record = Service::withTrashed()->findOrFail($id);

        return view('admin.services.edit', compact('record'));
    }

    /**
     * Validate and persist changes to an existing service.
     *
     * withTrashed() used on fetch so soft-deleted services can be edited
     * before being restored.
     *
     * [super_admin, sub_admin]
     *
     * @param  \App\Http\Requests\Admin\ServiceRequest  $request
     * @param  string  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(ServiceRequest $request, string $id): RedirectResponse
    {
        $this->authorizeAction('services.edit');

        $service = Service::withTrashed()->findOrFail($id);

        $service->fill($request->validated())->save();

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'Service updated successfully.');
    }

    /**
     * Soft-delete a service (move to trash).
     *
     * [super_admin, sub_admin]
     *
     * @param  string  $id
     * @return \Illuminate\Http\JsonResponse  { success, message }
     */
    public function destroy(string $id): JsonResponse
    {
        $this->authorizeAction('services.delete');

        $record = Service::findOrFail($id);

        return $record->delete()
            ? $this->jsonSuccess('Service moved to trash.')
            : $this->jsonError('Unable to delete this record.');
    }

    /**
     * Restore a soft-deleted service.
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
        $this->authorizeAction('services.delete');

        $record = Service::withTrashed()->findOrFail($id);

        return $record->restore()
            ? $this->jsonSuccess('Service restored.')
            : $this->jsonError('Unable to restore this record.');
    }

    /**
     * Permanently delete a service from the database.
     *
     * Restricted to super_admin by the route (services.delete permission)
     * AND by the explicit isSuperAdmin() check here — two layers because
     * force_delete has no dedicated permission string and piggybacks on
     * services.delete at route level. sub_admin holds services.delete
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
        abort_unless(
            auth('admin')->user()->isSuperAdmin(),
            403,
            'Permanent deletion is restricted to super admin.'
        );

        $record = Service::withTrashed()->findOrFail($id);

        return $record->forceDelete()
            ? $this->jsonSuccess('Record permanently deleted.')
            : $this->jsonError('Unable to permanently delete this record.');
    }

    /**
     * Toggle the active / inactive status of a service.
     *
     * Uses the ActiveStatus enum for comparison — not raw strings — so a
     * DB value casing change cannot silently break the toggle logic.
     *
     * withTrashed() is used on fetch so status can be toggled on soft-deleted
     * records too — an admin may need to deactivate a trashed service before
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
        $this->authorizeAction('services.edit');

        $record = Service::withTrashed()->findOrFail($id);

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