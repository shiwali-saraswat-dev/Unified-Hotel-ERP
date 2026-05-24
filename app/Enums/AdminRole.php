<?php

namespace App\Enums;

enum AdminRole: string
{
    case SuperAdmin = 'super_admin';
    case SubAdmin   = 'sub_admin';
    case Staff      = 'staff';

    // ─── Human-readable label ─────────────────────────────────────────────────

    public function label(): string
    {
        return match($this) {
            self::SuperAdmin => 'Super Admin',
            self::SubAdmin   => 'Sub Admin',
            self::Staff      => 'Staff',
        };
    }

    // ─── UI helpers (badge / colour) ──────────────────────────────────────────

    /**
     * CSS class for badge components.
     * Example: <span class="badge {{ $admin->role->badgeClass() }}">
     */
    public function badgeGradientClass(): string
    {
        return match($this) {
            self::SuperAdmin => 'badge-gradient-danger',
            self::SubAdmin   => 'badge-gradient-primary',
            self::Staff      => 'badge-gradient-success',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::SuperAdmin => 'danger',
            self::SubAdmin   => 'primary',
            self::Staff      => 'success',
        };
    }

    // ─── Select-option helpers ────────────────────────────────────────────────

    /**
     * All roles as [value => label].
     * Used wherever every role must be selectable.
     */
    public static function options(): array
    {
        return array_column(
            array_map(
                fn (self $case) => ['v' => $case->value, 'l' => $case->label()],
                self::cases()
            ),
            'l', 'v'
        );
    }

    /**
     * All roles EXCEPT super_admin.
     * Use this on admin-creation / admin-edit forms so that
     * a sub_admin cannot create another super_admin.
     */
    public static function assignableOptions(): array
    {
        return array_column(
            array_map(
                fn (self $case) => ['v' => $case->value, 'l' => $case->label()],
                array_filter(self::cases(), fn (self $c) => $c !== self::SuperAdmin)
            ),
            'l', 'v'
        );
    }

    // ─── Privilege hierarchy ──────────────────────────────────────────────────

    /**
     * Returns true when this role's privilege is >= $other's.
     * Prevents privilege escalation:
     *
     *   abort_unless(auth('admin')->user()->role->isAtLeast($target), 403);
     */
    public function isAtLeast(self $other): bool
    {
        $rank = [
            self::Staff->value      => 1,
            self::SubAdmin->value   => 2,
            self::SuperAdmin->value => 3,
        ];

        return ($rank[$this->value] ?? 0) >= ($rank[$other->value] ?? 0);
    }
}
