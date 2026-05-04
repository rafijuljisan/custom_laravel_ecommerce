<?php
namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Role;
use App\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

#[Layout('components.layouts.admin')]
#[Title('Roles & Permissions')]
class Roles extends Component
{
    public string $name        = '';
    public string $description = '';
    public ?int   $editingRole = null;
    public ?int   $viewingRole = null;
    public array  $selectedPermissions = [];

    // ── Create Role ───────────────────────────────────────────

    public function saveRole(): void
    {
        $this->validate([
            'name' => 'required|string|max:100|unique:roles,name',
        ]);

        $role = Role::create([
            'name'       => $this->name,
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($this->selectedPermissions);

        $this->resetForm();
        $this->clearCache();
        session()->flash('success', "Role \"{$role->name}\" created!");
    }

    // ── Edit Role ─────────────────────────────────────────────

    public function startEdit(int $id): void
    {
        $role = Role::with('permissions')->findOrFail($id);
        $this->editingRole          = $id;
        $this->name                 = $role->name;
        $this->description          = $role->description ?? '';
        $this->selectedPermissions  = $role->permissions->pluck('name')->toArray();
        $this->viewingRole          = null;
    }

    public function updateRole(): void
    {
        $role = Role::findOrFail($this->editingRole);

        $this->validate([
            'name' => 'required|string|max:100|unique:roles,name,' . $role->id,
        ]);

        if (! $role->isSystem()) {
            $role->update(['name' => $this->name]);
        }

        $role->syncPermissions($this->selectedPermissions);

        $this->resetForm();
        $this->clearCache();
        session()->flash('success', "Role updated successfully!");
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
    }

    // ── Delete Role ───────────────────────────────────────────

    public function deleteRole(int $id): void
    {
        $role = Role::findOrFail($id);

        if ($role->isSystem()) {
            session()->flash('error', 'System roles cannot be deleted.');
            return;
        }

        $role->delete();
        $this->clearCache();
        session()->flash('success', 'Role deleted!');
    }

    // ── View Role Permissions ─────────────────────────────────

    public function viewRole(int $id): void
    {
        $this->viewingRole = $id;
        $this->editingRole = null;
    }

    public function closeView(): void
    {
        $this->viewingRole = null;
    }

    // ── Toggle Permission ─────────────────────────────────────

    public function togglePermission(string $permission): void
    {
        if (in_array($permission, $this->selectedPermissions)) {
            $this->selectedPermissions = array_values(
                array_filter($this->selectedPermissions, fn($p) => $p !== $permission)
            );
        } else {
            $this->selectedPermissions[] = $permission;
        }
    }

    public function selectAllInModule(string $module): void
    {
        $modulePerms = Permission::where('name', 'like', "{$module}.%")->pluck('name')->toArray();
        $this->selectedPermissions = array_values(
            array_unique(array_merge($this->selectedPermissions, $modulePerms))
        );
    }

    public function deselectAllInModule(string $module): void
    {
        $this->selectedPermissions = array_values(
            array_filter($this->selectedPermissions, fn($p) => ! str_starts_with($p, "{$module}."))
        );
    }

    // ── Helpers ───────────────────────────────────────────────

    private function resetForm(): void
    {
        $this->name                = '';
        $this->description         = '';
        $this->editingRole         = null;
        $this->selectedPermissions = [];
    }

    private function clearCache(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function render()
    {
        $roles = Role::with('permissions')->withCount('users')->get();

        $permissions = Permission::all()
            ->groupBy(fn($p) => explode('.', $p->name)[0]);

        $viewingRoleData = $this->viewingRole
            ? Role::with('permissions', 'users')->find($this->viewingRole)
            : null;

        return view('livewire.admin.roles', compact('roles', 'permissions', 'viewingRoleData'));
    }
}
