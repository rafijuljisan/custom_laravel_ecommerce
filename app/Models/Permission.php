<?php
namespace App\Models;

use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    // Custom helpers
    public function getModuleAttribute(): string
    {
        return explode('.', $this->name)[0] ?? $this->name;
    }

    public function getActionAttribute(): string
    {
        return explode('.', $this->name)[1] ?? '';
    }
}
