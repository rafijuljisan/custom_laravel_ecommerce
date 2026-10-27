<?php

// ============================================================
// FILE 1: app/Models/Category.php
// ============================================================

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Category extends Model
{
    use LogsActivity;

    protected $fillable = [
        'name',
        'slug',
        'image',
        'is_active',
        'show_on_menu',
        'sort_order',
        'parent_id',
        'meta_title',
        'meta_description',
        'og_image',
    ];

    protected $casts = [
        'is_active'    => 'boolean',
        'show_on_menu' => 'boolean',
        'sort_order'   => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'slug', 'is_active', 'show_on_menu', 'parent_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('category');
    }

    // ── Relationships ──────────────────────────────────────────

    /** Top-level: a category has many products */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Self-referential: a category can have many children (subcategories) */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    /** Active subcategories flagged for the storefront menu, in priority order */
    public function menuChildren(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')
            ->where('is_active', true)
            ->where('show_on_menu', true)
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    /** Self-referential: a subcategory belongs to a parent */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    // ── Scopes ────────────────────────────────────────────────

    public function scopeParents($query)
    {
        return $query->whereNull('parent_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOnMenu($query)
    {
        return $query->where('show_on_menu', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    // ── Helpers ───────────────────────────────────────────────

    public function isParent(): bool
    {
        return is_null($this->parent_id);
    }

    public function isChild(): bool
    {
        return ! is_null($this->parent_id);
    }
}
