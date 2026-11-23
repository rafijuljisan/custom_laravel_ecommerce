<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Staff & Roles</h1>
            <p class="text-sm text-gray-500 mt-1 font-medium">Manage staff accounts, roles, and access</p>
        </div>
        @if (auth()->user()->is_admin)
            <button wire:click="startInvite"
                    class="flex items-center justify-center gap-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold px-5 py-2.5 rounded-xl transition shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Invite Staff Member
            </button>
        @endif
    </div>

    {{-- Flash Messages (floating toast, top-right) --}}
    <x-admin.flash-toast />

    @if (session('error'))
        <div class="flex items-center gap-3 px-4 py-3 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm shadow-sm" x-data x-init="setTimeout(() => $el.remove(), 4000)">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
            </svg>
            <span class="font-bold">{{ session('error') }}</span>
        </div>
    @endif

    {{-- Invite Form --}}
    @if ($showInviteForm)
        <div class="bg-white rounded-3xl border border-primary-200 shadow-md overflow-hidden">
            <div class="px-6 py-5 border-b border-primary-100 flex items-center justify-between bg-primary-50/50">
                <h2 class="text-base font-black text-primary-900 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-primary-600"></span>
                    Invite Staff Member
                </h2>
                <button wire:click="cancelInvite" class="text-gray-400 hover:text-gray-900 bg-white p-1.5 rounded-lg shadow-sm border border-gray-200 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="p-6 sm:p-8 space-y-6">
                <p class="text-xs font-semibold text-gray-500 bg-gray-50 border border-gray-100 rounded-xl px-4 py-3">
                    If the email already belongs to an existing account (e.g. a customer), that account will simply be granted the selected access — no duplicate will be created.
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Name</label>
                        <input type="text" wire:model="invite_name"
                               class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                        @error('invite_name') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Email</label>
                        <input type="email" wire:model="invite_email"
                               class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                        @error('invite_email') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">
                        Profile Image <span class="normal-case font-medium text-gray-400">(optional)</span>
                    </label>
                    <div class="flex items-center gap-4">
                        <div class="w-16 h-16 rounded-full bg-primary-100 overflow-hidden flex items-center justify-center flex-shrink-0">
                            @if ($invite_photo)
                                <img src="{{ $invite_photo->temporaryUrl() }}" alt="Preview" class="w-full h-full object-cover">
                            @else
                                <svg class="w-7 h-7 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                            @endif
                        </div>
                        <div>
                            <input type="file" wire:model="invite_photo" accept="image/png,image/jpeg,image/webp"
                                   class="block text-xs text-gray-600 file:mr-3 file:px-4 file:py-2 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100 file:cursor-pointer">
                            <p wire:loading wire:target="invite_photo" class="text-xs text-gray-500 mt-1.5 font-semibold">Uploading...</p>
                            <p class="text-xs text-gray-400 mt-1.5">JPG, PNG or WEBP. Max 2 MB.</p>
                            @error('invite_photo') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Roles</label>
                    <div class="flex flex-wrap gap-3">
                        @foreach ($roles as $role)
                            <label class="flex items-center gap-2 cursor-pointer bg-gray-50 border border-gray-100 px-4 py-2.5 rounded-xl hover:border-primary-300 transition">
                                <input type="checkbox" wire:model="invite_roles" value="{{ $role->name }}"
                                       class="w-4 h-4 text-primary-600 border-gray-300 rounded focus:ring-primary-500 cursor-pointer">
                                <span class="text-sm font-bold text-gray-700 capitalize">{{ $role->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('invite_roles') <p class="text-red-500 text-xs mt-2 font-bold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="flex items-center gap-2.5 cursor-pointer w-fit">
                        <input type="checkbox" wire:model="invite_is_admin"
                               class="w-4 h-4 text-amber-600 border-gray-300 rounded focus:ring-amber-500 cursor-pointer">
                        <span class="text-sm font-bold text-gray-700">Grant Super Admin (bypasses all permission checks)</span>
                    </label>
                </div>

                <div class="flex items-center gap-3 pt-4 border-t border-gray-100">
                    <button wire:click="sendInvite"
                            class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold px-8 py-3 rounded-xl shadow-sm transition">
                        Send Invite
                    </button>
                    <button wire:click="cancelInvite"
                            class="text-sm text-gray-600 hover:text-gray-900 font-bold px-6 py-3 rounded-xl border border-gray-200 hover:bg-gray-50 transition shadow-sm bg-white">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Edit Roles Panel --}}
    @if ($editingRolesFor)
        @php $editingUser = $staff->firstWhere('id', $editingRolesFor); @endphp
        <div class="bg-white rounded-3xl border border-primary-200 shadow-md overflow-hidden">
            <div class="px-6 py-5 border-b border-primary-100 flex items-center justify-between bg-primary-50/50">
                <h2 class="text-base font-black text-primary-900">
                    Edit Roles — {{ $editingUser->name ?? '' }}
                </h2>
                <button wire:click="cancelEditRoles" class="text-gray-400 hover:text-gray-900 bg-white p-1.5 rounded-lg shadow-sm border border-gray-200 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="p-6 sm:p-8 space-y-6">
                <div class="flex flex-wrap gap-3">
                    @foreach ($roles as $role)
                        <label class="flex items-center gap-2 cursor-pointer bg-gray-50 border border-gray-100 px-4 py-2.5 rounded-xl hover:border-primary-300 transition">
                            <input type="checkbox" wire:model="editRoles" value="{{ $role->name }}"
                                   class="w-4 h-4 text-primary-600 border-gray-300 rounded focus:ring-primary-500 cursor-pointer">
                            <span class="text-sm font-bold text-gray-700 capitalize">{{ $role->name }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="flex items-center gap-3 pt-4 border-t border-gray-100">
                    <button wire:click="saveRoles"
                            class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold px-8 py-3 rounded-xl shadow-sm transition">
                        Save Roles
                    </button>
                    <button wire:click="cancelEditRoles"
                            class="text-sm text-gray-600 hover:text-gray-900 font-bold px-6 py-3 rounded-xl border border-gray-200 hover:bg-gray-50 transition shadow-sm bg-white">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Edit Profile Panel --}}
    @if ($editingProfileFor && $profileUser)
        <div class="bg-white rounded-3xl border border-primary-200 shadow-md overflow-hidden">
            <div class="px-6 py-5 border-b border-primary-100 flex items-center justify-between bg-primary-50/50">
                <h2 class="text-base font-black text-primary-900">
                    Edit Profile — {{ $profileUser->name }}
                </h2>
                <button wire:click="cancelEditProfile" class="text-gray-400 hover:text-gray-900 bg-white p-1.5 rounded-lg shadow-sm border border-gray-200 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="p-6 sm:p-8 space-y-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Name</label>
                        <input type="text" wire:model="profile_name"
                               class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                        @error('profile_name') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Email</label>
                        <input type="email" wire:model="profile_email"
                               class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 bg-gray-50 focus:bg-white transition">
                        @error('profile_email') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div wire:key="profile-photo-{{ $editingProfileFor }}">
                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Profile Image</label>
                    <div class="flex items-center gap-4">
                        <div class="w-16 h-16 rounded-full bg-primary-100 overflow-hidden flex items-center justify-center flex-shrink-0">
                            @if ($profile_photo)
                                <img src="{{ $profile_photo->temporaryUrl() }}" alt="Preview" class="w-full h-full object-cover">
                            @elseif ($profileUser->avatar_url && ! $profile_remove_photo)
                                <img src="{{ $profileUser->avatar_url }}" alt="{{ $profileUser->name }}" class="w-full h-full object-cover">
                            @else
                                <span class="text-xl font-black text-primary-600">{{ strtoupper(substr($profileUser->name, 0, 1)) }}</span>
                            @endif
                        </div>
                        <div>
                            <input type="file" wire:model="profile_photo" accept="image/png,image/jpeg,image/webp"
                                   class="block text-xs text-gray-600 file:mr-3 file:px-4 file:py-2 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100 file:cursor-pointer">
                            <p wire:loading wire:target="profile_photo" class="text-xs text-gray-500 mt-1.5 font-semibold">Uploading...</p>
                            <p class="text-xs text-gray-400 mt-1.5">JPG, PNG or WEBP. Max 2 MB.</p>
                            @error('profile_photo') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror

                            @if ($profileUser->avatar && ! $profile_photo)
                                <label class="flex items-center gap-2 mt-3 cursor-pointer w-fit">
                                    <input type="checkbox" wire:model.live="profile_remove_photo"
                                           class="w-4 h-4 text-red-600 border-gray-300 rounded focus:ring-red-500 cursor-pointer">
                                    <span class="text-xs font-bold text-gray-600">Remove current image</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3 pt-4 border-t border-gray-100">
                    <button wire:click="saveProfile"
                            wire:loading.attr="disabled" wire:target="profile_photo,saveProfile"
                            class="bg-primary-600 hover:bg-primary-700 disabled:opacity-60 text-white text-sm font-bold px-8 py-3 rounded-xl shadow-sm transition">
                        Save Changes
                    </button>
                    <button wire:click="cancelEditProfile"
                            class="text-sm text-gray-600 hover:text-gray-900 font-bold px-6 py-3 rounded-xl border border-gray-200 hover:bg-gray-50 transition shadow-sm bg-white">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Search --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
        <div class="relative">
            <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search by name or email..." class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent bg-gray-50 focus:bg-white transition">
        </div>
    </div>

    {{-- Staff Table --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100">
                <thead class="bg-gray-50/50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Staff Member</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Roles</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Access</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Joined</th>
                        <th class="px-6 py-4 text-right text-xs font-bold text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($staff as $member)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-primary-100 overflow-hidden flex items-center justify-center flex-shrink-0">
                                        @if ($member->avatar_url)
                                            <img src="{{ $member->avatar_url }}" alt="{{ $member->name }}" class="w-full h-full object-cover">
                                        @else
                                            <span class="text-sm font-black text-primary-600">{{ strtoupper(substr($member->name, 0, 1)) }}</span>
                                        @endif
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-gray-900">{{ $member->name }}</p>
                                        <p class="text-xs text-gray-500">{{ $member->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse ($member->roles as $role)
                                        <span class="text-[10px] bg-primary-50 border border-primary-100 text-primary-700 px-2 py-0.5 rounded-md font-bold uppercase tracking-wider">
                                            {{ $role->name }}
                                        </span>
                                    @empty
                                        <span class="text-xs text-gray-400 font-medium">No roles</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @if ($member->is_admin)
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-100 text-amber-800">Super Admin</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-gray-100 text-gray-600">Standard</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-xs font-medium text-gray-500">
                                {{ $member->created_at->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if (auth()->user()->is_admin)
                                    @php $isOtherSuperAdmin = $member->is_admin && $member->id !== auth()->id(); @endphp
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        @if (! $isOtherSuperAdmin)
                                            <button wire:click="startEditProfile({{ $member->id }})"
                                                    class="text-primary-600 text-xs font-bold bg-primary-50 hover:bg-primary-100 px-3 py-1.5 rounded-lg transition">
                                                Edit Profile
                                            </button>
                                            <button wire:click="startEditRoles({{ $member->id }})"
                                                    class="text-primary-600 text-xs font-bold bg-primary-50 hover:bg-primary-100 px-3 py-1.5 rounded-lg transition">
                                                Edit Roles
                                            </button>
                                        @endif
                                        <button wire:click="resetPassword({{ $member->id }})"
                                                wire:confirm="Send a password reset link to {{ $member->email }}?"
                                                class="text-gray-600 text-xs font-bold bg-gray-100 hover:bg-gray-200 px-3 py-1.5 rounded-lg transition">
                                            Reset Password
                                        </button>
                                        @if ($member->id !== auth()->id())
                                            <button wire:click="toggleSuperAdmin({{ $member->id }})"
                                                    wire:confirm="{{ $member->is_admin ? 'Revoke super admin access?' : 'Grant super admin access?' }}"
                                                    class="text-xs font-bold px-3 py-1.5 rounded-lg transition {{ $member->is_admin ? 'bg-amber-50 text-amber-700 hover:bg-amber-100' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                                                {{ $member->is_admin ? 'Revoke Super Admin' : 'Make Super Admin' }}
                                            </button>
                                            @if (! $isOtherSuperAdmin)
                                                <button wire:click="revokeAccess({{ $member->id }})"
                                                        wire:confirm="Revoke all staff access for {{ $member->name }}? They will revert to a regular customer."
                                                        class="text-orange-600 text-xs font-bold bg-orange-50 hover:bg-orange-100 px-3 py-1.5 rounded-lg transition">
                                                    Remove Access
                                                </button>
                                                <button wire:click="deleteAccount({{ $member->id }})"
                                                        wire:confirm="Permanently delete the account of {{ $member->name }}? This cannot be undone."
                                                        class="text-red-600 text-xs font-bold bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-lg transition">
                                                    Delete Account
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400 font-medium">View only</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center">
                                <p class="text-gray-400 text-sm font-medium">No staff members found</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($staff->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $staff->links('livewire.admin.partials.pagination') }}
            </div>
        @endif
    </div>
</div>
