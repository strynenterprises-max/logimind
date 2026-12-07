<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Create Your Account · LogiMind</title>
    
    <!-- Fonts: Manrope for Headings, Inter for Body Text -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Manrope:wght@500;600;700;800;900&family=Source+Serif+4:ital,opsz,wght@0,8..60,600;0,8..60,700;1,8..60,600&display=swap" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --font-heading: 'Manrope', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            --font-body: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            --font-serif: 'Source Serif 4', Georgia, serif;
        }
        body {
            font-family: var(--font-body);
        }
        h1, h2, h3, h4, h5, h6, .font-heading {
            font-family: var(--font-heading);
        }
        .font-editorial {
            font-family: var(--font-serif);
        }
    </style>
</head>
<body class="h-full bg-white antialiased selection:bg-[#F28C28] selection:text-white">

    <div class="min-h-screen flex flex-col lg:flex-row">
        
        <!-- ===================================================================== -->
        <!-- LEFT COLUMN: Deep Navy Brand Panel (#101C2C)                          -->
        <!-- ===================================================================== -->
        <div class="lg:w-[45%] xl:w-[42%] bg-[#101C2C] text-white p-8 sm:p-12 lg:p-16 flex flex-col justify-between relative overflow-hidden shrink-0">
            
            <!-- Subtle Radial Gradient Glow -->
            <div class="absolute -top-24 -left-24 w-96 h-96 rounded-full bg-[#F28C28]/10 blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -right-24 w-96 h-96 rounded-full bg-[#1E314B]/40 blur-3xl pointer-events-none"></div>

            <!-- Top Brand Logo -->
            <div class="relative z-10">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 group">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-[#101C2C] shadow-md group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-truck-moving text-base text-[#F28C28]"></i>
                    </div>
                    <span class="font-heading text-2xl font-black tracking-tight text-white">
                        LogiMind
                    </span>
                </a>
            </div>

            <!-- Center Editorial Value Proposition -->
            <div class="relative z-10 my-16 lg:my-auto max-w-md">
                <h2 class="font-editorial text-3xl sm:text-4xl lg:text-5xl font-bold text-white leading-[1.18] tracking-tight">
                    Am I leaving money on the table?
                </h2>
                <p class="mt-5 text-base sm:text-lg text-slate-300 font-normal leading-relaxed">
                    Most carriers guess. You're about to know.
                </p>

                <!-- Value Highlights -->
                <div class="mt-8 space-y-3 pt-6 border-t border-white/10 text-xs text-slate-300">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-check text-[#F28C28]"></i>
                        <span>Real-time spot rate margin visibility</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-check text-[#F28C28]"></i>
                        <span>Automated rate confirmation extraction</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-check text-[#F28C28]"></i>
                        <span>Connected dispatch & driver settlements</span>
                    </div>
                </div>
            </div>

            <!-- Bottom Social Proof Bar -->
            <div class="relative z-10 pt-8 border-t border-white/10">
                <div class="inline-block border-b-2 border-[#F28C28] pb-1.5 text-xs font-semibold tracking-wider text-slate-300 uppercase">
                    1,000+ carriers run on LogiMind
                </div>
            </div>

        </div>

        <!-- ===================================================================== -->
        <!-- RIGHT COLUMN: Clean White Form Container                              -->
        <!-- ===================================================================== -->
        <div class="lg:w-[55%] xl:w-[58%] bg-white flex flex-col justify-center py-12 px-6 sm:px-12 lg:px-16 xl:px-24">
            
            <div class="w-full max-w-xl mx-auto">
                
                <!-- Form Header -->
                <div class="mb-8">
                    <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-[#101C2C] tracking-tight">
                        Create your account
                    </h1>
                    <p class="text-sm text-slate-500 mt-1.5">
                        Please provide your current information to get started
                    </p>
                </div>

                <!-- Error Messages -->
                @if($errors->any())
                    <div class="mb-6 rounded-xl bg-red-50 border border-red-200 p-4 text-xs font-semibold text-red-700">
                        <ul class="space-y-1">
                            @foreach($errors->all() as $error)
                                <li class="flex items-center gap-2">
                                    <i class="fa-solid fa-circle-exclamation text-red-500 text-xs"></i>
                                    <span>{{ $error }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Signup Form -->
                <form class="space-y-5" action="{{ route('register') }}" method="POST">
                    @csrf

                    <!-- Row 1: First Name & Last Name -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="first_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                First Name*
                            </label>
                            <input 
                                id="first_name" 
                                name="first_name" 
                                type="text" 
                                required 
                                value="{{ old('first_name') }}"
                                class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-[#F28C28] focus:ring-1 focus:ring-[#F28C28] focus:outline-none transition-colors"
                                placeholder="Marcus"
                            >
                        </div>

                        <div>
                            <label for="last_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Last Name*
                            </label>
                            <input 
                                id="last_name" 
                                name="last_name" 
                                type="text" 
                                required 
                                value="{{ old('last_name') }}"
                                class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-[#F28C28] focus:ring-1 focus:ring-[#F28C28] focus:outline-none transition-colors"
                                placeholder="Vance"
                            >
                        </div>
                    </div>

                    <!-- Row 2: Email -->
                    <div>
                        <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Email*
                        </label>
                        <input 
                            id="email" 
                            name="email" 
                            type="email" 
                            autocomplete="email" 
                            required 
                            value="{{ old('email') }}"
                            class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-[#F28C28] focus:ring-1 focus:ring-[#F28C28] focus:outline-none transition-colors"
                            placeholder="marcus@vancetransport.com"
                        >
                    </div>

                    <!-- Row 3: Fleet Size -->
                    <div>
                        <label for="fleet_size" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Fleet Size*
                        </label>
                        <div class="relative">
                            <select 
                                id="fleet_size" 
                                name="fleet_size" 
                                required
                                class="block w-full appearance-none rounded-xl border border-slate-300 bg-white px-4 py-3 pr-10 text-sm text-slate-900 focus:border-[#F28C28] focus:ring-1 focus:ring-[#F28C28] focus:outline-none transition-colors"
                            >
                                <option value="" disabled selected>Please select fleet size</option>
                                <option value="1-5" {{ old('fleet_size') == '1-5' ? 'selected' : '' }}>1 - 5 Power Units</option>
                                <option value="6-15" {{ old('fleet_size') == '6-15' ? 'selected' : '' }}>6 - 15 Power Units</option>
                                <option value="16-50" {{ old('fleet_size') == '16-50' ? 'selected' : '' }}>16 - 50 Power Units</option>
                                <option value="51-100" {{ old('fleet_size') == '51-100' ? 'selected' : '' }}>51 - 100 Power Units</option>
                                <option value="100+" {{ old('fleet_size') == '100+' ? 'selected' : '' }}>100+ Power Units</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400">
                                <i class="fa-solid fa-chevron-down text-xs"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Row 4: Current TMS -->
                    <div>
                        <label for="current_tms" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Current TMS*
                        </label>
                        <input 
                            id="current_tms" 
                            name="current_tms" 
                            type="text" 
                            required 
                            value="{{ old('current_tms') }}"
                            class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-[#F28C28] focus:ring-1 focus:ring-[#F28C28] focus:outline-none transition-colors"
                            placeholder="e.g. McLeod, Alvys, spreadsheets, nothing yet"
                        >
                    </div>

                    <!-- Row 5: How did you hear about us? -->
                    <div>
                        <label for="referral_source" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            How did you hear about us?
                        </label>
                        <div class="relative">
                            <select 
                                id="referral_source" 
                                name="referral_source" 
                                class="block w-full appearance-none rounded-xl border border-slate-300 bg-white px-4 py-3 pr-10 text-sm text-slate-900 focus:border-[#F28C28] focus:ring-1 focus:ring-[#F28C28] focus:outline-none transition-colors"
                            >
                                <option value="" selected>Select an option (optional)</option>
                                <option value="Referral / Colleague" {{ old('referral_source') == 'Referral / Colleague' ? 'selected' : '' }}>Industry Colleague / Referral</option>
                                <option value="Social Media" {{ old('referral_source') == 'Social Media' ? 'selected' : '' }}>Social Media (LinkedIn, Twitter)</option>
                                <option value="Google Search" {{ old('referral_source') == 'Google Search' ? 'selected' : '' }}>Google / Web Search</option>
                                <option value="Trucking Event" {{ old('referral_source') == 'Trucking Event' ? 'selected' : '' }}>Trucking Conference / Expo</option>
                                <option value="Broker Recommendation" {{ old('referral_source') == 'Broker Recommendation' ? 'selected' : '' }}>Freight Broker Recommendation</option>
                                <option value="Other" {{ old('referral_source') == 'Other' ? 'selected' : '' }}>Other</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400">
                                <i class="fa-solid fa-chevron-down text-xs"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Row 6: Legal Notice -->
                    <div class="pt-2 text-xs text-slate-500 leading-relaxed">
                        To learn more about how we collect, use, share, and store your personal information, please visit our 
                        <a href="#" class="text-[#F28C28] hover:underline font-semibold">Terms of Service</a> and 
                        <a href="#" class="text-[#F28C28] hover:underline font-semibold">Privacy Policy</a>.
                    </div>

                    <!-- Row 7: Checkbox Agreement -->
                    <div class="pt-1">
                        <label class="flex items-start gap-3 cursor-pointer select-none">
                            <input 
                                id="terms_agreed" 
                                name="terms_agreed" 
                                type="checkbox" 
                                required 
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#101C2C] focus:ring-[#F28C28] cursor-pointer"
                            >
                            <span class="text-xs text-slate-600 leading-normal">
                                I have read and agree to the Terms of Service and Privacy Policy*
                            </span>
                        </label>
                    </div>

                    <!-- Row 8: Action Button -->
                    <div class="pt-3">
                        <button 
                            type="submit" 
                            class="w-full flex items-center justify-center gap-2 rounded-xl bg-[#101C2C] hover:bg-[#F28C28] px-6 py-3.5 text-sm font-bold text-white shadow-md hover:shadow-orange-500/25 transition-all cursor-pointer"
                        >
                            <span>Next: find my company</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </button>
                    </div>

                </form>

                <!-- Footer Links & Copyright -->
                <div class="mt-8 pt-6 border-t border-slate-100 text-center space-y-2 text-xs text-slate-500">
                    <div>
                        Already have an account? 
                        <a href="{{ route('login') }}" class="font-bold text-[#101C2C] hover:text-[#F28C28] transition-colors">
                            Log in
                        </a>
                    </div>
                    <div>
                        Need help? 
                        <a href="{{ url('/') }}" class="font-semibold text-slate-600 hover:text-[#101C2C] transition-colors">
                            Contact support
                        </a>
                    </div>
                    <div class="text-[11px] text-slate-400 pt-2">
                        © 2026 LogiMind, Inc. All rights reserved.
                    </div>
                </div>

            </div>

        </div>

    </div>

</body>
</html>
