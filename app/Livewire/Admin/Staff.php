<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithPagination;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Password;
use Spatie\Permission\PermissionRegistrar;

#[Layout('components.layouts.admin')]
#[Title('Staff & Roles')]
class Staff extends Component
{
    use WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    protected $queryString = [
        'search' => ['except' => ''],
    ];

    public string $search = '';

    // ── Invite form ───────────────────────────────────────────
    public bool $showInviteForm = false;
    public string $invite_name    = '';
    public string $invite_email   = '';
    public array  $invite_roles   = [];
    public bool   $invite_is_admin = false;

    // ── Edit roles for an existing staff member ──────────────
    public ?int $editingRolesFor = null;
    public array $editRoles = [];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    // ── Invite / Create ───────────────────────────────────────

    public function startInvite(): void
    {
        $this->reset(['invite_name', 'invite_email', 'invite_roles', 'invite_is_admin']);
        $this->resetErrorBag();
        $this->showInviteForm = true;
    }

    public function cancelInvite(): void
    {
        $this->showInviteForm = false;
        $this->reset(['invite_name', 'invite_email', 'invite_roles', 'invite_is_admin']);
    }

    public function sendInvite(): void
    {
        $this->validate([
            'invite_name'     => 'required|string|max:255',
            'invite_email'    => 'required|email|max:255',
            'invite_roles'    => 'array',
            'invite_roles.*'  => 'string|exists:roles,name',
        ]);

        if (empty($this->invite_roles) && ! $this->invite_is_admin) {
            $this->addError('invite_roles', 'Select at least one role or grant super admin access.');
            return;
        }

        $existing = User::where('email', $this->invite_email)->first();

        if ($existing) {
            // Promote an existing account (e.g. a customer) instead of duplicating it
            $existing->syncRoles($this->invite_roles);

            if ($this->invite_is_admin) {
                $existing->update(['is_admin' => true]);
            }

            $this->clearCache();
            $this->cancelInvite();
            session()->flash('success', "Existing user \"{$existing->name}\" was granted staff access.");
            return;
        }

        $user = User::create([
            'name'     => $this->invite_name,
            'email'    => $this->invite_email,
            'password' => Str::random(40), // unusable placeholder, auto-hashed via model cast
            'is_admin' => $this->invite_is_admin,
        ]);

        $user->syncRoles($this->invite_roles);

        Password::sendResetLink(['email' => $user->email]);

        $this->clearCache();
        $this->cancelInvite();
        session()->flash('success', "Invitation sent to \"{$user->email}\". They'll set their own password via the emailed link.");
    }

    // ── Password Reset ────────────────────────────────────────

    public function resetPassword(int $id): void
    {
        $user = User::findOrFail($id);

        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status === Password::RESET_LINK_SENT) {
            session()->flash('success', "Password reset link sent to {$user->email}.");
        } else {
            session()->flash('error', 'Could not send reset link. Please try again.');
        }
    }

    // ── Role Management ───────────────────────────────────────

    public function startEditRoles(int $id): void
    {
        $user = User::with('roles')->findOrFail($id);
        $this->editingRolesFor = $id;
        $this->editRoles = $user->roles->pluck('name')->toArray();
    }

    public function cancelEditRoles(): void
    {
        $this->editingRolesFor = null;
        $this->editRoles = [];
    }

    public function saveRoles(): void
    {
        $user = User::findOrFail($this->editingRolesFor);
        $user->syncRoles($this->editRoles);

        $this->clearCache();
        $this->cancelEditRoles();
        session()->flash('success', 'Roles updated.');
    }

    public function toggleSuperAdmin(int $id): void
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            session()->flash('error', 'You cannot change your own super admin status.');
            return;
        }

        $user->update(['is_admin' => ! $user->is_admin]);
        session()->flash('success', 'Super admin status updated.');
    }

    // ── Revoke Staff Access ────────────────────────────────────

    public function revokeAccess(int $id): void
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            session()->flash('error', 'You cannot revoke your own access.');
            return;
        }

        $user->syncRoles([]);
        $user->update(['is_admin' => false]);

        $this->clearCache();
        session()->flash('success', "{$user->name} is no longer staff and reverts to a regular customer.");
    }

    // ── Helpers ────────────────────────────────────────────────

    private function clearCache(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function render()
    {
        $staff = User::with('roles')
            ->where(function ($q) {
                $q->where('is_admin', true)->orWhereHas('roles');
            })
            ->when($this->search, function ($q) {
                $q->where(function ($q2) {
                    $q2->where('name', 'like', "%{$this->search}%")
                       ->orWhere('email', 'like', "%{$this->search}%");
                });
            })
            ->latest()
            ->paginate($this->perPage);

        $roles = Role::all();

        return view('livewire.admin.staff', compact('staff', 'roles'));
    }
}
