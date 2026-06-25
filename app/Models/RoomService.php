<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Kyslik\ColumnSortable\Sortable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomService extends Model
{
    use Sortable;

    const ACTIVE = 'Active';
    const INACTIVE = 'Inactive';

    public $table = "room_services";

    protected $fillable = [
        'room_id', 'service_id'
    ];

    public $sortable = [
        'id', 'room_id', 'service_id', 'created_at', 'updated_at'
    ];

    /**
    * Get the room that owns the room_service.
    */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    /**
    * Get the service that owns the room_service.
    */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

}
