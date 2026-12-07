<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Two-Factor Authentication · LogiMind</title>
    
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
        <!-- TOP HEADER: Brand Logo                                                -->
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
            <div class="w-full max-w-[460px] bg-white rounded-3xl border border-slate-200/90 shadow-2xl p-7 sm:p-10 transition-all text-center">
                
                <!-- Shield Icon Badge -->
                <div class="h-12 w-12 rounded-2xl bg-[#101C2C] text-[#F28C28] flex items-center justify-center text-xl shadow-md mx-auto mb-4">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>

                <!-- Title & Subtitle -->
                <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-[#101C2C] tracking-tight">
                    Two-Factor Authentication
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-2 font-normal leading-relaxed">
                    Enter the 6-digit verification code from your authenticator app to complete your sign-in.
                </p>

                <!-- Error Messages -->
                @if($errors->any())
                    <div class="mt-5 rounded-xl bg-red-50 border border-red-200/80 p-3.5 text-xs font-semibold text-red-700 text-left">
                        <ul class="space-y-1">
                            @foreach($errors->all() as $error)
                                <li class="flex items-center gap-2">
                                    <i class="fa-solid fa-circle-exclamation text-red-500 text-xs shrink-0"></i>
                                    <span>{{ $error }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- MFA Verification Form -->
                <form class="mt-6 space-y-5" action="{{ route('mfa.verify') }}" method="POST">
                    @csrf

                    <div>
                        <label for="code" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            6-Digit Verification Code*
                        </label>
                        <div class="mt-1">
                            <input 
                                id="code" 
                                name="code" 
                                type="text" 
                                inputmode="numeric"
                                pattern="[0-9]*"
                                maxlength="6"
                                autocomplete="one-time-code" 
                                required 
                                autofocus
                                class="block w-full rounded-xl border border-slate-300 px-4 py-3.5 text-slate-900 placeholder-slate-300 focus:border-[#F28C28] focus:ring-1 focus:ring-[#F28C28] focus:outline-none text-center font-mono text-2xl font-bold tracking-[0.4em] transition-colors"
                                placeholder="000000"
                            >
                        </div>
                        <p class="mt-2 text-xs text-slate-400">
                            Open Google Authenticator, Authy, or your security token.
                        </p>
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-2">
                        <button 
                            type="submit" 
                            class="w-full flex items-center justify-center gap-2 rounded-xl bg-[#101C2C] hover:bg-[#F28C28] px-4 py-3.5 text-sm font-bold text-white shadow-md hover:shadow-orange-500/25 transition-all cursor-pointer"
                        >
                            <span>Verify Identity</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </button>
                    </div>

                </form>

                <!-- Cancel / Back Link -->
                <div class="mt-6 pt-5 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <span class="flex items-center gap-1.5 text-slate-400">
                        <i class="fa-solid fa-lock text-[10px] text-[#F28C28]"></i>
                        256-Bit Encrypted
                    </span>
                    <a href="{{ route('login') }}" class="font-bold text-[#101C2C] hover:text-[#F28C28] transition-colors flex items-center gap-1">
                        <i class="fa-solid fa-arrow-left text-[10px]"></i>
                        Back to Login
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
                <a href="#" class="hover:text-white transition-colors">Security Policy</a>
                <a href="#" class="hover:text-white transition-colors">FMCSA Compliance</a>
            </div>
        </footer>

    </div>

</body>
</html>
