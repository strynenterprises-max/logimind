<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Partner Portal - LogiMind TMS' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-slate-800 flex flex-col justify-between">
    <!-- Partner Navigation Bar -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center gap-6">
                    <div class="flex items-center gap-2">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 font-bold text-white text-base shadow-sm">
                            LM
                        </div>
                        <div>
                            <span class="font-bold text-slate-900 tracking-tight text-sm block">LogiMind Partner Portal</span>
                            <span class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider block">Customer &amp; Broker Gateway</span>
                        </div>
                    </div>

                    @if(app()->bound('portal_user'))
                        @php $pUser = app('portal_user'); @endphp
                        <nav class="hidden md:flex space-x-4 text-xs font-semibold">
                            @if($pUser->isShipper())
                                <a href="{{ route('portal.shipper.loads') }}" class="{{ request()->routeIs('portal.shipper.loads*') ? 'text-indigo-600 border-b-2 border-indigo-600' : 'text-slate-600 hover:text-slate-900' }} py-5 transition">
                                    Shipments (SCR-110)
                                </a>
                                <a href="{{ route('portal.shipper.invoices') }}" class="{{ request()->routeIs('portal.shipper.invoices*') ? 'text-indigo-600 border-b-2 border-indigo-600' : 'text-slate-600 hover:text-slate-900' }} py-5 transition">
                                    Billing &amp; Invoices
                                </a>
                            @else
                                <a href="{{ route('portal.broker.loads') }}" class="text-indigo-600 border-b-2 border-indigo-600 py-5 transition">
                                    Broker Freight Board
                                </a>
                            @endif
                        </nav>
                    @endif
                </div>

                <div class="flex items-center gap-3">
                    @if(app()->bound('portal_user'))
                        @php $pUser = app('portal_user'); @endphp
                        <div class="text-right hidden sm:block">
                            <div class="text-xs font-bold text-slate-900">{{ $pUser->full_name }}</div>
                            <div class="text-[11px] text-slate-400">{{ $pUser->customer->name ?? strtoupper($pUser->portal_type) }}</div>
                        </div>

                        <form action="{{ route('portal.logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                Sign Out
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="text-xs text-indigo-600 hover:underline">TMS Staff Login &rarr;</a>
                    @endif
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full">
        {{ $slot }}
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} LogiMind AI-TMS &bull; Multi-Tenant Carrier &amp; Shipper Gateway
    </footer>
</body>
</html>
