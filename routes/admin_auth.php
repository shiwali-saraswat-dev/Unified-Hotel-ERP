<?php
use Illuminate\Support\Facades\Route;

use App\Http\Middleware\PermissionMiddleware;
use App\Http\Middleware\RoleMiddleware;

use App\Http\Controllers\Admin\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Admin\Auth\PasswordController;

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\AdminsController;
use App\Http\Controllers\Admin\RoomTypesController;
use App\Http\Controllers\Admin\RoomsController;
use App\Http\Controllers\Admin\ServicesController;
use App\Http\Controllers\Admin\ContactsController;

// Admin Default Route
Route::get('/admin', [AuthenticatedSessionController::class, 'create']);

Route::prefix('admin')->name('admin.')->group(function () {

    // Guest Routes ─ [Unauthenticated only — redirects to dashboard if already logged in]
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    });

    // Authenticated Routes ─ [All routes below require a valid admin session]
    Route::middleware('auth:admin')->group(function () {

        // Dashboard ─ [super_admin, sub_admin, staff — all roles]
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Logout ─ [super_admin, sub_admin, staff — all roles]
        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

        // Profile ─ [super_admin, sub_admin, staff — own account only, enforced in controller]
        Route::prefix('profile')->name('profile.')->group(function () {
            Route::get('/', [ProfileController::class, 'edit'])->name('edit');
            Route::patch('/', [ProfileController::class, 'update'])->name('update');
            Route::delete('/', [ProfileController::class, 'destroy'])->name('destroy');
        });

        // Change Password ─ [super_admin, sub_admin, staff — own account only]
        Route::prefix('change-password')->name('password.')->group(function () {
            Route::get('/', [PasswordController::class, 'edit'])->name('edit');
            Route::put('/', [PasswordController::class, 'update'])->name('update');
        });

        // Admin Routes
        // [super_admin + sub_admin only at route level via RoleMiddleware]
        // [Further action-level restrictions enforced via PermissionMiddleware
        //  and controller authorizeAction() checks]
        //
        // Permission namespace: 'admins.*'  (NOT 'users.*' — that is reserved for frontend customers)
        //
        // index          → super_admin, sub_admin  (admins.view)
        // create / store → super_admin only        (admins.create)
        // edit / update  → super_admin, sub_admin  (admins.edit + rank check)
        // change_status  → super_admin, sub_admin  (admins.edit)
        // destroy        → super_admin only        (admins.delete, no self-delete)
        // restore        → super_admin only        (admins.delete)
        // force_delete   → super_admin only        (admins.delete, isSuperAdmin() in controller)

        Route::middleware(RoleMiddleware::class . ':super_admin,sub_admin')
            ->prefix('admins')
            ->name('admins.')
            ->group(function () {
                // View — [super_admin, sub_admin]
                Route::middleware(PermissionMiddleware::class . ':admins.view')
                    ->group(function () {
                        Route::get('/', [AdminsController::class, 'index'])->name('index');
                    });

                // Create — [super_admin only]
                Route::middleware(PermissionMiddleware::class . ':admins.create')
                    ->group(function () {
                        Route::get('/create', [AdminsController::class, 'create'])->name('create');
                        Route::post('/store',  [AdminsController::class, 'store'])->name('store');
                    });

                // Edit — [super_admin, sub_admin — rank check in controller]
                Route::middleware(PermissionMiddleware::class . ':admins.edit')
                    ->group(function () {
                        Route::get('/edit/{id}',            [AdminsController::class, 'edit'])->name('edit');
                        Route::put('/update/{id}',          [AdminsController::class, 'update'])->name('update');
                        Route::post('/change-status/{id}',  [AdminsController::class, 'changeStatus'])->name('change_status');
                    });

                // Delete / Restore / Force Delete — [super_admin only]
                Route::middleware(PermissionMiddleware::class . ':admins.delete')
                    ->group(function () {
                        Route::delete('/destroy/{id}',      [AdminsController::class, 'destroy'])->name('destroy');
                        Route::post('/restore/{id}',        [AdminsController::class, 'restore'])->name('restore');
                        Route::delete('/force-delete/{id}', [AdminsController::class, 'forceDelete'])->name('force_delete');
                    });
            });

        // Room Types Routes ─
        // index          → super_admin, sub_admin  (room_types.view)
        // create / store → super_admin, sub_admin  (room_types.create)
        // edit / update  → super_admin, sub_admin  (room_types.edit)
        // change_status  → super_admin, sub_admin  (room_types.edit)
        // destroy        → super_admin, sub_admin  (room_types.delete)
        // restore        → super_admin, sub_admin  (room_types.delete)
        // force_delete   → super_admin only        (isSuperAdmin() in controller)
        // staff          → view only               (room_types.view)
        Route::middleware(PermissionMiddleware::class . ':room_types.view')
            ->prefix('room-types')
            ->name('room_types.')
            ->group(function () {
                // View — [super_admin, sub_admin, staff]
                Route::get('/', [RoomTypesController::class, 'index'])->name('index');

                // Create — [super_admin, sub_admin]
                Route::middleware(PermissionMiddleware::class . ':room_types.create')
                    ->group(function () {
                        Route::get('/create', [RoomTypesController::class, 'create'])->name('create');
                        Route::post('/store', [RoomTypesController::class, 'store'])->name('store');
                    });

                // Edit — [super_admin, sub_admin]
                Route::middleware(PermissionMiddleware::class . ':room_types.edit')
                    ->group(function () {
                        Route::get('/edit/{id}', [RoomTypesController::class, 'edit'])->name('edit');
                        Route::put('/update/{id}', [RoomTypesController::class, 'update'])->name('update');
                        Route::post('/change-status/{id}', [RoomTypesController::class, 'changeStatus'])->name('change_status');
                    });

                // Delete / Restore / Force Delete — [super_admin, sub_admin]
                // [force_delete further restricted to super_admin in controller]
                Route::middleware(PermissionMiddleware::class . ':room_types.delete')
                    ->group(function () {
                        Route::delete('/destroy/{id}', [RoomTypesController::class, 'destroy'])->name('destroy');
                        Route::post('/restore/{id}', [RoomTypesController::class, 'restore'])->name('restore');
                        Route::delete('/force-delete/{id}', [RoomTypesController::class, 'forceDelete'])->name('force_delete');
                    });
            });

        // Rooms Routes ─
        // index          → super_admin, sub_admin  (rooms.view)
        // create / store → super_admin, sub_admin  (rooms.create)
        // edit / update  → super_admin, sub_admin  (rooms.edit)
        // change_status  → super_admin, sub_admin  (rooms.edit)
        // destroy        → super_admin, sub_admin  (rooms.delete)
        // restore        → super_admin, sub_admin  (rooms.delete)
        // force_delete   → super_admin only        (isSuperAdmin() in controller)
        // staff          → view only               (rooms.view)
        Route::middleware(PermissionMiddleware::class . ':rooms.view')
            ->prefix('rooms')
            ->name('rooms.')
            ->group(function () {
                // View — [super_admin, sub_admin, staff]
                Route::get('/', [RoomsController::class, 'index'])->name('index');

                // Create — [super_admin, sub_admin]
                Route::middleware(PermissionMiddleware::class . ':rooms.create')
                    ->group(function () {
                        Route::get('/create', [RoomsController::class, 'create'])->name('create');
                        Route::post('/store', [RoomsController::class, 'store'])->name('store');
                    });

                // Edit — [super_admin, sub_admin]
                Route::middleware(PermissionMiddleware::class . ':rooms.edit')
                    ->group(function () {
                        Route::get('/edit/{id}', [RoomsController::class, 'edit'])->name('edit');
                        Route::put('/update/{id}', [RoomsController::class, 'update'])->name('update');
                        Route::post('/change-status/{id}', [RoomsController::class, 'changeStatus'])->name('change_status');
                    });

                // Delete / Restore / Force Delete — [super_admin, sub_admin]
                // [force_delete further restricted to super_admin in controller]
                Route::middleware(PermissionMiddleware::class . ':rooms.delete')
                    ->group(function () {
                        Route::delete('/destroy/{id}', [RoomsController::class, 'destroy'])->name('destroy');
                        Route::post('/restore/{id}', [RoomsController::class, 'restore'])->name('restore');
                        Route::delete('/force-delete/{id}', [RoomsController::class, 'forceDelete'])->name('force_delete');
                    });
            });

        // Services Routes ─
        // index          → super_admin, sub_admin  (services.view)
        // create / store → super_admin, sub_admin  (services.create)
        // edit / update  → super_admin, sub_admin  (services.edit)
        // change_status  → super_admin, sub_admin  (services.edit)
        // destroy        → super_admin, sub_admin  (services.delete)
        // restore        → super_admin, sub_admin  (services.delete)
        // force_delete   → super_admin only        (isSuperAdmin() in controller)
        // staff          → view only               (services.view)
        Route::middleware(PermissionMiddleware::class . ':services.view')
            ->prefix('services')
            ->name('services.')
            ->group(function () {
                // View — [super_admin, sub_admin, staff]
                Route::get('/', [ServicesController::class, 'index'])->name('index');

                // Create — [super_admin, sub_admin]
                Route::middleware(PermissionMiddleware::class . ':services.create')
                    ->group(function () {
                        Route::get('/create', [ServicesController::class, 'create'])->name('create');
                        Route::post('/store', [ServicesController::class, 'store'])->name('store');
                    });

                // Edit — [super_admin, sub_admin]
                Route::middleware(PermissionMiddleware::class . ':services.edit')
                    ->group(function () {
                        Route::get('/edit/{id}', [ServicesController::class, 'edit'])->name('edit');
                        Route::put('/update/{id}', [ServicesController::class, 'update'])->name('update');
                        Route::post('/change-status/{id}', [ServicesController::class, 'changeStatus'])->name('change_status');
                    });

                // Delete / Restore / Force Delete — [super_admin, sub_admin]
                // [force_delete further restricted to super_admin in controller]
                Route::middleware(PermissionMiddleware::class . ':services.delete')
                    ->group(function () {
                        Route::delete('/destroy/{id}', [ServicesController::class, 'destroy'])->name('destroy');
                        Route::post('/restore/{id}', [ServicesController::class, 'restore'])->name('restore');
                        Route::delete('/force-delete/{id}', [ServicesController::class, 'forceDelete'])->name('force_delete');
                    });
            });

        // Contacts Routes
        // [super_admin, sub_admin, staff — view only, no create/edit/delete]
        Route::middleware(PermissionMiddleware::class . ':contacts.view')
            ->prefix('contacts')
            ->name('contacts.')
            ->group(function () {
                Route::get('/', [ContactsController::class, 'index'])->name('index');
            });

    });
});