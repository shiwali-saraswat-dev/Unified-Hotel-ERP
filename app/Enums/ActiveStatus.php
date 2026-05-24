<?php

namespace App\Enums;

enum ActiveStatus: string
{
    case Active   = 'Active';
    case Inactive = 'Inactive';

    public function label(): string
    {
        return $this->value;
    }

    public function badgeGradientClass(): string
    {
        return match($this) {
            self::Active   => 'badge-gradient-success',
            self::Inactive => 'badge-gradient-danger',
        };
    }

    // public function color(): string
    // {
    //     return match($this) {
    //         self::Active   => 'success',
    //         self::Inactive => 'danger',
    //     };
    // }

    public function isActive(): bool
    {
        return $this === self::Active;
    }

    /** [value => label] for select dropdowns. */
    public static function options(): array
    {
        return array_column(
            array_map(
                fn (self $c) => ['v' => $c->value, 'l' => $c->label()],
                self::cases()
            ),
            'l', 'v'
        );
    }
}
