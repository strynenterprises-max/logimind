<nav class="flex flex-1 flex-col" aria-label="Sidebar">
    <div class="space-y-4">
        
        <!-- SECTION: MAIN -->
        <div>
            <p class="px-2 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Main</p>
            <ul role="list" class="space-y-0.5">
                
                @if(auth()->user()?->is_super_admin)
                    <!-- SuperAdmin Overview -->
                    <li>
                        <a 
                            href="{{ route('superadmin.dashboard') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('superadmin.dashboard') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-gauge-high text-xs w-4 text-center {{ request()->routeIs('superadmin.dashboard') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Overview</span>
                            </div>
                            @if(request()->routeIs('superadmin.dashboard'))
                                <i class="fa-solid fa-circle-check text-[11px] text-emerald-600"></i>
                            @endif
                        </a>
                    </li>

                    <!-- Carrier Workspaces / Tenants -->
                    <li>
                        <a 
                            href="{{ route('superadmin.organizations.index') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('superadmin.organizations.*') || request()->routeIs('admin.organizations.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-building-flag text-xs w-4 text-center {{ request()->routeIs('superadmin.organizations.*') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Workspaces</span>
                            </div>
                        </a>
                    </li>

                    <!-- Platform Analytics -->
                    <li>
                        <a 
                            href="{{ route('reports.executive') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('reports.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-chart-line text-xs w-4 text-center {{ request()->routeIs('reports.*') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Analytics</span>
                            </div>
                        </a>
                    </li>

                    <!-- Dispatch Board -->
                    <li>
                        <a 
                            href="{{ route('dispatch.board') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('dispatch.board') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-truck-fast text-xs w-4 text-center {{ request()->routeIs('dispatch.board') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Dispatches</span>
                            </div>
                        </a>
                    </li>

                    <!-- AI Autonomous Center -->
                    <li>
                        <a 
                            href="{{ route('ai.command_center') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('ai.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-brain text-xs w-4 text-center {{ request()->routeIs('ai.*') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>AI Operations</span>
                            </div>
                        </a>
                    </li>

                    <!-- Load Management -->
                    <li>
                        <a 
                            href="{{ route('loads.index') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('loads.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-truck text-xs w-4 text-center {{ request()->routeIs('loads.*') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Loads &amp; TMS</span>
                            </div>
                        </a>
                    </li>

                    <!-- Fleet Assets & Telemetry -->
                    <li>
                        <a 
                            href="{{ route('fleet.index') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('fleet.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-truck-ramp-box text-xs w-4 text-center {{ request()->routeIs('fleet.*') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Fleet &amp; Units</span>
                            </div>
                        </a>
                    </li>

                    <!-- Live Tracking Map -->
                    <li>
                        <a 
                            href="{{ route('dispatch.map') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('dispatch.map') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-location-dot text-xs w-4 text-center {{ request()->routeIs('dispatch.map') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Live Tracking</span>
                            </div>
                        </a>
                    </li>

                    <!-- Invoicing & Billing -->
                    <li>
                        <a 
                            href="{{ route('invoices.index') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('invoices.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-file-invoice-dollar text-xs w-4 text-center {{ request()->routeIs('invoices.*') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Invoicing &amp; Billing</span>
                            </div>
                        </a>
                    </li>

                    <!-- Driver Payroll -->
                    <li>
                        <a 
                            href="{{ route('payroll.index') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('payroll.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-dollar-sign text-xs w-4 text-center {{ request()->routeIs('payroll.*') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Driver Payroll</span>
                            </div>
                        </a>
                    </li>

                    <!-- Automation Rules -->
                    <li>
                        <a 
                            href="{{ route('superadmin.automation.index') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('superadmin.automation.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-bolt text-xs w-4 text-center {{ request()->routeIs('superadmin.automation.*') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Automation Rules</span>
                            </div>
                        </a>
                    </li>

                @else
                    <!-- Carrier Tenant Main Menu -->
                    <li>
                        <a 
                            href="{{ route('dashboard') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('dashboard') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-gauge-high text-xs w-4 text-center {{ request()->routeIs('dashboard') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Overview</span>
                            </div>
                        </a>
                    </li>

                    @canPermission('dispatch.board.view')
                        <li>
                            <a 
                                href="{{ route('dispatch.board') }}" 
                                class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('dispatch.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                            >
                                <div class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-truck-fast text-xs w-4 text-center text-slate-400 group-hover:text-slate-600"></i>
                                    <span>Dispatch Board</span>
                                </div>
                            </a>
                        </li>
                    @endcanPermission

                    @canPermission('loads.load.view')
                        <li>
                            <a 
                                href="{{ route('loads.index') }}" 
                                class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('loads.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                            >
                                <div class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-truck text-xs w-4 text-center text-slate-400 group-hover:text-slate-600"></i>
                                    <span>Load Board</span>
                                </div>
                            </a>
                        </li>
                    @endcanPermission

                    @canPermission('fleet.truck.view')
                        <li>
                            <a 
                                href="{{ route('fleet.index') }}" 
                                class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('fleet.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                            >
                                <div class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-truck-ramp-box text-xs w-4 text-center text-slate-400 group-hover:text-slate-600"></i>
                                    <span>Fleet Assets</span>
                                </div>
                            </a>
                        </li>
                    @endcanPermission

                    @canPermission('invoices.invoice.view')
                        <li>
                            <a 
                                href="{{ route('invoices.index') }}" 
                                class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('invoices.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                            >
                                <div class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-file-invoice-dollar text-xs w-4 text-center text-slate-400 group-hover:text-slate-600"></i>
                                    <span>Invoicing</span>
                                </div>
                            </a>
                        </li>
                    @endcanPermission
                @endif

            </ul>
        </div>

        <!-- SECTION: MANAGE -->
        <div>
            <p class="px-2 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Manage</p>
            <ul role="list" class="space-y-0.5">
                
                @if(auth()->user()?->is_super_admin)
                    <!-- Users & Staff -->
                    <li>
                        <a 
                            href="{{ route('superadmin.users.index') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('superadmin.users.*') || request()->routeIs('admin.users.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-users-gear text-xs w-4 text-center {{ request()->routeIs('superadmin.users.*') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Users &amp; Staff</span>
                            </div>
                        </a>
                    </li>

                    <!-- Roles & RBAC Matrix -->
                    <li>
                        <a 
                            href="{{ route('superadmin.roles.index') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('superadmin.roles.*') || request()->routeIs('admin.roles.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-shield-halved text-xs w-4 text-center {{ request()->routeIs('superadmin.roles.*') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Roles &amp; RBAC</span>
                            </div>
                        </a>
                    </li>

                    <!-- Enterprise SSO -->
                    <li>
                        <a 
                            href="{{ route('superadmin.sso.index') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('superadmin.sso.*') || request()->routeIs('admin.sso.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-key text-xs w-4 text-center {{ request()->routeIs('superadmin.sso.*') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Enterprise SSO</span>
                            </div>
                        </a>
                    </li>

                    <!-- Drivers Management -->
                    <li>
                        <a 
                            href="{{ route('drivers.index') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('drivers.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-id-card text-xs w-4 text-center {{ request()->routeIs('drivers.*') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Drivers</span>
                            </div>
                        </a>
                    </li>

                    <!-- Safety & Compliance -->
                    <li>
                        <a 
                            href="{{ route('safety.index') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('safety.index') || request()->routeIs('safety.incidents.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-hard-hat text-xs w-4 text-center {{ request()->routeIs('safety.index') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Safety &amp; Incidents</span>
                            </div>
                        </a>
                    </li>

                    <!-- DVIR Defect Logs -->
                    <li>
                        <a 
                            href="{{ route('safety.dvir.index') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('safety.dvir.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-clipboard-check text-xs w-4 text-center {{ request()->routeIs('safety.dvir.*') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>DVIR Inspections</span>
                            </div>
                        </a>
                    </li>

                    <!-- Exceptions & Delays -->
                    <li>
                        <a 
                            href="{{ route('dispatch.exceptions.index') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('dispatch.exceptions.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-triangle-exclamation text-xs w-4 text-center {{ request()->routeIs('dispatch.exceptions.*') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Transit Errors</span>
                            </div>
                        </a>
                    </li>

                    <!-- EDI Gateway -->
                    <li>
                        <a 
                            href="{{ route('edi.partners.index') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('edi.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-network-wired text-xs w-4 text-center {{ request()->routeIs('edi.*') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>EDI Gateway</span>
                            </div>
                        </a>
                    </li>

                    <!-- Webhooks & Integrations -->
                    <li>
                        <a 
                            href="{{ route('integrations.webhooks.index') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('integrations.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-code-merge text-xs w-4 text-center {{ request()->routeIs('integrations.*') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Webhooks &amp; ELD</span>
                            </div>
                        </a>
                    </li>

                    <!-- Platform Settings -->
                    <li>
                        <a 
                            href="{{ route('settings.index') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('settings.index') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-gear text-xs w-4 text-center {{ request()->routeIs('settings.index') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Settings</span>
                            </div>
                        </a>
                    </li>

                    <!-- Platform Audit Ledger -->
                    <li>
                        <a 
                            href="{{ route('superadmin.audit_logs') }}" 
                            class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('superadmin.audit_logs') || request()->routeIs('settings.audit_logs') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                        >
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-file-shield text-xs w-4 text-center {{ request()->routeIs('superadmin.audit_logs') ? 'text-[#F28C28]' : 'text-slate-400 group-hover:text-slate-600' }}"></i>
                                <span>Audit Logs</span>
                            </div>
                        </a>
                    </li>

                @else
                    <!-- Tenant Management Links -->
                    @canPermission('drivers.driver.view')
                        <li>
                            <a 
                                href="{{ route('drivers.index') }}" 
                                class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('drivers.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                            >
                                <div class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-id-card text-xs w-4 text-center text-slate-400 group-hover:text-slate-600"></i>
                                    <span>Drivers</span>
                                </div>
                            </a>
                        </li>
                    @endcanPermission

                    @canPermission('safety.incident.view')
                        <li>
                            <a 
                                href="{{ route('safety.index') }}" 
                                class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('safety.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                            >
                                <div class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-shield-halved text-xs w-4 text-center text-slate-400 group-hover:text-slate-600"></i>
                                    <span>Safety &amp; Compliance</span>
                                </div>
                            </a>
                        </li>
                    @endcanPermission

                    @canPermission('users.user.view')
                        <li>
                            <a 
                                href="{{ route('admin.users.index') }}" 
                                class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('admin.users.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                            >
                                <div class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-users text-xs w-4 text-center text-slate-400 group-hover:text-slate-600"></i>
                                    <span>Users &amp; Staff</span>
                                </div>
                            </a>
                        </li>
                    @endcanPermission

                    @canPermission('roles.role.view')
                        <li>
                            <a 
                                href="{{ route('admin.roles.index') }}" 
                                class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('admin.roles.*') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                            >
                                <div class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-shield-cat text-xs w-4 text-center text-slate-400 group-hover:text-slate-600"></i>
                                    <span>Roles &amp; Permissions</span>
                                </div>
                            </a>
                        </li>
                    @endcanPermission

                    @canPermission('settings.organization.view')
                        <li>
                            <a 
                                href="{{ route('settings.index') }}" 
                                class="group flex items-center justify-between rounded-xl px-2.5 py-2 text-xs font-medium transition {{ request()->routeIs('settings.index') ? 'bg-slate-100 text-[#101C2C] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                            >
                                <div class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-gear text-xs w-4 text-center text-slate-400 group-hover:text-slate-600"></i>
                                    <span>Settings</span>
                                </div>
                            </a>
                        </li>
                    @endcanPermission
                @endif

            </ul>
        </div>

    </div>
</nav>
