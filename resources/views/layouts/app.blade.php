<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ? $title.' · Logimind' : 'Logimind TMS' }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|source-serif-4:400,500,600,italic" rel="stylesheet" />

    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-[#F5F6F8] font-sans antialiased text-slate-900" x-data="{ mobileMenuOpen: false }">
    <div class="min-h-full flex">
        
        <!-- Dual-Rail Enterprise Desktop Sidebar -->
        <aside class="hidden lg:flex lg:w-[296px] lg:fixed lg:inset-y-0 z-30 shadow-xs">
            
            <!-- Rail 1: Slim Mini-Rail (Far Left) -->
            <div class="w-14 shrink-0 bg-[#FFFFFF] border-r border-slate-200 flex flex-col items-center py-4 justify-between">
                <div class="flex flex-col items-center gap-4">
                    <!-- Brand Monogram -->
                    <a href="{{ auth()->user()?->is_super_admin ? route('superadmin.dashboard') : route('dashboard') }}" class="w-9 h-9 rounded-xl bg-[#101C2C] flex items-center justify-center text-white font-black text-sm shadow-sm transition hover:scale-105" title="Logimind Platform">
                        <span class="text-white">L</span>
                    </a>

                    <!-- Mini Rail Icons -->
                    <nav class="flex flex-col items-center gap-1.5 mt-2">
                        <a 
                            href="{{ auth()->user()?->is_super_admin ? route('superadmin.dashboard') : route('dashboard') }}" 
                            class="w-9 h-9 rounded-lg flex items-center justify-center text-xs transition {{ request()->routeIs('superadmin.dashboard') || request()->routeIs('dashboard') ? 'bg-slate-100 text-[#F28C28]' : 'text-slate-400 hover:text-slate-700 hover:bg-slate-50' }}"
                            title="Overview"
                        >
                            <i class="fa-solid fa-chart-pie"></i>
                        </a>

                        @if(auth()->user()?->is_super_admin)
                            <a 
                                href="{{ route('superadmin.organizations.index') }}" 
                                class="w-9 h-9 rounded-lg flex items-center justify-center text-xs transition {{ request()->routeIs('superadmin.organizations.*') ? 'bg-slate-100 text-[#F28C28]' : 'text-slate-400 hover:text-slate-700 hover:bg-slate-50' }}"
                                title="Carrier Workspaces"
                            >
                                <i class="fa-solid fa-building-flag"></i>
                            </a>
                        @endif

                        <a 
                            href="{{ route('dispatch.board') }}" 
                            class="w-9 h-9 rounded-lg flex items-center justify-center text-xs transition {{ request()->routeIs('dispatch.*') ? 'bg-slate-100 text-[#F28C28]' : 'text-slate-400 hover:text-slate-700 hover:bg-slate-50' }}"
                            title="Dispatch & Operations"
                        >
                            <i class="fa-solid fa-truck-fast"></i>
                        </a>

                        <a 
                            href="{{ auth()->user()?->is_super_admin ? route('superadmin.automation.index') : route('admin.automation.index') }}" 
                            class="w-9 h-9 rounded-lg flex items-center justify-center text-xs transition {{ request()->routeIs('*automation*') ? 'bg-slate-100 text-[#F28C28]' : 'text-slate-400 hover:text-slate-700 hover:bg-slate-50' }}"
                            title="Automation Rules"
                        >
                            <i class="fa-solid fa-bolt"></i>
                        </a>

                        <a 
                            href="{{ route('safety.index') }}" 
                            class="w-9 h-9 rounded-lg flex items-center justify-center text-xs transition {{ request()->routeIs('safety.*') ? 'bg-slate-100 text-[#F28C28]' : 'text-slate-400 hover:text-slate-700 hover:bg-slate-50' }}"
                            title="Safety & Compliance"
                        >
                            <i class="fa-solid fa-shield-halved"></i>
                        </a>

                        <a 
                            href="{{ route('invoices.index') }}" 
                            class="w-9 h-9 rounded-lg flex items-center justify-center text-xs transition {{ request()->routeIs('invoices.*') ? 'bg-slate-100 text-[#F28C28]' : 'text-slate-400 hover:text-slate-700 hover:bg-slate-50' }}"
                            title="Billing & Invoicing"
                        >
                            <i class="fa-solid fa-file-invoice-dollar"></i>
                        </a>

                        <a 
                            href="{{ auth()->user()?->is_super_admin ? route('superadmin.users.index') : route('admin.users.index') }}" 
                            class="w-9 h-9 rounded-lg flex items-center justify-center text-xs transition {{ request()->routeIs('*users*') ? 'bg-slate-100 text-[#F28C28]' : 'text-slate-400 hover:text-slate-700 hover:bg-slate-50' }}"
                            title="Users & RBAC"
                        >
                            <i class="fa-solid fa-users"></i>
                        </a>
                    </nav>
                </div>

                <!-- Mini Rail Bottom (Settings & Sign Out) -->
                <div class="flex flex-col items-center gap-2">
                    <a 
                        href="{{ route('settings.index') }}" 
                        class="w-9 h-9 rounded-lg flex items-center justify-center text-xs text-slate-400 hover:text-slate-700 hover:bg-slate-50 transition" 
                        title="Platform Settings"
                    >
                        <i class="fa-solid fa-gear"></i>
                    </a>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" title="Sign out" class="w-9 h-9 rounded-lg flex items-center justify-center text-xs text-slate-400 hover:text-red-600 hover:bg-red-50 transition">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Rail 2: Primary Nav Pane -->
            <div class="flex-1 flex flex-col min-w-0 bg-[#FFFFFF] border-r border-slate-200">
                
                <!-- Logo & Brand Header with Online Status -->
                <div class="flex h-16 shrink-0 items-center justify-between px-4 border-b border-slate-100">
                    <a href="{{ auth()->user()?->is_super_admin ? route('superadmin.dashboard') : route('dashboard') }}" class="flex items-center gap-2">
                        <span class="text-sm font-extrabold tracking-tight text-[#101C2C]">LOGIMIND</span>
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" title="System Online"></span>
                    </a>
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider bg-slate-100 px-2 py-0.5 rounded-full">
                        {{ auth()->user()?->is_super_admin ? 'SuperAdmin' : 'Carrier' }}
                    </span>
                </div>

                <!-- Action Button (+ Provision Carrier / Add Workspace) -->
                <div class="p-3 border-b border-slate-100">
                    @if(auth()->user()?->is_super_admin)
                        <a 
                            href="{{ route('superadmin.organizations.index') }}" 
                            class="w-full inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 shadow-2xs hover:border-[#F28C28] hover:text-[#F28C28] hover:bg-orange-50/30 transition-all"
                        >
                            <i class="fa-solid fa-plus text-[10px] text-[#F28C28]"></i>
                            <span>Add Workspace</span>
                        </a>
                    @else
                        <a 
                            href="{{ route('loads.index') }}" 
                            class="w-full inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 shadow-2xs hover:border-[#F28C28] hover:text-[#F28C28] transition-all"
                        >
                            <i class="fa-solid fa-plus text-[10px] text-[#F28C28]"></i>
                            <span>New Load</span>
                        </a>
                    @endif
                </div>

                <!-- Scrollable Navigation Tree -->
                <div class="flex flex-1 flex-col overflow-y-auto px-2 py-2">
                    <x-navigation />
                </div>

                <!-- Footer with Online Status & Version -->
                <div class="border-t border-slate-100 px-4 py-3 flex items-center justify-between text-[11px] text-slate-400">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span class="font-medium text-slate-600">Online</span>
                    </div>
                    <span class="font-mono text-slate-400">v2.4 Enterprise</span>
                </div>

            </div>
        </aside>

        <!-- Mobile Drawer -->
        <div
            x-show="mobileMenuOpen"
            x-cloak
            class="relative z-50 lg:hidden"
            role="dialog"
            aria-modal="true"
        >
            <div class="fixed inset-0 bg-[#101C2C]/50 backdrop-blur-xs" @click="mobileMenuOpen = false"></div>
            <aside class="fixed inset-y-0 left-0 flex w-72 flex-col bg-white border-r border-slate-200 shadow-xl">
                <div class="flex h-16 items-center justify-between px-4 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-[#101C2C] text-white flex items-center justify-center text-xs font-bold">LM</div>
                        <span class="text-sm font-extrabold text-[#101C2C]">LOGIMIND</span>
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    </div>
                    <button type="button" class="text-slate-400 hover:text-slate-700 p-1 rounded-md" @click="mobileMenuOpen = false">
                        <i class="fa-solid fa-xmark text-base"></i>
                    </button>
                </div>
                <div class="flex-1 overflow-y-auto px-3 py-3">
                    <x-navigation />
                </div>
            </aside>
        </div>

        <!-- Main Content Column -->
        <div class="lg:pl-[296px] flex min-w-0 flex-1 flex-col">
            
            @if(session()->has('break_glass_session_id'))
                <div class="flex items-center justify-between gap-4 border-b border-amber-300 bg-amber-50 px-4 py-2.5 text-xs text-amber-900 sm:px-6">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
                        <span>
                            <strong>Audited Break-Glass Session:</strong> Operating inside tenant 
                            <u>{{ app()->bound('current_tenant') ? app('current_tenant')->name : 'Scoped Tenant' }}</u>. All actions logged.
                        </span>
                    </div>
                    <form action="{{ route('superadmin.break_glass.terminate') }}" method="POST">
                        @csrf
                        <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-xs font-bold text-white hover:bg-red-700 transition">
                            End Session
                        </button>
                    </form>
                </div>
            @endif

            <!-- Top Header Bar -->
            <header class="sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between gap-x-4 border-b border-slate-200 bg-white/95 px-4 backdrop-blur-md sm:px-6 lg:px-8">
                
                <div class="flex items-center gap-3">
                    <button type="button" class="-m-2.5 p-2.5 text-slate-600 lg:hidden" @click="mobileMenuOpen = true">
                        <span class="sr-only">Open sidebar</span>
                        <i class="fa-solid fa-bars text-base"></i>
                    </button>

                    <!-- Breadcrumbs (Pages / Overview) -->
                    <div class="hidden sm:flex items-center gap-2 text-xs font-medium text-slate-400">
                        <span>Pages</span>
                        <span class="text-slate-300">/</span>
                        <span class="text-slate-800 font-semibold">{{ $breadcrumb ?? 'Overview' }}</span>
                    </div>
                </div>

                <!-- Center Search Input -->
                <div class="flex flex-1 items-center justify-center max-w-md px-2">
                    <button
                        type="button"
                        class="flex w-full items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-1.5 text-xs text-slate-400 transition hover:border-[#F28C28] hover:bg-white"
                        @click="$dispatch('keydown', { key: 'k', ctrlKey: true, preventDefault: () => {} })"
                    >
                        <i class="fa-solid fa-magnifying-glass text-[11px] text-slate-400"></i>
                        <span class="flex-auto text-left">Search anything...</span>
                        <kbd class="hidden rounded-md border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-slate-500 sm:inline-block">Ctrl K</kbd>
                    </button>
                </div>

                <!-- Right Header Elements -->
                <div class="flex items-center gap-3">
                    @if(auth()->user()?->is_super_admin)
                        <a 
                            href="{{ route('superadmin.organizations.index') }}" 
                            class="hidden md:inline-flex items-center gap-1.5 rounded-xl bg-white border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:border-[#F28C28] hover:text-[#F28C28] transition"
                        >
                            <i class="fa-solid fa-plus text-[10px] text-[#F28C28]"></i>
                            <span>Add Workspace</span>
                        </a>
                    @endif

                    <!-- Bell Notifications Interactive Panel -->
                    <div 
                        class="relative" 
                        x-data="{
                            open: false,
                            loading: false,
                            filter: 'all',
                            unreadCount: 0,
                            notifications: [],

                            init() {
                                this.fetchFeed();
                            },
                            toggle() {
                                this.open = !this.open;
                                if (this.open) {
                                    this.fetchFeed();
                                }
                            },
                            fetchFeed() {
                                this.loading = true;
                                fetch('{{ route('notifications.feed') }}', {
                                    headers: { 'Accept': 'application/json' }
                                })
                                .then(r => r.json())
                                .then(data => {
                                    this.notifications = data.notifications || [];
                                    this.unreadCount = data.unread_count || 0;
                                })
                                .catch(() => {})
                                .finally(() => { this.loading = false; });
                            },
                            markAllRead() {
                                fetch('{{ route('notifications.mark_read') }}', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                    }
                                })
                                .then(r => r.json())
                                .then(() => {
                                    this.unreadCount = 0;
                                    this.notifications = this.notifications.map(n => ({ ...n, unread: false }));
                                })
                                .catch(() => {});
                            },
                            get filteredNotifications() {
                                if (this.filter === 'all') return this.notifications;
                                return this.notifications.filter(n => n.category === this.filter);
                            }
                        }"
                        @keydown.escape.window="open = false"
                    >
                        <button 
                            type="button" 
                            @click="toggle()" 
                            class="relative p-2 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition focus:outline-none" 
                            title="Notifications"
                        >
                            <i class="fa-regular fa-bell text-sm"></i>
                            <span 
                                x-show="unreadCount > 0" 
                                x-text="unreadCount > 9 ? '9+' : unreadCount"
                                class="absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-[#F28C28] text-white text-[9px] font-black flex items-center justify-center shadow-xs"
                                x-cloak
                            ></span>
                        </button>

                        <!-- Dropdown Panel -->
                        <div 
                            x-show="open" 
                            @click.away="open = false" 
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                            x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                            class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden z-50"
                            x-cloak
                        >
                            <!-- Panel Header -->
                            <div class="bg-[#101C2C] px-4 py-3 text-white flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-bell text-[#F28C28] text-xs"></i>
                                    <span class="text-xs font-bold tracking-wide">Notifications Center</span>
                                    <span x-show="unreadCount > 0" class="rounded-full bg-[#F28C28] px-2 py-0.5 text-[10px] font-black text-white" x-text="unreadCount + ' new'"></span>
                                </div>
                                <button type="button" @click="markAllRead()" class="text-[11px] font-semibold text-slate-300 hover:text-white transition">
                                    Mark all read
                                </button>
                            </div>

                            <!-- Filter Tabs -->
                            <div class="flex items-center gap-1 px-3 py-2 bg-slate-50 border-b border-slate-200 text-[11px] font-bold">
                                <button type="button" @click="filter = 'all'" :class="filter === 'all' ? 'bg-white text-slate-900 shadow-xs border-slate-200' : 'text-slate-500 border-transparent hover:text-slate-700'" class="px-2.5 py-1 rounded-lg border transition">All</button>
                                <button type="button" @click="filter = 'alerts'" :class="filter === 'alerts' ? 'bg-white text-slate-900 shadow-xs border-slate-200' : 'text-slate-500 border-transparent hover:text-slate-700'" class="px-2.5 py-1 rounded-lg border transition">Alerts</button>
                                <button type="button" @click="filter = 'ai'" :class="filter === 'ai' ? 'bg-white text-slate-900 shadow-xs border-slate-200' : 'text-slate-500 border-transparent hover:text-slate-700'" class="px-2.5 py-1 rounded-lg border transition">AI &amp; OCR</button>
                                <button type="button" @click="filter = 'system'" :class="filter === 'system' ? 'bg-white text-slate-900 shadow-xs border-slate-200' : 'text-slate-500 border-transparent hover:text-slate-700'" class="px-2.5 py-1 rounded-lg border transition">Audit</button>
                            </div>

                            <!-- Notifications List -->
                            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                                <template x-if="loading && notifications.length === 0">
                                    <div class="p-6 text-center text-xs text-slate-400">
                                        <i class="fa-solid fa-circle-notch fa-spin text-[#F28C28] mr-1"></i>
                                        Loading notifications...
                                    </div>
                                </template>

                                <template x-if="!loading && filteredNotifications.length === 0">
                                    <div class="p-8 text-center text-xs text-slate-400 space-y-1.5">
                                        <i class="fa-regular fa-circle-check text-2xl text-emerald-500 block"></i>
                                        <p class="font-bold text-slate-700">You're all caught up</p>
                                        <p class="text-[11px] text-slate-400">No active alerts or notifications in this view.</p>
                                    </div>
                                </template>

                                <template x-for="item in filteredNotifications" :key="item.id">
                                    <a :href="item.url" class="flex items-start gap-3 p-3.5 hover:bg-slate-50 transition" :class="item.unread ? 'bg-amber-50/30' : ''">
                                        <span 
                                            class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-xs"
                                            :class="{
                                                'bg-rose-100 text-rose-600': item.severity === 'danger',
                                                'bg-amber-100 text-amber-700': item.severity === 'warning',
                                                'bg-indigo-100 text-indigo-600': item.severity === 'info',
                                                'bg-slate-100 text-slate-600': item.severity === 'neutral'
                                            }"
                                        >
                                            <i class="fa-solid" :class="item.icon"></i>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center justify-between gap-2">
                                                <p class="text-xs font-bold text-slate-900 truncate" x-text="item.title"></p>
                                                <span x-show="item.unread" class="h-2 w-2 shrink-0 rounded-full bg-[#F28C28]"></span>
                                            </div>
                                            <p class="text-[11px] text-slate-500 mt-0.5 leading-snug" x-text="item.message"></p>
                                            <span class="text-[10px] text-slate-400 font-mono mt-1 block" x-text="item.time"></span>
                                        </div>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- User Profile Avatar Pill -->
                    <div class="flex items-center gap-2 pl-2 border-l border-slate-200">
                        <div class="w-8 h-8 rounded-full bg-[#F28C28] text-white flex items-center justify-center text-xs font-black shadow-2xs">
                            {{ substr(auth()->user()?->first_name ?? (auth()->user()?->is_super_admin ? 'S' : 'U'), 0, 1) }}
                        </div>
                        <div class="hidden sm:block text-left">
                            <p class="text-xs font-bold text-slate-800 leading-none">
                                {{ auth()->user()?->name ?? 'SuperAdmin' }}
                            </p>
                            <p class="text-[10px] text-slate-400 leading-tight mt-0.5">
                                {{ auth()->user()?->is_super_admin ? 'SuperAdmin' : (auth()->user()?->organization?->name ?? 'Carrier') }}
                            </p>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Alerts Banner Area -->
            <div class="px-4 pt-4 sm:px-6 lg:px-8">
                @if(session('success'))
                    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('warning'))
                    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-800 flex items-center gap-2">
                        <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
                        <span>{{ session('warning') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-800">
                        <div class="flex items-center gap-2 font-bold mb-1">
                            <i class="fa-solid fa-circle-xmark text-red-600"></i>
                            <span>Please review the errors below:</span>
                        </div>
                        <ul class="list-disc pl-5 space-y-0.5 font-normal">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <!-- Page Main Content Slot -->
            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                {{ $slot }}
            </main>

        </div>
    </div>

    <!-- Command Palette (Ctrl+K) -->
    <x-command-palette />
</body>
</html>
