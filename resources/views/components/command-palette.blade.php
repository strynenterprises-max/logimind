<div 
    x-data="{
        open: false,
        search: '',
        items: [
            { title: 'Dashboard', url: '{{ route('dashboard') }}', category: 'Navigation', icon: 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6' },
            { title: 'Executive Analytics & KPIs (SCR-170)', url: '{{ route('reports.executive') }}', category: 'Analytics', icon: 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z' },
            { title: 'Automation Rule Builder (SCR-160)', url: '{{ route('admin.automation.index') }}', category: 'Automation', icon: 'M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z' },
            { title: 'Enterprise SSO Providers', url: '{{ route('admin.sso.index') }}', category: 'Administration', icon: 'M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z' },
            { title: 'AI Command Center (SCR-130)', url: '{{ route('ai.command_center') }}', category: 'AI Intelligence', icon: 'M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z' },
            { title: 'Human Review Queue (SCR-131)', url: '{{ route('ai.review_queue') }}', category: 'AI Intelligence', icon: 'M11.35 3.836c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z' },
            { title: 'Voice Telephony Monitor (SCR-140)', url: '{{ route('voice.monitor') }}', category: 'AI Intelligence', icon: 'M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z' },
            @canPermission('dispatch.board.view')
            { title: 'Dispatch Board (SCR-050)', url: '{{ route('dispatch.board') }}', category: 'Dispatch', icon: 'M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z' },
            @endcanPermission
            @canPermission('tracking.location.view')
            { title: 'Fleet Tracking Map (SCR-052)', url: '{{ route('dispatch.map') }}', category: 'Dispatch', icon: 'M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.284a1.125 1.125 0 00-1.006 0L3.623 5.722c-.382.19-.623.58-.623 1.006v11.417c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z' },
            @endcanPermission
            @canPermission('dispatch.board.view')
            { title: 'Exceptions & Delays (SCR-053)', url: '{{ route('dispatch.exceptions.index') }}', category: 'Dispatch', icon: 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z' },
            @endcanPermission
            @canPermission('loads.load.view')
            { title: 'Load Board (SCR-010)', url: '{{ route('loads.index') }}', category: 'Operations', icon: 'M8 18h10M4 18h.01M4 14h16M4 10h16M4 6h16' },
            @endcanPermission
            @canPermission('loads.load.create')
            { title: 'Build New Load (SCR-011)', url: '{{ route('loads.create') }}', category: 'Operations', icon: 'M12 4v16m8-8H4' },
            @endcanPermission
            @canPermission('customers.customer.view')
            { title: 'Customer Directory (SCR-020)', url: '{{ route('customers.index') }}', category: 'Operations', icon: 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4' },
            @endcanPermission
            @canPermission('drivers.driver.view')
            { title: 'Drivers & Safety (SCR-030)', url: '{{ route('drivers.index') }}', category: 'Operations', icon: 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z' },
            @endcanPermission
            @canPermission('fleet.truck.view')
            { title: 'Fleet Asset Register (SCR-040)', url: '{{ route('fleet.index') }}', category: 'Operations', icon: 'M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0' },
            @endcanPermission
            @canPermission('invoices.invoice.view')
            { title: 'Invoicing Dashboard (SCR-060)', url: '{{ route('invoices.index') }}', category: 'Accounting', icon: 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z' },
            @endcanPermission
            @canPermission('documents.pod.verify')
            { title: 'POD Review Queue (SCR-063)', url: '{{ route('billing.pod_review') }}', category: 'Accounting', icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z' },
            @endcanPermission
            @canPermission('payments.payment.view')
            { title: 'Payments & Cash Allocation (SCR-062)', url: '{{ route('payments.index') }}', category: 'Accounting', icon: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z' },
            @endcanPermission
            @canPermission('payroll.settlement.view')
            { title: 'Driver Payroll Workbench (SCR-070)', url: '{{ route('payroll.index') }}', category: 'Payroll', icon: 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z' },
            @endcanPermission
            @canPermission('fleet.maintenance.manage')
            { title: 'Work Order Management (SCR-081)', url: '{{ route('maintenance.work_orders.index') }}', category: 'Maintenance', icon: 'M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 9.75v1.414l5.12 5.12' },
            { title: 'PM Maintenance Schedules (SCR-080)', url: '{{ route('maintenance.schedules.index') }}', category: 'Maintenance', icon: 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5' },
            @endcanPermission
            @canPermission('safety.incident.view')
            { title: 'Safety Command Center (SCR-082)', url: '{{ route('safety.index') }}', category: 'Safety', icon: 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z' },
            { title: 'DVIR Inspection Logs (INS-01)', url: '{{ route('safety.dvir.index') }}', category: 'Safety', icon: 'M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08' },
            { title: 'Drug & Alcohol Testing Register', url: '{{ route('safety.drug_tests.index') }}', category: 'Safety', icon: 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25' },
            @endcanPermission
            { title: 'Driver Mobile PWA (SCR-100)', url: '{{ route('driver.app') }}', category: 'Mobile & Portals', icon: 'M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3' },
            { title: 'Partner Portal Gateway', url: '{{ route('portal.login') }}', category: 'Mobile & Portals', icon: 'M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25' },
            { title: 'EDI Transaction Gateway (SCR-121)', url: '{{ route('edi.transactions.index') }}', category: 'Integrations', icon: 'M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5' },
            { title: 'EDI Trading Partners (SCR-120)', url: '{{ route('edi.partners.index') }}', category: 'Integrations', icon: 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4' },
            { title: 'Webhooks & ELD Telematics (INT-01)', url: '{{ route('integrations.webhooks.index') }}', category: 'Integrations', icon: 'M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244' },
            @canPermission('users.user.view')
            { title: 'User Management', url: '{{ route('admin.users.index') }}', category: 'Administration', icon: 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z' },
            @endcanPermission
            @canPermission('roles.role.view')
            { title: 'Roles & Permissions', url: '{{ route('admin.roles.index') }}', category: 'Administration', icon: 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z' },
            @endcanPermission
            @canPermission('settings.organization.view')
            { title: 'Organization Settings', url: '{{ route('settings.index') }}', category: 'Configuration', icon: 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z' },
            @endcanPermission
            @canPermission('audit.log.view')
            { title: 'Audit Trail Inspector', url: '{{ route('settings.audit_logs') }}', category: 'Compliance', icon: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01' },
            @endcanPermission
            @if(auth()->user()?->is_super_admin)
            { title: 'Provision Organizations', url: '{{ route('admin.organizations.index') }}', category: 'Platform Admin', icon: 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4' }
            @endif
        ],
        filteredItems() {
            if (!this.search) return this.items;
            return this.items.filter(i => i.title.toLowerCase().includes(this.search.toLowerCase()) || i.category.toLowerCase().includes(this.search.toLowerCase()));
        }
    }"
    @keydown.window.prevent.cmd.k="open = true"
    @keydown.window.prevent.ctrl.k="open = true"
    @keydown.escape="open = false"
    class="relative z-50"
>
    <div 
        x-show="open" 
        x-cloak 
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"
        @click="open = false"
    ></div>

    <div 
        x-show="open" 
        x-cloak 
        class="fixed inset-0 z-10 overflow-y-auto p-4 sm:p-6 md:p-20"
    >
        <div 
            class="mx-auto max-w-xl transform divide-y divide-slate-100 rounded-2xl bg-white shadow-2xl ring-1 ring-black/5 transition-all"
            @click.away="open = false"
        >
            <div class="relative">
                <svg class="pointer-events-none absolute left-4 top-3.5 h-5 w-5 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" />
                </svg>
                <input 
                    type="text" 
                    x-model="search"
                    class="h-12 w-full border-0 bg-transparent pl-11 pr-4 text-slate-900 placeholder:text-slate-400 focus:ring-0 sm:text-sm outline-none" 
                    placeholder="Search commands, screens, or press Esc to close..." 
                    x-ref="searchInput"
                    x-init="$watch('open', value => { if(value) $nextTick(() => $refs.searchInput.focus()) })"
                >
            </div>

            <ul class="max-h-80 scroll-py-2 divide-y divide-slate-100 overflow-y-auto p-2 text-sm text-slate-700" x-show="filteredItems().length > 0">
                <template x-for="item in filteredItems()" :key="item.title">
                    <li>
                        <a :href="item.url" class="flex select-none items-center rounded-lg px-3 py-2.5 hover:bg-canvas hover:text-ink transition">
                            <svg class="h-5 w-5 flex-none text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon" />
                            </svg>
                            <span class="ml-3 flex-auto font-medium" x-text="item.title"></span>
                            <span class="ml-3 flex-none text-xs font-semibold uppercase tracking-wider text-slate-400" x-text="item.category"></span>
                        </a>
                    </li>
                </template>
            </ul>

            <div x-show="filteredItems().length === 0" class="p-6 text-center text-sm text-slate-500">
                No matching navigation targets found.
            </div>

            <div class="flex items-center justify-between bg-slate-50 px-4 py-2.5 text-xs text-slate-500 rounded-b-2xl">
                <span>Navigate with mouse or Tab</span>
                <kbd class="rounded border border-slate-200 bg-white px-1.5 py-0.5 font-semibold text-slate-600 shadow-sm">Esc</kbd>
            </div>
        </div>
    </div>
</div>
