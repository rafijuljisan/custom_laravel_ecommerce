<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitSession extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'session_key',
        'visitor_key',
        'source',
        'medium',
        'referrer_host',
        'landing_path',
        'current_path',
        'device',
        'browser',
        'os',
        'country',
        'city',
        'page_views',
        'started_at',
        'last_seen_at',
    ];

    protected $casts = [
        'page_views'   => 'integer',
        'started_at'   => 'datetime',
        'last_seen_at' => 'datetime',
    ];
}
