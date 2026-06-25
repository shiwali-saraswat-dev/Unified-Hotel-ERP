<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller; // Importing BaseController

use App\Helpers\CommonHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\Contact;

/**
 * ContactsController
 *
 * Manages contact enquiries. Read-only for all roles.
 *
 * Permission namespace: 'contacts.*'
 *
 * ── Access matrix ────────────────────────────────────────────────────
 *
 * index → contacts.view (super_admin, sub_admin, staff)
 *
 * No create, edit, delete, or status toggle — contacts are submitted
 * by frontend users and are read-only in the admin panel.
 */
class ContactsController extends Controller
{
    /**
     * Display a paginated listing of contact enquiries.
     *
     * All authenticated roles can view contacts (contacts.view).
     * No mutations available — view only.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request): View
    {
        $this->authorizeAction('contacts.view');

        $query = Contact::query();

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                // FIX: was using where() + where() (AND) — should be orWhere() (OR)
                // so searching "john" matches either name OR email
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $records = $query
            ->sortable('id')
            ->paginate(CommonHelper::getPaginationLimit($request))
            ->withQueryString();

        return view('admin.contacts.index', compact('records'));
    }
}