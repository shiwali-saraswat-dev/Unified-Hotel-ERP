<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Kyslik\ColumnSortable\Sortable;

class Contact extends Model
{
    use Sortable;

    public $table = "contacts";

    protected $fillable = [
        'user_id', 'name', 'email', 'message'
    ];

    public $sortable = [
        'id', 'user_id', 'name', 'email', 'message', 'created_at', 'updated_at'
    ];

}
