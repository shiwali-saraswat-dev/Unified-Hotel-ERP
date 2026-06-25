<?php

namespace App\Models;

use App\Enums\AdminRole;
use App\Traits\HasPermissions;
use App\Traits\HasRoles;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Kyslik\ColumnSortable\Sortable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Admin
 *
 * Represents an admin-panel user.  Authentication uses the 'admin'
 * guard defined in config/auth.php.
 *
 * Role and permission behaviour is split across two focused traits:
 *   - HasRoles      → hasRole(), canAssignRole(), isSuperAdmin(), etc.
 *   - HasPermissions → can(), getPermissions(), clearPermissionsCache()
 *
 * The permission map that backs both traits lives in one place:
 *   app/Authorization/AdminPermissions.php
 *
 * Soft-delete lifecycle:
 *   destroy()     → sets deleted_at (record hidden from normal queries)
 *   restore()     → clears deleted_at (record visible again)
 *   forceDelete() → removes row from DB forever (super_admin only)
 */
class Admin extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;
    use HasRoles, HasPermissions;
    use Sortable;

    /** Storage path for profile pictures, relative to public/. */
    const PROFILE_PIC_PATH = 'admin/images/profile';

    /** @use HasFactory<UserFactory> */

    protected $guard = 'admin';

    /** @var list<string> */
    protected $fillable = [
        'role', 'name', 'email', 'password', 'profile_pic',
    ];

    public $sortable = [
        'id', 'role', 'name', 'email', 'created_at', 'updated_at', 'deleted_at'
    ];

    /** @var list<string> */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /** @var list<string> */
    protected $appends = ['profile_pic_url'];

    // ─── Casts ───────────────────────────────────────────────────────────────

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role'              => AdminRole::class,  // backed enum — never a raw string again
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',          // auto-hashes on assignment; no Hash::make() needed
        ];
    }

    // ─── Model hooks ──────────────────────────────────────────────────────────

    protected static function booted(): void
    {
        /**
         * Automatically bust the cached permission list whenever the role
         * column changes through Eloquent.
         *
         * This fires BEFORE the UPDATE lands so that if the save fails the
         * cache is still cleared — a small trade-off accepted in favour of
         * avoiding stale permissions after a partial failure.
         *
         * For bulk updates that bypass Eloquent events, call
         * Admin::find($id)->clearPermissionsCache() manually.
         */
        static::updating(function (self $admin) {
            if ($admin->isDirty('role')) {
                $admin->clearPermissionsCache();
            }
        });
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    /**
     * Returns the public URL for this admin's profile picture.
     *
     * Checks whether the stored file physically exists on disk before
     * returning its URL, so broken image links are never served to the UI.
     * Falls back to the default avatar when:
     *   - profile_pic is null/empty (no picture uploaded yet), or
     *   - the file no longer exists on disk (manually deleted, etc.).
     *
     * URL pattern:  asset('public/admin/images/profile/<filename>')
     * Disk pattern: public_path('admin/images/profile/<filename>')
     *
     * Note: asset() requires the 'public/' prefix here because the project
     * is served from a subfolder (e.g. localhost/Unified-Hotel-ERP) and
     * the web root maps to public/. Without it the browser resolves the
     * URL one level too high and gets a 404.
     *
     * @return string  Absolute public URL to the profile picture or default avatar.
     */
    public function getProfilePicUrlAttribute(): string
    {
        $basePath = 'public/' . trim(self::PROFILE_PIC_PATH, '/');

        if (!empty($this->profile_pic)) {
            $filePath = public_path(self::PROFILE_PIC_PATH . '/' . $this->profile_pic);

            if (file_exists($filePath)) {
                return asset($basePath . '/' . $this->profile_pic);
            }
        }

        return asset('public/admin/images/default/avatar.png');
    }
}