<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'phone', 'deletion_requested_at',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_admin'          => 'boolean',
            'deletion_requested_at' => 'datetime',
        ];
    }

    // ── Relationships ─────────────────────────────────────────

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    // ── Permission Helpers ────────────────────────────────────

    /**
     * Check permission — super admin bypasses everything.
     * Use this instead of Spatie's hasPermissionTo() directly.
     */
    public function hasAdminPermission(string $permission): bool
    {
        if ($this->is_admin) return true;

        return $this->hasPermissionTo($permission);
    }

    /**
     * Override Laravel's can() so blade @can and middleware
     * both respect is_admin flag automatically.
     */
    public function can($abilities, $arguments = []): bool
    {
        // Super admin can do everything
        if ($this->is_admin) return true;

        return parent::can($abilities, $arguments);
    }
}
