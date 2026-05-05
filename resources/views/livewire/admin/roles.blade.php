<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Roles & Permissions</h1>
            <p class="text-sm text-gray-500 mt-1 font-medium">Manage access control for your admin panel</p>
        </div>
        <button wire:click="$set('editingRole', 0)"
                class="flex items-center justify-center gap-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold px-5 py-2.5 rounded-xl transition shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            New Role
        </button>
    </div>

    {{-- Flash Messages --}}
    @if (session('success'))
        <div class="flex items-center gap-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm shadow-sm" x-data x-init="setTimeout(() => $el.remove(), 4000)">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span class="font-bold">{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="flex items-center gap-3 px-4 py-3 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm shadow-sm" x-data x-init="setTimeout(() => $el.remove(), 4000)">
            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
            </svg>
            <span class="font-bold">{{ session('error') }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        {{-- Roles List --}}
        <div class="xl:col-span-1 space-y-3">
            @foreach ($roles as $role)
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 hover:border-primary-300 hover:shadow-md transition-all duration-200">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap mb-1">
                                <h3 class="text-sm font-black text-gray-900 capitalize tracking-tight">{{ $role->name }}</h3>
                                @if ($role->isSystem())
                                    <span class="text-[10px] font-bold bg-primary-50 text-primary-700 px-2.5 py-0.5 rounded-md uppercase tracking-wider border border-primary-100">System</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-3 mt-1.5">
                                <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                                    {{ $role->permissions->count() }} permissions
                                </span>
                                <span class="text-gray-300">&bull;</span>
                                <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                                    {{ $role->users_count }} user(s)
                                </span>
                            </div>

                            {{-- Permission preview badges --}}
                            <div class="flex flex-wrap gap-1.5 mt-3">
                                @foreach ($role->permissions->take(4) as $perm)
                                    <span class="text-[10px] bg-gray-50 border border-gray-100 text-gray-600 px-2 py-0.5 rounded-md font-bold">
                                        {{ $perm->name }}
                                    </span>
                                @endforeach
                                @if ($role->permissions->count() > 4)
                                    <span class="text-[10px] bg-gray-100 border border-gray-200 text-gray-500 px-2 py-0.5 rounded-md font-bold">
                                        +{{ $role->permissions->count() - 4 }} more
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Actions --}}
                        <div class="flex flex-col sm:flex-row items-center gap-1.5 flex-shrink-0">
                            <button wire:click="viewRole({{ $role->id }})"
                                    class="p-2 text-gray-400 hover:text-primary-600 hover:bg-primary-50 rounded-xl transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                            <button wire:click="startEdit({{ $role->id }})"
                                    class="p-2 text-gray-400 hover:text-primary-600 hover:bg-primary-50 rounded-xl transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </button>
                            @if (! $role->isSystem())
                                <button wire:click="deleteRole({{ $role->id }})"
                                        wire:confirm="Delete role {{ $role->name }}?"
                                        class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-xl transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Create / Edit Form --}}
        @if ($editingRole !== null)
            <div class="xl:col-span-2 bg-white rounded-3xl border border-primary-200 shadow-md overflow-hidden flex flex-col h-fit">
                <div class="px-6 py-5 border-b border-primary-100 flex items-center justify-between bg-primary-50/50">
                    <h2 class="text-base font-black text-primary-900 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-primary-600"></span>
                        {{ $editingRole === 0 ? 'Create New Role' : 'Edit Role' }}
                    </h2>
                    <button wire:click="cancelEdit" class="text-gray-400 hover:text-gray-900 bg-white p-1.5 rounded-lg shadow-sm border border-gray-200 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="p-6 sm:p-8 space-y-8">

                    {{-- Role Name --}}
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Role Name</label>
                        <input type="text" wire:model="name"
                               placeholder="e.g. editor, moderator"
                               {{ $editingRole && App\Models\Role::find($editingRole)?->isSystem() ? 'disabled' : '' }}
                               class="w-full sm:w-80 rounded-xl border border-gray-200 px-4 py-3 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 disabled:bg-gray-50 disabled:text-gray-400 transition bg-gray-50 focus:bg-white">
                        @error('name') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
                        @if ($editingRole && App\Models\Role::find($editingRole)?->isSystem())
                            <p class="text-xs font-bold text-amber-600 mt-2 flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                System role name cannot be changed.
                            </p>
                        @endif
                    </div>

                    {{-- Permissions Grid by Module --}}
                    <div>
                        <div class="flex items-center justify-between mb-4 border-b border-gray-100 pb-2">
                            <label class="text-sm font-black text-gray-900 tracking-tight">Permissions Setup</label>
                            <span class="text-xs bg-primary-50 text-primary-700 px-3 py-1 rounded-lg font-bold border border-primary-100">
                                {{ count($selectedPermissions) }} selected
                            </span>
                        </div>

                        <div class="space-y-4">
                            @foreach ($permissions as $module => $perms)
                                @php
                                    $modulePerms  = $perms->pluck('name')->toArray();
                                    $allSelected  = count(array_intersect($modulePerms, $selectedPermissions)) === count($modulePerms);
                                    $someSelected = count(array_intersect($modulePerms, $selectedPermissions)) > 0;
                                @endphp

                                <div class="border border-gray-200 rounded-2xl overflow-hidden shadow-sm">
                                    {{-- Module Header --}}
                                    <div class="flex items-center justify-between px-5 py-3.5 bg-gray-50 border-b border-gray-100">
                                        <span class="text-sm font-bold text-gray-800 capitalize tracking-tight">{{ $module }}</span>
                                        <div class="flex items-center gap-3">
                                            <button wire:click="selectAllInModule('{{ $module }}')"
                                                    class="text-xs text-primary-600 hover:text-primary-800 font-bold uppercase tracking-wider transition">All</button>
                                            <span class="text-gray-300">|</span>
                                            <button wire:click="deselectAllInModule('{{ $module }}')"
                                                    class="text-xs text-red-500 hover:text-red-700 font-bold uppercase tracking-wider transition">None</button>
                                        </div>
                                    </div>

                                    {{-- Permission Checkboxes --}}
                                    <div class="px-5 py-4 flex flex-wrap gap-4 bg-white">
                                        @foreach ($perms as $permission)
                                            @php $action = explode('.', $permission->name)[1] ?? $permission->name; @endphp
                                            <label class="flex items-center gap-2.5 cursor-pointer group">
                                                <input type="checkbox"
                                                       wire:click="togglePermission('{{ $permission->name }}')"
                                                       @checked(in_array($permission->name, $selectedPermissions))
                                                       class="w-4.5 h-4.5 text-primary-600 border-gray-300 rounded focus:ring-primary-500 transition cursor-pointer">
                                                <span class="text-sm font-semibold text-gray-600 group-hover:text-primary-600 capitalize transition">
                                                    {{ $action }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Save Button --}}
                    <div class="flex items-center gap-3 pt-6 border-t border-gray-100">
                        @if ($editingRole === 0)
                            <button wire:click="saveRole"
                                    class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold px-8 py-3 rounded-xl shadow-sm transition">
                                Create Role
                            </button>
                        @else
                            <button wire:click="updateRole"
                                    class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold px-8 py-3 rounded-xl shadow-sm transition">
                                Save Changes
                            </button>
                        @endif
                        <button wire:click="cancelEdit"
                                class="text-sm text-gray-600 hover:text-gray-900 font-bold px-6 py-3 rounded-xl border border-gray-200 hover:bg-gray-50 transition shadow-sm bg-white">
                            Cancel
                        </button>
                    </div>
                </div>
            </div>

        {{-- Role Detail View --}}
        @elseif ($viewingRoleData)
            <div class="xl:col-span-2 bg-white rounded-3xl border border-gray-200 shadow-md overflow-hidden flex flex-col h-fit">
                <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between bg-gray-50/80">
                    <div>
                        <h2 class="text-lg font-black text-gray-900 capitalize tracking-tight">{{ $viewingRoleData->name }}</h2>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500 mt-1">
                            {{ $viewingRoleData->permissions->count() }} permissions &bull;
                            {{ $viewingRoleData->users->count() }} user(s)
                        </p>
                    </div>
                    <button wire:click="closeView" class="text-gray-400 hover:text-gray-900 bg-white p-2 border border-gray-200 shadow-sm rounded-xl transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="p-6 sm:p-8 space-y-8">

                    {{-- Permissions by module --}}
                    <div>
                        <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4 border-b border-gray-100 pb-2">Granted Permissions</h3>
                        <div class="space-y-4">
                            @foreach ($permissions as $module => $perms)
                                @php
                                    $granted = $viewingRoleData->permissions->pluck('name');
                                    $moduleGranted = $perms->filter(fn($p) => $granted->contains($p->name));
                                @endphp
                                @if ($moduleGranted->isNotEmpty())
                                    <div class="flex flex-col sm:flex-row sm:items-start gap-2 sm:gap-4 bg-gray-50/50 p-4 rounded-2xl border border-gray-100">
                                        <span class="text-xs font-bold text-gray-900 uppercase tracking-widest sm:w-32 flex-shrink-0 pt-1">
                                            {{ $module }}
                                        </span>
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($moduleGranted as $perm)
                                                @php $action = explode('.', $perm->name)[1] ?? $perm->name; @endphp
                                                <span class="text-xs font-bold bg-white border border-primary-100 text-primary-700 shadow-sm px-3 py-1.5 rounded-lg capitalize">
                                                    {{ $action }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    {{-- Users with this role --}}
                    @if ($viewingRoleData->users->isNotEmpty())
                        <div class="pt-2">
                            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4 border-b border-gray-100 pb-2">Assigned Users</h3>
                            <div class="flex flex-wrap gap-3">
                                @foreach ($viewingRoleData->users as $user)
                                    <div class="flex items-center gap-2.5 bg-gray-50 border border-gray-100 shadow-sm rounded-xl px-4 py-2.5">
                                        <div class="w-7 h-7 rounded-full bg-primary-100 flex items-center justify-center flex-shrink-0">
                                            <span class="text-xs font-black text-primary-600">
                                                {{ strtoupper(substr($user->name, 0, 1)) }}
                                            </span>
                                        </div>
                                        <span class="text-sm font-bold text-gray-800">{{ $user->name }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="pt-6 border-t border-gray-100">
                        <button wire:click="startEdit({{ $viewingRoleData->id }})"
                                class="text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 shadow-sm px-6 py-3 rounded-xl transition flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            Edit Permissions
                        </button>
                    </div>
                </div>
            </div>

        {{-- Empty State --}}
        @else
            <div class="xl:col-span-2 bg-white rounded-3xl border border-gray-200 shadow-sm flex items-center justify-center p-16 h-full min-h-[400px]">
                <div class="text-center max-w-sm">
                    <div class="w-20 h-20 bg-primary-50 border border-primary-100 rounded-3xl flex items-center justify-center mx-auto mb-6 shadow-inner">
                        <svg class="w-10 h-10 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                  d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </div>
                    <p class="text-gray-900 font-black text-lg">No Role Selected</p>
                    <p class="text-gray-500 text-sm mt-2 font-medium">Select a role from the list to view or edit its permissions, or create a new role to assign specific access levels.</p>
                </div>
            </div>
        @endif

    </div>
</div>
