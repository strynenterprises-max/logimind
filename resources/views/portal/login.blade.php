<x-portal-layout title="Partner Portal Sign In - LogiMind TMS">
    <div class="max-w-md mx-auto my-12">
        <div class="rounded-3xl bg-white p-8 shadow-xl border border-slate-200 space-y-6">
            <div class="text-center space-y-2">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-600 text-white font-bold text-xl shadow-md">
                    LM
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Partner Portal Login</h1>
                <p class="text-xs text-slate-500">Sign in to track customer shipments, view proof-of-delivery, or inspect billing statements.</p>
            </div>

            @if(session('error'))
                <div class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs text-rose-800">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs text-rose-800">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('portal.login.submit') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Portal Account Email *</label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="partner@acmelogistics.com" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Password *</label>
                    <input type="password" name="password" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <button type="submit" class="w-full rounded-xl bg-indigo-600 py-3 text-sm font-semibold text-white shadow-md hover:bg-indigo-500 transition">
                    Sign In to Portal &rarr;
                </button>
            </form>

            <div class="pt-4 border-t border-slate-100 text-center text-xs text-slate-500">
                Are you a carrier dispatcher or admin? <a href="{{ route('login') }}" class="text-indigo-600 font-semibold hover:underline">Log in to TMS Console</a>
            </div>
        </div>
    </div>
</x-portal-layout>
