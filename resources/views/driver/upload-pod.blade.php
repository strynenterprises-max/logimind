<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#0f172a">
    <title>Capture Signed POD Photo (SCR-101)</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-slate-100 flex flex-col justify-between" x-data="podCapture()">
    <!-- Top Mobile Header -->
    <header class="bg-slate-800/90 backdrop-blur border-b border-slate-700 px-4 py-3 flex items-center justify-between">
        <a href="{{ route('driver.app') }}" class="text-xs text-indigo-400 font-bold">&larr; Back to Active Load</a>
        <span class="text-xs font-mono font-bold text-slate-300">{{ $load->load_number }}</span>
    </header>

    <!-- Main Upload Area -->
    <main class="flex-1 overflow-y-auto p-4 space-y-4 max-w-md mx-auto w-full">
        <div class="text-center space-y-1">
            <h1 class="text-lg font-bold text-white">Capture Delivery Document</h1>
            <p class="text-xs text-slate-400">Take a clear photo of the signed Proof of Delivery (POD) or Bill of Lading (BOL).</p>
        </div>

        @if($errors->any())
            <div class="rounded-xl bg-rose-500/10 border border-rose-500/30 p-3 text-xs text-rose-300">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('driver.upload_pod', $load) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <!-- Document Category -->
            <div class="rounded-2xl bg-slate-800 border border-slate-700 p-4 space-y-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300">Document Type *</label>
                <select name="category" class="w-full rounded-xl bg-slate-700 border-slate-600 text-white text-xs">
                    <option value="proof_of_delivery" selected>Signed Proof of Delivery (POD)</option>
                    <option value="bill_of_lading">Bill of Lading (BOL)</option>
                    <option value="scale_ticket">Scale Ticket</option>
                    <option value="lumper_receipt">Lumper Receipt</option>
                </select>
            </div>

            <!-- Native Camera Capture -->
            <div class="rounded-2xl bg-slate-800 border-2 border-dashed border-indigo-500/50 p-6 text-center space-y-3 relative">
                <!-- Preview -->
                <div x-show="previewUrl" class="space-y-2">
                    <img :src="previewUrl" alt="POD Preview" class="max-h-64 mx-auto rounded-xl shadow-md border border-slate-700">
                    <p class="text-[11px] text-emerald-400 font-semibold">&check; Document photo ready for upload</p>
                </div>

                <div x-show="!previewUrl" class="space-y-2">
                    <svg class="mx-auto h-12 w-12 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z" />
                    </svg>
                    <div class="text-xs text-slate-300 font-semibold">Tap to Open Smartphone Camera</div>
                    <p class="text-[11px] text-slate-500">Ensure delivery stamp and receiver signature are clearly visible.</p>
                </div>

                <!-- Hidden file input triggered by button -->
                <input 
                    type="file" 
                    name="file" 
                    required 
                    accept="image/*,application/pdf" 
                    capture="environment" 
                    x-ref="cameraInput" 
                    @change="handleFileChange" 
                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                >
            </div>

            <!-- Submit Button -->
            <button type="submit" class="w-full rounded-xl bg-indigo-600 hover:bg-indigo-500 active:scale-95 py-3.5 text-sm font-bold text-white shadow-lg transition">
                Upload &amp; Mark POD Received &rarr;
            </button>
        </form>
    </main>

    <footer class="p-4 text-center text-xs text-slate-500">
        LogiMind AI-TMS &bull; Driver Mobile Subsystem
    </footer>

    <script>
        function podCapture() {
            return {
                previewUrl: null,
                handleFileChange(e) {
                    const file = e.target.files[0];
                    if (file && file.type.startsWith('image/')) {
                        this.previewUrl = URL.createObjectURL(file);
                    }
                }
            };
        }
    </script>
</body>
</html>
