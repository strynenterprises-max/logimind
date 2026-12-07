<x-app-layout>
    <div class="space-y-6" x-data="{ createRoleModalOpen: false }">
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">19 Default System Roles & RBAC Catalogue (ROL-01)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Standard TMS permission matrix. Roles bundle granular permissions formatted as <code>module.resource.action</code>. Evaluated server-side with Deny Wins.
                </p>
            </div>
            @canPermission('roles.role.create')
                <div class="mt-4 sm:mt-0">
                    <button 
                        type="button" 
                        @click="createRoleModalOpen = true"
                        class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition"
                    >
                        + Create Custom Tenant Role
                    </button>
                </div>
            @endcanPermission
        </div>

        <!-- Roles Grid -->
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            @foreach($roles as $role)
                <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-bold text-slate-900">{{ $role->name }}</h3>
                                @if($role->is_system)
                                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 uppercase">System</span>
                                @else
                                    <span class="inline-flex items-center rounded-md bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-700 uppercase">Custom Tenant</span>
                                @endif
                            </div>
                            @if($role->is_sensitive)
                                <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                    MFA Mandatory
                                </span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-slate-500">{{ $role->description }}</p>

                        <div class="mt-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">
                                Included Permissions ({{ $role->permissions->count() }})
                            </p>
                            <div class="flex flex-wrap gap-1 max-h-24 overflow-y-auto p-1 bg-slate-50 rounded-xl border border-slate-100">
                                @forelse($role->permissions as $permission)
                                    <span class="inline-flex items-center rounded bg-white px-2 py-0.5 text-[10px] font-mono text-slate-700 border border-slate-200 shadow-2xs">
                                        {{ $permission->slug }}
                                    </span>
                                @empty
                                    <span class="text-xs text-slate-400 italic">No permissions assigned</span>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Create Role Modal -->
        <div x-show="createRoleModalOpen" x-cloak class="relative z-50">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="createRoleModalOpen = false"></div>
            <div class="fixed inset-0 z-10 overflow-y-auto p-4 sm:p-6 md:p-20 flex items-center justify-center">
                <div class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-black/5" @click.away="createRoleModalOpen = false">
                    <h2 class="text-lg font-bold text-slate-900">Create Custom Tenant Role</h2>
                    <p class="mt-1 text-xs text-slate-500">Define a custom role scoped strictly to your organization.</p>

                    <form action="{{ route('admin.roles.store') }}" method="POST" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Role Title</label>
                            <input type="text" name="name" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none" placeholder="e.g. Weekend Night Dispatcher">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Description</label>
                            <input type="text" name="description" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none" placeholder="Covers emergency freight weekend calls">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2">Select Permissions</label>
                            <div class="space-y-3 max-h-60 overflow-y-auto border border-slate-200 rounded-xl p-3">
                                @foreach($permissions as $module => $modulePermissions)
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wider text-indigo-700 border-b border-slate-100 pb-1">{{ ucfirst($module) }}</p>
                                        <div class="grid grid-cols-2 gap-1.5 mt-1.5">
                                            @foreach($modulePermissions as $perm)
                                                <label class="flex items-center gap-1.5 text-xs text-slate-700">
                                                    <input type="checkbox" name="permission_ids[]" value="{{ $perm->id }}" class="rounded text-indigo-600">
                                                    <span class="truncate font-mono text-[11px]">{{ $perm->slug }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="mt-6 flex justify-end gap-3">
                            <button type="button" @click="createRoleModalOpen = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
                            <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save Custom Role</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
