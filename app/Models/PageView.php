<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    protected $table = 'page_views';

    public $timestamps = false;

    protected $fillable = [
        'visit_session_id',
        'visitor_key',
        'path',
        'title',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];
}
