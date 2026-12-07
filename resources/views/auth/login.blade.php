<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In · LogiMind</title>
    
    <!-- Fonts: Manrope for Headings, Inter for Body Text -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Manrope:wght@500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --font-heading: 'Manrope', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            --font-body: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        body {
            font-family: var(--font-body);
        }
        h1, h2, h3, h4, h5, h6, .font-heading {
            font-family: var(--font-heading);
        }
    </style>
</head>
<body class="h-full bg-[#F5F6F8] antialiased selection:bg-[#F28C28] selection:text-white">

    <!-- Split-Screen Background Layout -->
    <div class="min-h-screen relative flex flex-col justify-between overflow-x-hidden">
        
        <!-- Top Half: Light Gray / Off-White (#F5F6F8) -->
        <div class="absolute inset-x-0 top-0 h-1/2 bg-[#F5F6F8] pointer-events-none"></div>

        <!-- Bottom Half: Signature Deep Navy (#101C2C) -->
        <div class="absolute inset-x-0 bottom-0 h-1/2 bg-[#101C2C] pointer-events-none"></div>

        <!-- ===================================================================== -->
        <!-- TOP HEADER: Brand Logo (Left), Clean (No language/dark mode toggle)   -->
        <!-- ===================================================================== -->
        <header class="relative z-20 w-full max-w-7xl mx-auto px-6 lg:px-8 pt-6 sm:pt-8 flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5 group">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#101C2C] text-[#F28C28] shadow-xs group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-truck-moving text-sm"></i>
                </div>
                <span class="font-heading text-xl font-extrabold tracking-tight text-[#101C2C]">
                    LogiMind
                </span>
            </a>
        </header>

        <!-- ===================================================================== -->
        <!-- CENTER FLOATING CARD                                                  -->
        <!-- ===================================================================== -->
        <main class="relative z-20 my-auto py-8 sm:py-12 px-4 sm:px-6 flex items-center justify-center">
            <div class="w-full max-w-[460px] bg-white rounded-3xl border border-slate-200/90 shadow-2xl p-7 sm:p-10 transition-all">
                
                <!-- Title & Subtitle -->
                <div class="text-left">
                    <h1 class="font-heading text-3xl font-extrabold text-[#101C2C] tracking-tight">
                        Sign In
                    </h1>
                    <p class="text-sm text-slate-500 mt-1.5 font-normal">
                        Enter your email and password to sign in!
                    </p>
                </div>

                <!-- Status Messages -->
                @if(session('status'))
                    <div class="mt-5 rounded-xl bg-emerald-50 border border-emerald-200/80 p-3.5 text-xs font-semibold text-emerald-800 flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-600 text-xs"></i>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                <!-- Error Messages -->
                @if($errors->any())
                    <div class="mt-5 rounded-xl bg-red-50 border border-red-200/80 p-3.5 text-xs font-semibold text-red-700">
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

                <!-- Login Form -->
                <form class="mt-6 space-y-4 sm:space-y-5" action="{{ route('login') }}" method="POST">
                    @csrf

                    <!-- Email Field -->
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
                            placeholder="admin@logimind.com"
                        >
                    </div>

                    <!-- Password Field with Show/Hide Toggle -->
                    <div x-data="{ showPassword: false }">
                        <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Password*
                        </label>
                        <div class="relative">
                            <input 
                                id="password" 
                                name="password" 
                                :type="showPassword ? 'text' : 'password'" 
                                autocomplete="current-password" 
                                required 
                                class="block w-full rounded-xl border border-slate-300 px-4 py-3 pr-11 text-sm text-slate-900 placeholder-slate-400 focus:border-[#F28C28] focus:ring-1 focus:ring-[#F28C28] focus:outline-none transition-colors"
                                placeholder="Min. 8 characters"
                            >
                            <button 
                                type="button" 
                                @click="showPassword = !showPassword" 
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none cursor-pointer"
                                tabindex="-1"
                                aria-label="Toggle password visibility"
                            >
                                <i class="fa-regular text-sm" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Keep Me Logged In & Forgot Password -->
                    <div class="flex items-center justify-between pt-1">
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input 
                                id="remember" 
                                name="remember" 
                                type="checkbox" 
                                class="h-4 w-4 rounded border-slate-300 text-[#101C2C] focus:ring-[#F28C28] cursor-pointer"
                            >
                            <span class="text-xs sm:text-sm font-medium text-slate-700">Keep me logged in</span>
                        </label>

                        <a href="{{ url('/#platform') }}" class="text-xs sm:text-sm font-semibold text-[#101C2C] hover:text-[#F28C28] transition-colors">
                            Forgot password?
                        </a>
                    </div>

                    <!-- Sign In Submit Button -->
                    <div class="pt-2">
                        <button 
                            type="submit" 
                            class="w-full flex items-center justify-center rounded-xl bg-[#101C2C] hover:bg-[#F28C28] px-4 py-3.5 text-sm font-bold text-white shadow-md hover:shadow-orange-500/25 transition-all cursor-pointer"
                        >
                            <span>Sign In</span>
                        </button>
                    </div>

                </form>

                <!-- Registration / Demo Footer Link -->
                <div class="mt-7 text-center text-xs sm:text-sm font-medium text-slate-500">
                    Not registered yet? 
                    <a href="{{ route('register') }}" class="font-bold text-[#101C2C] hover:text-[#F28C28] transition-colors underline-offset-2 hover:underline">
                        Create an Account
                    </a>
                </div>

            </div>
        </main>

        <!-- ===================================================================== -->
        <!-- BOTTOM FOOTER (Inside Deep Navy Half)                                  -->
        <!-- ===================================================================== -->
        <footer class="relative z-20 w-full max-w-7xl mx-auto px-6 lg:px-8 pb-6 sm:pb-8 flex flex-col md:flex-row items-center justify-between gap-4 text-xs text-slate-400 font-medium">
            <div>
                © 2026 LogiMind Technologies, Inc. All Rights Reserved.
            </div>
            
            <div class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-center text-slate-400">
                <a href="#" class="hover:text-white transition-colors">Privacy Policy</a>
                <a href="#" class="hover:text-white transition-colors">Terms of Service</a>
                <a href="#" class="hover:text-white transition-colors">Cookie Policy</a>
                <a href="#" class="hover:text-white transition-colors">Acceptable Use</a>
                <a href="#" class="hover:text-white transition-colors">Refund Policy</a>
                <a href="#" class="hover:text-white transition-colors">Pricing &amp; Billing Policy</a>
            </div>
        </footer>

    </div>

</body>
</html>
