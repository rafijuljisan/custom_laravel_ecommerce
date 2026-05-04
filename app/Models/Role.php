<?php
namespace App\Models;

use Spatie\Permission\Models\Role as SpatieRole;
use Illuminate\Support\Str;

class Role extends SpatieRole
{
    protected static function booted(): void
    {
        static::creating(function ($role) {
            if (empty($role->slug)) {
                $role->slug = Str::slug($role->name);
            }
        });
    }

    public function isSystem(): bool
    {
        return in_array($this->name, ['super-admin', 'manager', 'staff']);
    }
}
