<?php

namespace App\Models;

use App\Enums\RoomStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
// use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class Room extends Model
{
    use SoftDeletes;
    use \Kyslik\ColumnSortable\Sortable;

    const ACTIVE = 'Active';
    const INACTIVE = 'Inactive';

    public $table = "rooms";

    protected $fillable = [
        'room_type_id', 'room_number', 'price', 'status'
    ];

    public $sortable = [
        'id', 'room_type_id', 'room_number', 'price', 'status', 'created_at', 'updated_at', 'deleted_at'
    ];

    protected $dates = ['deleted_at'];

    protected function casts(): array
    {
        return [
            'status' => RoomStatus::class, // ← add this
        ];
    }

    /**
    * Get the user that owns the phone.
    */
    public function room_type(): BelongsTo
    {
        return $this->belongsTo(RoomType::class, 'room_type_id');
    }

    public function room_images()
    {
        return $this->hasMany(RoomImage::class);
    }

    public function first_image()
    {
        return $this->hasOne(RoomImage::class)->latestOfMany();
    }

    public function room_feature()
    {
        return $this->hasOne(RoomFeature::class);
    }

    // public function room_services()
    // {
    //     return $this->hasMany(RoomService::class);
    // }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'room_services');
    }

}
