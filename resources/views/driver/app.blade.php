<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#0f172a">
    <title>LogiMind Driver PWA (SCR-100)</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-slate-100 flex flex-col justify-between" x-data="driverPwa()">
    <!-- Top Mobile Navigation Header -->
    <header class="bg-slate-800/90 backdrop-blur border-b border-slate-700/60 px-4 py-3 sticky top-0 z-20">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="flex h-3 w-3 rounded-full bg-emerald-500" :class="isOnline ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500'"></span>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-300" x-text="isOnline ? 'Online / GPS Active' : 'Offline / Queued'"></span>
            </div>
            <div class="flex items-center gap-2">
                <span x-show="offlineQueue.length > 0" class="rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/30 px-2 py-0.5 text-[10px] font-bold" x-text="`${offlineQueue.length} Queued`"></span>
                <a href="{{ route('dashboard') }}" class="text-[11px] text-slate-400 hover:text-white underline">TMS Admin</a>
            </div>
        </div>

        <div class="mt-2 flex items-center justify-between">
            <div>
                <h1 class="text-base font-bold text-white leading-tight">{{ $driver->full_name ?? 'Driver Device' }}</h1>
                <p class="text-[11px] text-slate-400 font-mono">
                    {{ $driver && $driver->assignedTruck ? "Unit #{$driver->assignedTruck->unit_number}" : 'No Tractor Assigned' }}
                </p>
            </div>
            <!-- Driver switch dropdown for testing/tablet -->
            <form method="GET" action="{{ route('driver.app') }}" class="text-xs">
                <select name="driver_id" onchange="this.form.submit()" class="rounded-lg bg-slate-700 border-slate-600 text-white text-[11px] py-1 px-2">
                    @foreach($drivers as $d)
                        <option value="{{ $d->id }}" {{ $driver && $driver->id === $d->id ? 'selected' : '' }}>
                            {{ $d->full_name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="flex-1 overflow-y-auto p-4 space-y-4 max-w-lg mx-auto w-full">
        @if(session('success'))
            <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 p-3 text-xs text-emerald-300">
                {{ session('success') }}
            </div>
        @endif

        @if($activeLoad)
            <!-- Active Load Card -->
            <div class="rounded-2xl bg-slate-800 border border-slate-700 p-4 space-y-3 shadow-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Current Freight Load</span>
                        <div class="text-lg font-mono font-bold text-indigo-400">{{ $activeLoad->load_number }}</div>
                    </div>
                    @php
                        $statusClass = match($activeLoad->status) {
                            'assigned', 'planned' => 'bg-cyan-500/20 text-cyan-300 border-cyan-500/30',
                            'dispatched' => 'bg-amber-500/20 text-amber-300 border-amber-500/30',
                            'en_route_to_pickup', 'at_pickup' => 'bg-blue-500/20 text-blue-300 border-blue-500/30',
                            'loaded', 'in_transit' => 'bg-indigo-500/20 text-indigo-300 border-indigo-500/30',
                            'at_delivery' => 'bg-teal-500/20 text-teal-300 border-teal-500/30',
                            'delivered', 'pod_pending' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30',
                            default => 'bg-slate-700 text-slate-300 border-slate-600'
                        };
                    @endphp
                    <span class="rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider border {{ $statusClass }}">
                        {{ str_replace('_', ' ', $activeLoad->status) }}
                    </span>
                </div>

                <div class="text-xs text-slate-300 space-y-1">
                    <div>Customer: <strong class="text-white">{{ $activeLoad->customer->name ?? 'N/A' }}</strong></div>
                    @if($activeLoad->reference_number)
                        <div class="text-slate-400">Ref / PO #: <span class="font-mono text-slate-200">{{ $activeLoad->reference_number }}</span></div>
                    @endif
                    <div class="text-[11px] text-slate-400">
                        Equipment: {{ $activeLoad->equipment_type }} &bull; Miles: {{ number_format($activeLoad->total_miles) }} mi
                    </div>
                </div>

                @if($activeLoad->special_instructions)
                    <div class="rounded-xl bg-amber-500/10 border border-amber-500/20 p-2.5 text-xs text-amber-200">
                        <strong>Driver Instructions:</strong> {{ $activeLoad->special_instructions }}
                    </div>
                @endif
            </div>

            <!-- Next Stop & Turn-by-Turn Navigation -->
            @if($nextStop)
                <div class="rounded-2xl bg-indigo-950/40 border border-indigo-500/30 p-4 space-y-3 shadow-lg">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-1.5">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-indigo-500 text-white text-[11px] font-bold">
                                {{ $nextStop->stop_sequence }}
                            </span>
                            <span class="text-xs font-bold uppercase tracking-wider text-indigo-300">
                                Next Stop: {{ $nextStop->stop_type }}
                            </span>
                        </div>
                        <span class="text-[11px] font-semibold text-slate-400 capitalize">
                            Status: {{ $nextStop->status }}
                        </span>
                    </div>

                    <div>
                        <h2 class="text-sm font-bold text-white">{{ $nextStop->facility_name }}</h2>
                        <p class="text-xs text-slate-300 mt-0.5">{{ $nextStop->full_address }}</p>
                        @if($nextStop->contact_phone)
                            <div class="text-xs text-indigo-300 mt-1">Phone: <a href="tel:{{ $nextStop->contact_phone }}" class="underline">{{ $nextStop->contact_phone }}</a></div>
                        @endif
                    </div>

                    <!-- Turn-by-Turn Navigation Button -->
                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ urlencode($nextStop->full_address) }}" target="_blank" class="w-full rounded-xl bg-indigo-600 hover:bg-indigo-500 py-2.5 text-xs font-bold text-white flex items-center justify-center gap-2 shadow-sm transition">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        Start GPS Navigation &rarr;
                    </a>
                </div>
            @endif

            <!-- Big Tactile Action Buttons (DRV-M02) -->
            <div class="rounded-2xl bg-slate-800 border border-slate-700 p-4 space-y-2.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Driver Lifecycle Actions</span>

                @if($activeLoad->status === 'assigned' || $activeLoad->status === 'dispatched')
                    <button type="button" @click="triggerAction('en_route_pickup')" class="w-full rounded-xl bg-blue-600 hover:bg-blue-500 active:scale-95 py-3.5 text-sm font-bold text-white shadow-md transition">
                        &rarr; Rolling / En Route to Pickup
                    </button>
                @elseif($activeLoad->status === 'en_route_to_pickup')
                    <button type="button" @click="triggerAction('arrive_pickup')" class="w-full rounded-xl bg-amber-600 hover:bg-amber-500 active:scale-95 py-3.5 text-sm font-bold text-white shadow-md transition">
                        &check; Arrived at Pickup Facility
                    </button>
                @elseif($activeLoad->status === 'at_pickup')
                    <button type="button" @click="triggerAction('loaded_depart')" class="w-full rounded-xl bg-indigo-600 hover:bg-indigo-500 active:scale-95 py-3.5 text-sm font-bold text-white shadow-md transition">
                        &rarr; Loaded &amp; En Route to Delivery
                    </button>
                @elseif($activeLoad->status === 'loaded' || $activeLoad->status === 'in_transit')
                    <button type="button" @click="triggerAction('arrive_delivery')" class="w-full rounded-xl bg-teal-600 hover:bg-teal-500 active:scale-95 py-3.5 text-sm font-bold text-white shadow-md transition">
                        &check; Arrived at Consignee / Delivery
                    </button>
                @elseif($activeLoad->status === 'at_delivery')
                    <button type="button" @click="triggerAction('complete_delivery')" class="w-full rounded-xl bg-emerald-600 hover:bg-emerald-500 active:scale-95 py-3.5 text-sm font-bold text-white shadow-md transition">
                        &check; Unloaded &amp; Take POD Photo &rarr;
                    </button>
                @elseif(in_array($activeLoad->status, ['delivered', 'pod_pending', 'pod_received']))
                    <a href="{{ route('driver.upload_pod', $activeLoad) }}" class="w-full rounded-xl bg-emerald-600 hover:bg-emerald-500 py-3.5 text-sm font-bold text-white flex items-center justify-center gap-2 shadow-md transition">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        Upload Signed POD / BOL Photo (SCR-101)
                    </a>
                @endif
            </div>

            <!-- Stops Overview List -->
            <div class="rounded-2xl bg-slate-800 border border-slate-700 p-4 space-y-3">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">All Stops Sequence</span>
                <div class="space-y-2 text-xs">
                    @foreach($activeLoad->stops as $stop)
                        <div class="flex items-center justify-between p-2 rounded-xl {{ $stop->status === 'completed' ? 'bg-emerald-500/10 border border-emerald-500/20' : ($stop->status === 'arrived' ? 'bg-amber-500/10 border border-amber-500/20' : 'bg-slate-700/50') }}">
                            <div class="flex items-center gap-2">
                                <span class="flex h-5 w-5 items-center justify-center rounded-full bg-slate-600 text-white text-[10px] font-bold">
                                    {{ $stop->stop_sequence }}
                                </span>
                                <div>
                                    <div class="font-bold text-white">{{ $stop->facility_name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $stop->city }}, {{ $stop->state }}</div>
                                </div>
                            </div>
                            <span class="text-[11px] font-semibold capitalize {{ $stop->status === 'completed' ? 'text-emerald-400' : 'text-slate-400' }}">
                                {{ $stop->status }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <!-- Empty State -->
            <div class="rounded-2xl bg-slate-800 border border-slate-700 p-8 text-center space-y-3 my-auto">
                <svg class="mx-auto h-12 w-12 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                </svg>
                <h3 class="text-sm font-bold text-white">No Active Loads Assigned</h3>
                <p class="text-xs text-slate-400">You are currently staging. You will receive a notification when dispatch assigns your next freight run.</p>
            </div>
        @endif
    </main>

    <!-- Bottom Navigation Bar -->
    <nav class="bg-slate-800/90 backdrop-blur border-t border-slate-700 px-6 py-2.5 flex items-center justify-around text-xs sticky bottom-0 z-20">
        <a href="{{ route('driver.app') }}" class="flex flex-col items-center gap-1 text-indigo-400 font-bold">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span>Home</span>
        </a>
        <a href="{{ route('safety.dvir.create') }}" class="flex flex-col items-center gap-1 text-slate-400 hover:text-white">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <span>DVIR</span>
        </a>
        <a href="{{ route('safety.incidents.create') }}" class="flex flex-col items-center gap-1 text-slate-400 hover:text-white">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <span>Incident</span>
        </a>
    </nav>

    <!-- Alpine.js Offline Queue & GPS Telematics Script -->
    <script>
        function driverPwa() {
            return {
                isOnline: navigator.onLine,
                offlineQueue: JSON.parse(localStorage.getItem('logimind_offline_queue') || '[]'),
                currentLat: null,
                currentLng: null,
                driverId: '{{ $driver->id ?? '' }}',
                activeLoadId: '{{ $activeLoad->id ?? '' }}',
                nextStopId: '{{ $nextStop->id ?? '' }}',

                init() {
                    window.addEventListener('online', () => {
                        this.isOnline = true;
                        this.syncQueue();
                    });

                    window.addEventListener('offline', () => {
                        this.isOnline = false;
                    });

                    // Start GPS heartbeat
                    this.startGpsHeartbeat();
                },

                startGpsHeartbeat() {
                    if (navigator.geolocation) {
                        navigator.geolocation.watchPosition(
                            pos => {
                                this.currentLat = pos.coords.latitude;
                                this.currentLng = pos.coords.longitude;
                                if (this.isOnline && this.driverId) {
                                    this.sendHeartbeat(pos.coords.latitude, pos.coords.longitude);
                                }
                            },
                            err => console.log('GPS watch error:', err),
                            { enableHighAccuracy: true, maximumAge: 30000, timeout: 27000 }
                        );
                    }
                },

                sendHeartbeat(lat, lng) {
                    fetch('{{ route('driver.heartbeat') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            driver_id: this.driverId,
                            latitude: lat,
                            longitude: lng
                        })
                    }).catch(() => {});
                },

                triggerAction(actionName) {
                    if (!this.activeLoadId) return;

                    const payload = {
                        action: actionName,
                        stop_id: this.nextStopId,
                        latitude: this.currentLat,
                        longitude: this.currentLng,
                        _token: '{{ csrf_token() }}'
                    };

                    if (!this.isOnline) {
                        // Dead zone offline queueing
                        this.offlineQueue.push({
                            event_type: 'stop_action',
                            load_id: this.activeLoadId,
                            stop_id: this.nextStopId,
                            idempotency_key: 'OFFL-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9),
                            client_timestamp: new Date().toISOString(),
                            payload: payload
                        });
                        localStorage.setItem('logimind_offline_queue', JSON.stringify(this.offlineQueue));
                        alert('Action queued locally (offline). It will automatically sync when network is restored.');
                        return;
                    }

                    // Online direct submit
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = `/driver/loads/${this.activeLoadId}/stop-action`;

                    for (const key in payload) {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = key;
                        input.value = payload[key];
                        form.appendChild(input);
                    }

                    document.body.appendChild(form);
                    form.submit();
                },

                syncQueue() {
                    if (this.offlineQueue.length === 0 || !this.driverId) return;

                    fetch('{{ route('driver.sync_offline') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            driver_id: this.driverId,
                            events: this.offlineQueue
                        })
                    })
                    .then(res => res.json())
                    .then(data => {
                        this.offlineQueue = [];
                        localStorage.removeItem('logimind_offline_queue');
                        window.location.reload();
                    })
                    .catch(() => {});
                }
            };
        }
    </script>
</body>
</html>
