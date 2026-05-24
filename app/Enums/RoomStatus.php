<?php
// app/Enums/RoomStatus.php

namespace App\Enums;

enum RoomStatus: string
{
    case Available   = 'Available';
    case Booked      = 'Booked';
    case Maintenance = 'Maintenance';

    public function label(): string
    {
        return match($this) {
            self::Available   => 'Available',
            self::Booked      => 'Booked',
            self::Maintenance => 'Maintenance',
        };
    }

    public function badgeGradientClass(): string
    {
        return match($this) {
            self::Available   => 'badge-gradient-success',
            self::Booked      => 'badge-gradient-warning',
            self::Maintenance => 'badge-gradient-danger',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::Available   => 'success',
            self::Booked      => 'warning',
            self::Maintenance => 'danger',
        };
    }

    // ─── Select-option helper ─────────────────────────────────────────────────

    /**
     * All statuses as [value => label].
     * Used in create/edit form select dropdowns.
     *
     * Example output:
     * [
     *   'Available'   => 'Available',
     *   'Booked'      => 'Booked',
     *   'Maintenance' => 'Maintenance',
     * ]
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
}