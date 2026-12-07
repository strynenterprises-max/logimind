<x-app-layout>
    <!-- Leaflet CSS & JS via CDN for interactive map -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('dispatch.board') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Dispatch Board</a>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Live Fleet Tracking Map (SCR-052)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Real-time GPS telematics visualization. Interactive location tracking and active delivery breadcrumbs.
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex gap-2">
                <a href="{{ route('dispatch.board') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    Dispatch Board (SCR-050)
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-4">
            <!-- Active Vehicles Sidebar -->
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 space-y-4 flex flex-col max-h-[750px]">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                    <h2 class="text-sm font-bold text-slate-900">Active Rolling Freight</h2>
                    <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-bold text-indigo-700">{{ count($loadMarkers) }}</span>
                </div>

                <div class="flex-1 space-y-2.5 overflow-y-auto pr-1">
                    @forelse($loadMarkers as $marker)
                        <div class="rounded-xl border border-slate-200 p-3 hover:border-indigo-400 cursor-pointer transition space-y-1" onclick="focusLoad({{ $marker['latitude'] }}, {{ $marker['longitude'] }})">
                            <div class="flex items-center justify-between">
                                <span class="font-mono text-xs font-bold text-indigo-600">{{ $marker['load_number'] }}</span>
                                <span class="text-[10px] font-semibold uppercase px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">
                                    {{ str_replace('_', ' ', $marker['status']) }}
                                </span>
                            </div>
                            <div class="text-xs font-semibold text-slate-800">{{ $marker['driver'] }} &bull; Truck #{{ $marker['truck'] }}</div>
                            <div class="text-[11px] text-slate-500">{{ $marker['origin'] }} &rarr; {{ $marker['dest'] }}</div>
                            <div class="text-[10px] text-slate-400 flex items-center justify-between pt-1">
                                <span>Speed: {{ $marker['speed_mph'] }} mph</span>
                                <span>{{ $marker['recorded_at'] }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="py-8 text-center text-xs text-slate-400">No active vehicles currently rolling.</p>
                    @endforelse
                </div>
            </div>

            <!-- Map Container -->
            <div class="lg:col-span-3 rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden relative">
                <div id="fleetMap" class="w-full h-[750px] z-10"></div>
            </div>
        </div>
    </div>

    <script>
        const markersData = @json($loadMarkers);
        let map;

        document.addEventListener('DOMContentLoaded', function () {
            // Default center: geographic center of contiguous United States or first active marker
            const defaultLat = markersData.length > 0 ? markersData[0].latitude : 39.8283;
            const defaultLng = markersData.length > 0 ? markersData[0].longitude : -98.5795;
            const defaultZoom = markersData.length > 0 ? 6 : 4;

            map = L.map('fleetMap').setView([defaultLat, defaultLng], defaultZoom);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            markersData.forEach(marker => {
                const popupContent = `
                    <div class="p-1 space-y-1 font-sans text-xs">
                        <div class="font-bold text-slate-900 font-mono text-sm">${marker.load_number}</div>
                        <div class="text-slate-600 font-medium">${marker.customer}</div>
                        <div class="text-slate-700">Driver: <strong>${marker.driver}</strong> (Unit #${marker.truck})</div>
                        <div class="text-slate-500">${marker.origin} &rarr; ${marker.dest}</div>
                        <div class="text-[11px] text-indigo-600 font-semibold">Speed: ${marker.speed_mph} mph</div>
                        <div class="text-[10px] text-slate-400">Ping: ${marker.recorded_at}</div>
                        <div class="pt-1">
                            <a href="/loads/${marker.load_id}" class="text-xs text-indigo-600 font-bold hover:underline">View Master Load &rarr;</a>
                        </div>
                    </div>
                `;

                L.marker([marker.latitude, marker.longitude])
                    .addTo(map)
                    .bindPopup(popupContent);
            });
        });

        function focusLoad(lat, lng) {
            if (map) {
                map.flyTo([lat, lng], 10, { duration: 1.5 });
            }
        }
    </script>
</x-app-layout>
