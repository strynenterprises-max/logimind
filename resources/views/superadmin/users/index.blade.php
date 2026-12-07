<x-app-layout>
    @php
        $indexRoute = route("{$routePrefix}.users.index");
        $storeRoute = route("{$routePrefix}.users.store");
        $updateBaseUrl = $routePrefix === 'superadmin' ? '/superadmin/users/' : '/admin/users/';
    @endphp

    <div class="space-y-6" x-data="{
        createUserModalOpen: false,
        editUserModalOpen: false,
        selectedUser: null,
        editForm: {
            id: '',
            organization_id: '',
            first_name: '',
            last_name: '',
            email: '',
            phone: '',
            status: 'active',
            role_ids: []
        },

        openEditModal(user) {
            this.selectedUser = user;
            this.editForm = {
                id: user.id,
                organization_id: user.organization_id || '',
                first_name: user.first_name || '',
                last_name: user.last_name || '',
                email: user.email || '',
                phone: user.phone || '',
                status: user.status || 'active',
                role_ids: (user.roles || []).map(r => String(r.id))
            };
            this.editUserModalOpen = true;
        }
    }">
        <!-- Enterprise Dark Header Banner -->
        <div class="relative overflow-hidden rounded-2xl bg-[#101C2C] p-6 lg:p-8 text-white shadow-xl border border-slate-800">
            <!-- Background Decorative Glow -->
            <div class="absolute -right-20 -top-20 h-72 w-72 rounded-full bg-indigo-500/10 blur-3xl pointer-events-none"></div>
            <div class="absolute right-1/4 -bottom-24 h-64 w-64 rounded-full bg-[#F28C28]/10 blur-3xl pointer-events-none"></div>

            <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <!-- Breadcrumbs & Status -->
                    <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400 mb-2">
                        <span>{{ $isSuperAdmin ? 'Platform Administration' : 'Organization Administration' }}</span>
                        <span class="text-slate-600">/</span>
                        <span class="text-slate-200">Identity &amp; Access Management</span>
                        <span class="ml-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/30 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            RBAC &amp; MFA ENFORCED
                        </span>
                    </div>

                    <h1 class="text-2xl lg:text-3xl font-black tracking-tight text-white flex items-center gap-3">
                        <i class="fa-solid fa-users-gear text-[#F28C28]"></i>
                        Enterprise User &amp; Identity Directory
                    </h1>
                    <p class="mt-2 text-sm text-slate-300 max-w-2xl leading-relaxed">
                        Manage platform operators and carrier staff, assign roles from the 19-role RBAC catalogue, enforce sensitive-role MFA policies, and audit account access.
                    </p>
                </div>

                <!-- Action Controls & Tenant Switcher -->
                <div class="flex flex-wrap items-center gap-3">
                    @if($isSuperAdmin && $organizations->count() > 0)
                        <form method="GET" action="{{ $indexRoute }}" class="flex items-center gap-2">
                            <label for="user_org_select" class="text-xs text-slate-300 font-semibold whitespace-nowrap">Carrier Scope:</label>
                            <select id="user_org_select" name="organization_id" onchange="this.form.submit()" class="rounded-xl bg-slate-900/90 border border-slate-700 text-xs text-white px-3 py-2 focus:ring-2 focus:ring-[#F28C28] focus:border-transparent">
                                <option value="">Platform Wide (All Users)</option>
                                @foreach($organizations as $org)
                                    <option value="{{ $org->id }}" {{ $selectedOrgId == $org->id ? 'selected' : '' }}>
                                        {{ $org->name }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif

                    <a href="{{ $indexRoute . '?' . http_build_query(array_merge(request()->query(), ['export' => 'csv'])) }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700 px-4 py-2.5 text-xs font-bold text-slate-200 shadow-sm transition">
                        <i class="fa-solid fa-file-csv text-emerald-400"></i>
                        <span>Export CSV</span>
                    </a>

                    @if($isSuperAdmin)
                        <a href="{{ route('superadmin.roles.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition">
                            <i class="fa-solid fa-shield-halved text-indigo-400"></i>
                            <span>Roles Matrix</span>
                        </a>
                    @endif

                    @canPermission('users.user.create')
                        <button type="button" @click="createUserModalOpen = true" class="inline-flex items-center gap-2 rounded-xl bg-[#F28C28] hover:bg-[#d9771e] text-white px-5 py-2.5 text-xs font-bold shadow-lg shadow-[#F28C28]/25 transition">
                            <i class="fa-solid fa-user-plus"></i>
                            <span>+ Provision User</span>
                        </button>
                    @endcanPermission
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800 flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-emerald-600"></i>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" @click="$el.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 text-xs font-bold">
                    &times; Dismiss
                </button>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800 shadow-sm space-y-1">
                <div class="font-bold flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
                    <span>Please resolve the following validation errors:</span>
                </div>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Executive KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Total Directory Users -->
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Directory Accounts</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <i class="fa-solid fa-users text-sm"></i>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-black tracking-tight text-slate-900">{{ $metrics['total_users'] }}</span>
                    <span class="text-xs font-medium text-slate-400">total users</span>
                </div>
                <div class="mt-3 flex items-center gap-1.5 text-xs text-emerald-600 font-bold">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    <span>{{ $metrics['active_users'] }} Active Accounts</span>
                </div>
            </div>

            <!-- MFA Adoption Rate -->
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">MFA Enrollment</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <i class="fa-solid fa-key text-sm"></i>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-black tracking-tight text-emerald-600">{{ number_format($metrics['mfa_rate'], 1) }}%</span>
                    <span class="text-xs font-medium text-slate-400">({{ $metrics['mfa_enrolled'] }} enrolled)</span>
                </div>
                <div class="mt-3 w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                    <div class="bg-emerald-500 h-1.5 rounded-full" style="width: {{ min(100, $metrics['mfa_rate']) }}%"></div>
                </div>
            </div>

            <!-- Pending Sensitive-Role MFA -->
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Mandatory MFA Pending</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <i class="fa-solid fa-shield-exclamation text-sm"></i>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-black tracking-tight {{ $metrics['mfa_pending_sensitive'] > 0 ? 'text-amber-600' : 'text-slate-900' }}">{{ $metrics['mfa_pending_sensitive'] }}</span>
                    <span class="text-xs font-medium text-slate-400">sensitive roles</span>
                </div>
                <div class="mt-3 flex items-center gap-1.5 text-xs text-amber-700 font-medium">
                    <i class="fa-solid fa-lock text-[11px]"></i>
                    <span>Privileged accounts awaiting 2FA</span>
                </div>
            </div>

            <!-- Suspended Accounts -->
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Suspended / Locked</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                        <i class="fa-solid fa-user-lock text-sm"></i>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-black tracking-tight {{ $metrics['suspended_users'] > 0 ? 'text-rose-600' : 'text-slate-900' }}">{{ $metrics['suspended_users'] }}</span>
                    <span class="text-xs font-medium text-slate-400">revoked access</span>
                </div>
                <div class="mt-3 flex items-center gap-1.5 text-xs text-slate-500 font-medium">
                    <i class="fa-solid fa-ban text-[11px] text-rose-500"></i>
                    <span>Blocked from portal &amp; API login</span>
                </div>
            </div>
        </div>

        <!-- Search & Filter Toolbar -->
        <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
            <form method="GET" action="{{ $indexRoute }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                @if($isSuperAdmin && $selectedOrgId)
                    <input type="hidden" name="organization_id" value="{{ $selectedOrgId }}">
                @endif

                <div class="lg:col-span-2 relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                        <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs"></i>
                    </div>
                    <input 
                        type="text" 
                        name="search" 
                        value="{{ request('search') }}" 
                        placeholder="Search by name, email, or phone..." 
                        class="w-full pl-9 rounded-xl border-slate-300 text-xs shadow-sm focus:border-[#F28C28] focus:ring-[#F28C28]"
                    >
                </div>

                <div>
                    <select name="role_id" class="w-full rounded-xl border-slate-300 text-xs shadow-sm focus:border-[#F28C28] focus:ring-[#F28C28]">
                        <option value="">All Roles</option>
                        @foreach($roles as $r)
                            <option value="{{ $r->id }}" {{ request('role_id') == $r->id ? 'selected' : '' }}>
                                {{ $r->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <select name="mfa" class="w-full rounded-xl border-slate-300 text-xs shadow-sm focus:border-[#F28C28] focus:ring-[#F28C28]">
                        <option value="">All MFA States</option>
                        <option value="enabled" {{ request('mfa') === 'enabled' ? 'selected' : '' }}>MFA Enrolled</option>
                        <option value="disabled" {{ request('mfa') === 'disabled' ? 'selected' : '' }}>MFA Not Enrolled</option>
                    </select>
                </div>

                <div>
                    <select name="status" class="w-full rounded-xl border-slate-300 text-xs shadow-sm focus:border-[#F28C28] focus:ring-[#F28C28]">
                        <option value="">All Account Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 rounded-xl bg-slate-900 hover:bg-slate-800 text-white py-2 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-filter text-[10px]"></i>
                        <span>Apply</span>
                    </button>
                    @if(request()->hasAny(['search', 'status', 'role_id', 'mfa']))
                        <a href="{{ $indexRoute . ($selectedOrgId ? '?organization_id=' . $selectedOrgId : '') }}" class="rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 px-3 py-2 text-xs font-bold transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Enterprise Users Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50/80 font-bold text-slate-600 uppercase text-[10px] tracking-wider">
                        <tr>
                            <th class="px-5 py-4">User Identity</th>
                            @if($isSuperAdmin)
                                <th class="px-5 py-4">Tenant / Organization</th>
                            @endif
                            <th class="px-5 py-4">Assigned Roles</th>
                            <th class="px-5 py-4">MFA Security</th>
                            <th class="px-5 py-4">Account Status</th>
                            <th class="px-5 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($users as $u)
                            @php
                                $initials = strtoupper(substr($u->first_name ?? $u->name, 0, 1) . substr($u->last_name ?? '', 0, 1));
                                $userPayload = [
                                    'id' => $u->id,
                                    'organization_id' => $u->organization_id,
                                    'first_name' => $u->first_name,
                                    'last_name' => $u->last_name,
                                    'email' => $u->email,
                                    'phone' => $u->phone,
                                    'status' => $u->status,
                                    'roles' => $u->roles->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values(),
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <!-- User Identity -->
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $u->is_super_admin ? 'bg-[#F28C28] text-white' : 'bg-[#101C2C] text-white' }} font-bold text-xs shadow-xs">
                                            {{ $initials ?: 'U' }}
                                        </span>
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <span class="font-bold text-slate-900 text-sm">{{ $u->name }}</span>
                                                @if($u->is_super_admin)
                                                    <span class="inline-flex items-center gap-1 rounded bg-amber-100 border border-amber-300 px-1.5 py-0.5 text-[10px] font-bold text-amber-900">
                                                        <i class="fa-solid fa-crown text-[9px] text-[#F28C28]"></i>
                                                        HOST ADMIN
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="text-xs text-slate-500 font-mono">{{ $u->email }}</div>
                                            @if($u->phone)
                                                <div class="text-[11px] text-slate-400">{{ $u->phone }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <!-- Tenant / Organization -->
                                @if($isSuperAdmin)
                                    <td class="px-5 py-4">
                                        @if($u->organization)
                                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-800">
                                                <i class="fa-solid fa-building text-[10px] text-slate-400"></i>
                                                {{ $u->organization->name }}
                                            </span>
                                        @elseif($u->is_super_admin)
                                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#101C2C] px-2.5 py-1 text-xs font-bold text-white">
                                                <i class="fa-solid fa-server text-[10px] text-[#F28C28]"></i>
                                                Platform Host
                                            </span>
                                        @else
                                            <span class="text-slate-400 italic">Unassigned</span>
                                        @endif
                                    </td>
                                @endif

                                <!-- Assigned Roles -->
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap gap-1.5">
                                        @forelse($u->roles as $role)
                                            <span class="inline-flex items-center gap-1 rounded-md {{ $role->is_sensitive ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-indigo-50 text-indigo-700 border-indigo-200' }} border px-2 py-0.5 text-[11px] font-semibold">
                                                @if($role->is_sensitive)
                                                    <i class="fa-solid fa-shield-halved text-[9px] text-amber-600"></i>
                                                @endif
                                                {{ $role->name }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-slate-400 italic">No roles assigned</span>
                                        @endforelse
                                    </div>
                                </td>

                                <!-- MFA Status -->
                                <td class="px-5 py-4">
                                    @if($u->mfa_enabled)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-1 text-xs font-bold text-emerald-700">
                                            <i class="fa-solid fa-shield-check text-[10px]"></i>
                                            Enrolled
                                        </span>
                                    @elseif($u->requiresMfa())
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 border border-amber-200 px-2.5 py-1 text-xs font-bold text-amber-700">
                                            <i class="fa-solid fa-clock text-[10px]"></i>
                                            Mandatory (Pending)
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400 font-medium">Optional</span>
                                    @endif
                                </td>

                                <!-- Account Status -->
                                <td class="px-5 py-4">
                                    @php
                                        $statusBadge = match($u->status) {
                                            'active' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'suspended' => 'bg-rose-50 text-rose-700 border-rose-200',
                                            default => 'bg-amber-50 text-amber-700 border-amber-200',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-bold capitalize {{ $statusBadge }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $u->status === 'active' ? 'bg-emerald-500' : ($u->status === 'suspended' ? 'bg-rose-500' : 'bg-amber-500') }}"></span>
                                        {{ $u->status }}
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td class="px-5 py-4 text-right">
                                    @canPermission('users.user.edit')
                                        <div class="inline-flex items-center gap-1.5">
                                            <button 
                                                type="button" 
                                                @click="openEditModal(@js($userPayload))"
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-[#101C2C] hover:bg-slate-800 text-white px-3 py-1.5 text-xs font-bold shadow-xs transition"
                                            >
                                                <i class="fa-solid fa-pen-to-square text-[#F28C28]"></i>
                                                <span>Manage</span>
                                            </button>

                                            @if($u->id !== auth()->id())
                                                <form action="{{ $updateBaseUrl . $u->id }}" method="POST" class="inline">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="status" value="{{ $u->status === 'active' ? 'suspended' : 'active' }}">
                                                    <button 
                                                        type="submit"
                                                        title="{{ $u->status === 'active' ? 'Suspend User' : 'Reactivate User' }}"
                                                        class="rounded-lg border px-2.5 py-1.5 text-xs font-bold transition {{ $u->status === 'active' ? 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}"
                                                    >
                                                        <i class="fa-solid {{ $u->status === 'active' ? 'fa-user-slash' : 'fa-user-check' }}"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @endcanPermission
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isSuperAdmin ? 6 : 5 }}" class="px-6 py-16 text-center text-slate-400">
                                    <div class="max-w-sm mx-auto space-y-3">
                                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mx-auto">
                                            <i class="fa-solid fa-users-slash text-2xl"></i>
                                        </div>
                                        <h3 class="text-sm font-bold text-slate-900">No users found</h3>
                                        <p class="text-xs text-slate-500">No user accounts match your current search or filter parameters.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($users->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $users->links() }}
                </div>
            @endif
        </div>

        <!-- Provision User Modal -->
        <div x-show="createUserModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl overflow-hidden" @click.away="createUserModalOpen = false">
                <div class="bg-[#101C2C] p-5 text-white flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#F28C28] text-white font-bold text-sm">
                            <i class="fa-solid fa-user-plus"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-bold">Provision New User Account</h2>
                            <p class="text-xs text-slate-300">Create a staff or operator account with RBAC roles.</p>
                        </div>
                    </div>
                    <button type="button" @click="createUserModalOpen = false" class="text-slate-400 hover:text-white text-lg font-bold">&times;</button>
                </div>

                <form action="{{ $storeRoute }}" method="POST" class="p-6 space-y-4 text-xs">
                    @csrf

                    @if($isSuperAdmin && $organizations->count() > 0)
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Carrier Organization</label>
                            <select name="organization_id" class="w-full rounded-xl border-slate-300 text-xs focus:ring-[#F28C28] focus:border-[#F28C28]">
                                <option value="">Platform Host (No Tenant)</option>
                                @foreach($organizations as $org)
                                    <option value="{{ $org->id }}" {{ $selectedOrgId == $org->id ? 'selected' : '' }}>
                                        {{ $org->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">First Name *</label>
                            <input type="text" name="first_name" required class="w-full rounded-xl border-slate-300 text-xs focus:ring-[#F28C28] focus:border-[#F28C28]">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Last Name *</label>
                            <input type="text" name="last_name" required class="w-full rounded-xl border-slate-300 text-xs focus:ring-[#F28C28] focus:border-[#F28C28]">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Email Address *</label>
                            <input type="email" name="email" required class="w-full rounded-xl border-slate-300 text-xs focus:ring-[#F28C28] focus:border-[#F28C28]">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Phone Number</label>
                            <input type="text" name="phone" placeholder="+1 (555) 010-2000" class="w-full rounded-xl border-slate-300 text-xs focus:ring-[#F28C28] focus:border-[#F28C28]">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Initial Password (Optional)</label>
                        <input type="password" name="password" minlength="8" placeholder="Leave blank to auto-generate secure password" class="w-full rounded-xl border-slate-300 text-xs focus:ring-[#F28C28] focus:border-[#F28C28]">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">Assign Roles *</label>
                        <div class="space-y-1.5 max-h-44 overflow-y-auto border border-slate-200 rounded-xl p-3 bg-slate-50/60">
                            @foreach($roles as $role)
                                <label class="flex items-center justify-between gap-2 text-xs text-slate-700 py-1 px-2 rounded-lg hover:bg-white transition cursor-pointer">
                                    <span class="flex items-center gap-2">
                                        <input type="checkbox" name="role_ids[]" value="{{ $role->id }}" class="rounded text-[#F28C28] focus:ring-[#F28C28]">
                                        <span class="font-semibold">{{ $role->name }}</span>
                                    </span>
                                    @if($role->is_sensitive)
                                        <span class="text-[10px] text-amber-700 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded font-bold">MFA Enforced</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="createUserModalOpen = false" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">Cancel</button>
                        <button type="submit" class="rounded-xl bg-[#F28C28] hover:bg-[#d9771e] px-5 py-2 text-xs font-bold text-white shadow-md transition">Provision User</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit User & Roles Modal -->
        <div x-show="editUserModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl overflow-hidden" @click.away="editUserModalOpen = false">
                <div class="bg-[#101C2C] p-5 text-white flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-white font-bold text-sm">
                            <i class="fa-solid fa-user-shield"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-bold">Manage User Identity &amp; Roles</h2>
                            <p class="text-xs text-slate-300 font-mono" x-text="editForm.email"></p>
                        </div>
                    </div>
                    <button type="button" @click="editUserModalOpen = false" class="text-slate-400 hover:text-white text-lg font-bold">&times;</button>
                </div>

                <form :action="'{{ $updateBaseUrl }}' + editForm.id" method="POST" class="p-6 space-y-4 text-xs">
                    @csrf
                    @method('PUT')

                    @if($isSuperAdmin && $organizations->count() > 0)
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Carrier Organization</label>
                            <select name="organization_id" x-model="editForm.organization_id" class="w-full rounded-xl border-slate-300 text-xs focus:ring-[#F28C28] focus:border-[#F28C28]">
                                <option value="">Platform Host (No Tenant)</option>
                                @foreach($organizations as $org)
                                    <option value="{{ $org->id }}">{{ $org->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">First Name *</label>
                            <input type="text" name="first_name" x-model="editForm.first_name" required class="w-full rounded-xl border-slate-300 text-xs focus:ring-[#F28C28] focus:border-[#F28C28]">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Last Name *</label>
                            <input type="text" name="last_name" x-model="editForm.last_name" required class="w-full rounded-xl border-slate-300 text-xs focus:ring-[#F28C28] focus:border-[#F28C28]">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Phone</label>
                            <input type="text" name="phone" x-model="editForm.phone" class="w-full rounded-xl border-slate-300 text-xs focus:ring-[#F28C28] focus:border-[#F28C28]">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Account Status</label>
                            <select name="status" x-model="editForm.status" class="w-full rounded-xl border-slate-300 text-xs focus:ring-[#F28C28] focus:border-[#F28C28]">
                                <option value="active">Active</option>
                                <option value="suspended">Suspended</option>
                                <option value="pending">Pending</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">Assigned Roles</label>
                        <div class="space-y-1.5 max-h-44 overflow-y-auto border border-slate-200 rounded-xl p-3 bg-slate-50/60">
                            @foreach($roles as $role)
                                <label class="flex items-center justify-between gap-2 text-xs text-slate-700 py-1 px-2 rounded-lg hover:bg-white transition cursor-pointer">
                                    <span class="flex items-center gap-2">
                                        <input type="checkbox" name="role_ids[]" value="{{ $role->id }}" x-model="editForm.role_ids" class="rounded text-[#F28C28] focus:ring-[#F28C28]">
                                        <span class="font-semibold">{{ $role->name }}</span>
                                    </span>
                                    @if($role->is_sensitive)
                                        <span class="text-[10px] text-amber-700 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded font-bold">MFA Enforced</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="editUserModalOpen = false" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">Cancel</button>
                        <button type="submit" class="rounded-xl bg-[#101C2C] hover:bg-slate-800 px-5 py-2 text-xs font-bold text-white shadow-md transition">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>