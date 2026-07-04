<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Spatie\MediaLibrary\HasMedia; // <-- ADD THIS
use Spatie\MediaLibrary\InteractsWithMedia; // <-- ADD THIS
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class ProductReview extends Model implements HasMedia // <-- ADD implements HasMedia
{
    use InteractsWithMedia, LogsActivity; // <-- ADD THIS

    protected $fillable = [
        'product_id',
        'user_id',
        'reviewer_name',
        'avatar', // <-- ADD THIS
        'reviewer_email',
        'rating',
        'title',
        'body',
        'is_approved',
        'is_verified_purchase',
    ];

    protected $casts = [
        'is_approved'         => 'boolean',
        'is_verified_purchase'=> 'boolean',
        'rating'              => 'integer',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('is_approved', true);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function starLabel(): string
    {
        return str_repeat('★', $this->rating) . str_repeat('☆', 5 - $this->rating);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['rating', 'is_approved', 'is_verified_purchase'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('review');
    }
}
