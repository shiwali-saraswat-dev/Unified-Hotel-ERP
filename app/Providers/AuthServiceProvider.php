<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\Admin;
use App\Models\Permission;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // Example: 'App\Models\Post' => 'App\Policies\PostPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Dynamically register gates for each permission
        Permission::all()->each(function ($permission) {
            Gate::define($permission->name, function (Admin $admin) use ($permission) {
                return $admin->hasPermission($permission->name);
            });
        });

        // Example: role-based shortcut gates
        Gate::define('isSuperAdmin', fn(Admin $admin) => $admin->role === 'super_admin');
        Gate::define('isSubAdmin', fn(Admin $admin) => $admin->role === 'sub_admin');
        Gate::define('isStaff', fn(Admin $admin) => $admin->role === 'staff');
    }
}
