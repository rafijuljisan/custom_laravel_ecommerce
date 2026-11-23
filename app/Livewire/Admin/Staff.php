<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use App\Models\User;
use App\Models\Role;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

#[Layout('components.layouts.admin')]
#[Title('Staff & Roles')]
class Staff extends Component
{
    use WithPagination;
    use WithFileUploads;
    use \App\Livewire\Concerns\WithPerPage;

    private const PHOTO_RULES = 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048';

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
    public $invite_photo = null;

    // ── Edit roles for an existing staff member ──────────────
    public ?int $editingRolesFor = null;
    public array $editRoles = [];

    // ── Edit profile for an existing staff member ────────────
    public ?int $editingProfileFor = null;
    public string $profile_name  = '';
    public string $profile_email = '';
    public $profile_photo = null;
    public bool $profile_remove_photo = false;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    // ── Live photo validation ─────────────────────────────────

    public function updatedInvitePhoto(): void
    {
        $this->validatePhoto('invite_photo');
    }

    public function updatedProfilePhoto(): void
    {
        $this->validatePhoto('profile_photo');
    }

    private function validatePhoto(string $field): void
    {
        try {
            $this->validateOnly($field, [$field => self::PHOTO_RULES]);
        } catch (ValidationException $e) {
            $this->reset($field);
            throw $e;
        }
    }

    // ── Invite / Create ───────────────────────────────────────

    public function startInvite(): void
    {
        $this->authorizeSuperAdmin();

        $this->cancelEditRoles();
        $this->cancelEditProfile();
        $this->reset(['invite_name', 'invite_email', 'invite_roles', 'invite_is_admin', 'invite_photo']);
        $this->resetErrorBag();
        $this->showInviteForm = true;
    }

    public function cancelInvite(): void
    {
        $this->showInviteForm = false;
        $this->reset(['invite_name', 'invite_email', 'invite_roles', 'invite_is_admin', 'invite_photo']);
        $this->resetErrorBag();
    }

    public function sendInvite(): void
    {
        $this->authorizeSuperAdmin();

        $this->validate([
            'invite_name'     => 'required|string|max:255',
            'invite_email'    => 'required|email|max:255',
            'invite_roles'    => 'array',
            'invite_roles.*'  => 'string|exists:roles,name',
            'invite_photo'    => self::PHOTO_RULES,
        ]);

        if (empty($this->invite_roles) && ! $this->invite_is_admin) {
            $this->addError('invite_roles', 'Select at least one role or grant super admin access.');
            return;
        }

        $existing = User::where('email', $this->invite_email)->first();

        if ($existing) {
            if ($this->denyIfOtherSuperAdmin($existing)) {
                return;
            }

            // Promote an existing account (e.g. a customer) instead of duplicating it
            $existing->syncRoles($this->invite_roles);

            $updates = [];

            if ($this->invite_is_admin) {
                $updates['is_admin'] = true;
            }

            $oldAvatar = null;
            if ($this->invite_photo) {
                $oldAvatar = $existing->avatar;
                $updates['avatar'] = $this->invite_photo->store('avatars', 'public');
            }

            if (! empty($updates)) {
                $existing->update($updates);
            }

            if ($oldAvatar) {
                $this->deleteAvatarFile($oldAvatar);
            }

            $this->clearCache();
            $this->cancelInvite();
            session()->flash('success', "Existing user \"{$existing->name}\" was granted staff access.");
            return;
        }

        $avatarPath = $this->invite_photo
            ? $this->invite_photo->store('avatars', 'public')
            : null;

        try {
            $user = DB::transaction(function () use ($avatarPath) {
                $user = User::create([
                    'name'     => $this->invite_name,
                    'email'    => $this->invite_email,
                    'password' => Str::random(40), // unusable placeholder, auto-hashed via model cast
                    'is_admin' => $this->invite_is_admin,
                    'avatar'   => $avatarPath,
                ]);

                $user->syncRoles($this->invite_roles);

                return $user;
            });
        } catch (\Throwable $e) {
            $this->deleteAvatarFile($avatarPath);
            report($e);
            $this->addError('invite_email', 'Could not create the staff account. Please try again.');
            return;
        }

        $status = Password::sendResetLink(['email' => $user->email]);

        $this->clearCache();
        $this->cancelInvite();

        if ($status === Password::RESET_LINK_SENT) {
            session()->flash('success', "Invitation sent to \"{$user->email}\". They'll set their own password via the emailed link.");
        } else {
            session()->flash('error', "Account created for \"{$user->email}\", but the invitation email could not be sent. Use \"Reset Password\" to try again.");
        }
    }

    // ── Edit Profile (name, email, photo) ─────────────────────

    public function startEditProfile(int $id): void
    {
        $this->authorizeSuperAdmin();

        $user = User::findOrFail($id);

        if ($this->denyIfOtherSuperAdmin($user)) {
            return;
        }

        $this->cancelInvite();
        $this->cancelEditRoles();
        $this->cancelEditProfile();

        $this->editingProfileFor = $user->id;
        $this->profile_name      = $user->name;
        $this->profile_email     = $user->email;
    }

