<?php

namespace App\Providers;

use App\Models\Admin;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /**
         * PAGINATION STYLING:
         * By default, Laravel uses Tailwind CSS for pagination. 
         * This line overrides that behavior to ensure {!! $records->links() !!} 
         * generates HTML compatible with Bootstrap 5 classes (ul, li, page-item, etc.).
         */
        \Illuminate\Pagination\Paginator::useBootstrapFive();

        // Note: If you ever downgrade to Bootstrap 4, change this to:
        // Paginator::useBootstrapFour();

        // Generic gate — delegates to the Admin model's can() method
        Gate::define('admin-permission', function (Admin $admin, string $permission) {
            return $admin->can($permission);
        });

        // Super admin bypass — runs before every gate check
        Gate::before(function (Admin $admin, string $ability) {
            if ($admin->isSuperAdmin()) return true;
        });
    }
}
