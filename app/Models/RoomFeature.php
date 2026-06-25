<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Kyslik\ColumnSortable\Sortable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomFeature extends Model
{
    use Sortable;

    const ACTIVE = 'Active';
    const INACTIVE = 'Inactive';

    public $table = "room_features";

    protected $fillable = [
        'room_id', 'size', 'capacity', 'bed', 'description'
    ];

    public $sortable = [
        'id', 'room_id', 'size', 'capacity', 'bed', 'description', 'created_at', 'updated_at'
    ];

    /**
    * Get the room that owns the room_feature.
    */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

}