    public function cancelEditProfile(): void
    {
        $this->reset(['editingProfileFor', 'profile_name', 'profile_email', 'profile_photo', 'profile_remove_photo']);
        $this->resetErrorBag();
    }

    public function saveProfile(): void
    {
        $this->authorizeSuperAdmin();

        if (! $this->editingProfileFor) {
            return;
        }

        $user = User::findOrFail($this->editingProfileFor);

        if ($this->denyIfOtherSuperAdmin($user)) {
            $this->cancelEditProfile();
            return;
        }

        $this->validate([
            'profile_name'  => 'required|string|max:255',
            'profile_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'profile_photo' => self::PHOTO_RULES,
        ]);

        $data = [
            'name'  => $this->profile_name,
            'email' => $this->profile_email,
        ];

        $oldAvatar    = $user->avatar;
        $replaceImage = false;

        if ($this->profile_photo) {
            $data['avatar'] = $this->profile_photo->store('avatars', 'public');
            $replaceImage   = true;
        } elseif ($this->profile_remove_photo && $oldAvatar) {
            $data['avatar'] = null;
            $replaceImage   = true;
        }

        $user->update($data);

        if ($replaceImage) {
            $this->deleteAvatarFile($oldAvatar);
        }

        $this->cancelEditProfile();
        session()->flash('success', "{$user->name}'s profile was updated.");
    }

    // ── Password Reset ────────────────────────────────────────

    public function resetPassword(int $id): void
    {
        $this->authorizeSuperAdmin();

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
        $this->authorizeSuperAdmin();

        $user = User::with('roles')->findOrFail($id);

        if ($this->denyIfOtherSuperAdmin($user)) {
            return;
        }

        $this->cancelInvite();
        $this->cancelEditProfile();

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
        $this->authorizeSuperAdmin();

        if (! $this->editingRolesFor) {
            return;
        }

        $user = User::findOrFail($this->editingRolesFor);

        if ($this->denyIfOtherSuperAdmin($user)) {
            $this->cancelEditRoles();
            return;
        }

        $user->syncRoles($this->editRoles);

        $this->clearCache();
        $this->cancelEditRoles();
        session()->flash('success', 'Roles updated.');
    }

    public function toggleSuperAdmin(int $id): void
    {
        $this->authorizeSuperAdmin();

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
        $this->authorizeSuperAdmin();

        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            session()->flash('error', 'You cannot revoke your own access.');
            return;
        }

        if ($this->denyIfOtherSuperAdmin($user)) {
            return;
        }

        $user->syncRoles([]);
        $user->update(['is_admin' => false]);

        $this->clearCache();
        session()->flash('success', "{$user->name} is no longer staff and reverts to a regular customer.");
    }

    // ── Delete Account (permanent) ─────────────────────────────

    public function deleteAccount(int $id): void
    {
        $this->authorizeSuperAdmin();

        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            session()->flash('error', 'You cannot delete your own account.');
            return;
        }

        if ($this->denyIfOtherSuperAdmin($user)) {
            return;
        }

        if ($user->orders()->exists()) {
            session()->flash('error', "{$user->name} has orders and cannot be deleted. Use \"Revoke Access\" instead.");
            return;
        }

        $name   = $user->name;
        $avatar = $user->avatar;

        try {
            DB::transaction(function () use ($user) {
                $user->syncRoles([]);
                $user->tokens()->delete();
                $user->delete();
            });
        } catch (QueryException $e) {
            report($e);
            session()->flash('error', "{$name} could not be deleted because other records depend on this account. Use \"Revoke Access\" instead.");
            return;
        }

        $this->deleteAvatarFile($avatar);
        $this->clearCache();

        if ($this->editingRolesFor === $id) {
            $this->cancelEditRoles();
        }

        if ($this->editingProfileFor === $id) {
            $this->cancelEditProfile();
        }

        session()->flash('success', "{$name}'s account was permanently deleted.");
    }

    // ── Helpers ────────────────────────────────────────────────

    /**
     * Only super admins may manage staff. Enforced server-side on every action.
     */
    private function authorizeSuperAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->is_admin, 403, 'Only super admins can manage staff.');
    }

    /**
     * Other super admins are protected from being modified here.
     * Returns true (and flashes an error) when the action must be blocked.
     */
    private function denyIfOtherSuperAdmin(User $user): bool
    {
        if ($user->is_admin && $user->id !== auth()->id()) {
            session()->flash('error', 'Super admin accounts cannot be modified here.');
            return true;
        }

        return false;
    }

    private function deleteAvatarFile(?string $path): void
    {
        if (! $path || Str::startsWith($path, ['http://', 'https://'])) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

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

        $profileUser = $this->editingProfileFor
            ? User::find($this->editingProfileFor)
            : null;

        return view('livewire.admin.staff', compact('staff', 'roles', 'profileUser'));
    }
}
