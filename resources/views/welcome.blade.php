<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>LogiMind · The Intelligent Platform for Modern Trucking</title>
    <meta name="description" content="From load management and dispatch to broker communication and billing, LogiMind brings your entire trucking operation together in one intelligent platform.">

    <!-- Fonts: Manrope for Headings, Inter for Body Text -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Manrope:wght@500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Styles / Scripts -->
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
        .hero-dots-abstract {
            background-image: radial-gradient(#CBD5E1 1px, transparent 1px);
            background-size: 24px 24px;
            mask-image: linear-gradient(to bottom, transparent 0%, rgba(0,0,0,0.15) 35%, rgba(0,0,0,0.7) 100%);
            -webkit-mask-image: linear-gradient(to bottom, transparent 0%, rgba(0,0,0,0.15) 35%, rgba(0,0,0,0.7) 100%);
        }
    </style>
</head>
<body class="bg-white text-slate-800 antialiased selection:bg-[#F28C28] selection:text-white" 
      x-data="{ 
          mobileMenuOpen: false, 
          demoModalOpen: false,
          activeProductTab: 'tms',
          demoSubmitted: false,
          demoLoading: false,
          demoForm: { name: '', email: '', phone: '', company: '', fleet_size: '11-50', interest: 'Full Platform Demo', notes: '' },
          submitDemoForm() {
              this.demoLoading = true;
              fetch('{{ route('demo.request') }}', {
                  method: 'POST',
                  headers: {
                      'Content-Type': 'application/json',
                      'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                      'Accept': 'application/json'
                  },
                  body: JSON.stringify(this.demoForm)
              })
              .then(res => res.json())
              .then(data => {
                  this.demoLoading = false;
                  this.demoSubmitted = true;
              })
              .catch(err => {
                  this.demoLoading = false;
                  this.demoSubmitted = true;
              });
          }
      }">

    <!-- ========================================================================= -->
    <!-- 1. NAVIGATION BAR (Clean, 90% Width, Deep Navy & Orange Accent)          -->
    <!-- ========================================================================= -->
    <header class="sticky top-0 z-50 w-full bg-white/95 backdrop-blur-md border-b border-slate-200 transition-all">
        <div class="w-[90%] max-w-[1600px] mx-auto">
            <div class="flex items-center justify-between h-20">
                
                <!-- Brand: LogiMind -->
                <div class="flex items-center">
                    <a href="{{ url('/') }}" class="flex items-center gap-2.5 group">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#101C2C] text-[#F28C28] shadow-xs group-hover:scale-105 transition-transform">
                            <i class="fa-solid fa-truck-moving text-sm"></i>
                        </div>
                        <span class="font-heading text-xl font-extrabold tracking-tight text-[#101C2C]">
                            LogiMind
                        </span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <nav class="hidden lg:flex items-center space-x-1">
                    <a href="#platform" class="px-3.5 py-2 text-sm font-semibold text-slate-600 hover:text-[#101C2C] transition-colors rounded-lg hover:bg-slate-50">
                        Platform
                    </a>
                    <a href="#how-it-works" class="px-3.5 py-2 text-sm font-semibold text-slate-600 hover:text-[#101C2C] transition-colors rounded-lg hover:bg-slate-50">
                        How It Works
                    </a>
                    <a href="#why-logimind" class="px-3.5 py-2 text-sm font-semibold text-slate-600 hover:text-[#101C2C] transition-colors rounded-lg hover:bg-slate-50">
                        Why LogiMind
                    </a>
                    <a href="#solutions" class="px-3.5 py-2 text-sm font-semibold text-slate-600 hover:text-[#101C2C] transition-colors rounded-lg hover:bg-slate-50">
                        Solutions
                    </a>
                </nav>

                <!-- Action CTAs -->
                <div class="hidden md:flex items-center gap-4">
                    @auth
                        <a href="{{ route('dashboard') }}" class="px-3 py-2 text-sm font-semibold text-slate-700 hover:text-[#101C2C] transition-colors flex items-center gap-2">
                            <i class="fa-solid fa-table-columns text-xs text-[#F28C28]"></i>
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="px-3 py-2 text-sm font-semibold text-slate-700 hover:text-[#101C2C] transition-colors">
                            Login
                        </a>
                    @endauth

                    <a href="{{ route('register') }}" 
                       class="inline-flex items-center gap-2 px-4.5 py-2.5 rounded-lg bg-[#F28C28] hover:bg-[#E07B18] text-white text-sm font-bold shadow-sm shadow-orange-500/25 transition-all">
                        <span>Book a Demo</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                </div>

                <!-- Mobile Hamburger Toggle -->
                <div class="flex lg:hidden items-center">
                    <button @click="mobileMenuOpen = !mobileMenuOpen" 
                            class="p-2 rounded-lg text-slate-600 hover:bg-slate-100 focus:outline-none">
                        <i class="fa-solid" :class="mobileMenuOpen ? 'fa-xmark text-lg' : 'fa-bars text-lg'"></i>
                    </button>
                </div>

            </div>
        </div>

        <!-- Mobile Drawer -->
        <div x-show="mobileMenuOpen" 
             x-cloak 
             @click.away="mobileMenuOpen = false" 
             class="lg:hidden border-b border-slate-200 bg-white px-6 pt-3 pb-6 space-y-3 shadow-lg">
            <a @click="mobileMenuOpen = false" href="#platform" class="block px-3 py-2 rounded-lg text-base font-semibold text-slate-900 hover:bg-slate-50">Platform</a>
            <a @click="mobileMenuOpen = false" href="#how-it-works" class="block px-3 py-2 rounded-lg text-base font-semibold text-slate-600 hover:bg-slate-50">How It Works</a>
            <a @click="mobileMenuOpen = false" href="#why-logimind" class="block px-3 py-2 rounded-lg text-base font-semibold text-slate-600 hover:bg-slate-50">Why LogiMind</a>
            <a @click="mobileMenuOpen = false" href="#solutions" class="block px-3 py-2 rounded-lg text-base font-semibold text-slate-600 hover:bg-slate-50">Solutions</a>
            
            <div class="pt-4 border-t border-slate-200 flex flex-col gap-2.5">
                <a href="{{ route('login') }}" class="w-full text-center py-2.5 rounded-lg border border-slate-300 text-slate-900 font-semibold text-sm">
                    Carrier Login
                </a>
                <a href="{{ route('register') }}" class="w-full text-center py-2.5 rounded-lg bg-[#F28C28] text-white font-bold text-sm shadow-sm block">
                    Book a Demo
                </a>
            </div>
        </div>
    </header>


    <!-- ========================================================================= -->
    <!-- 2. HERO SECTION (High-Impact Headline, Warm Industrial Orange Accents)   -->
    <!-- ========================================================================= -->
    <section class="relative bg-gradient-to-b from-slate-50/70 via-white to-white pt-20 pb-16 lg:pt-28 lg:pb-24 overflow-hidden border-b border-slate-200">
        
        <!-- Abstract Bottom Dotted Pattern Overlay -->
        <div class="absolute inset-x-0 bottom-0 h-64 hero-dots-abstract opacity-35 pointer-events-none"></div>

        <div class="w-[90%] max-w-[1600px] mx-auto relative z-10">
            
            <div class="text-center max-w-3xl mx-auto">

                <!-- Main Headline -->
                <h1 class="font-heading text-4xl sm:text-5xl lg:text-6xl font-black tracking-tight text-[#101C2C] leading-[1.12]">
                    Run Your Fleet. <span class="text-[#F28C28]">Control Every Load.</span> Move Forward.
                </h1>

                <!-- Supporting Text -->
                <p class="mt-6 text-lg sm:text-xl text-slate-600 leading-relaxed max-w-2xl mx-auto font-normal">
                    From load management and dispatch to broker communication and billing, LogiMind brings your entire trucking operation together in one intelligent platform.
                </p>

                <!-- Action Buttons -->
                <div class="mt-9 flex flex-col sm:flex-row items-center justify-center gap-3.5">
                    <a href="{{ route('register') }}" 
                       class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-8 py-3.5 rounded-xl bg-[#F28C28] hover:bg-[#E07B18] text-white text-sm font-bold shadow-lg shadow-orange-500/25 transition-all hover:translate-y-[-1px]">
                        <span>Book a Demo</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>

                    <a href="#platform" 
                       class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-slate-800 text-sm font-bold shadow-sm transition-all hover:border-slate-400">
                        <span>Explore the Platform</span>
                    </a>
                </div>

            </div>

            <!-- Trust Metric Strip (Clean, Flat, Perfectly Aligned with Orange Accents) -->
            <div class="mt-14 max-w-4xl mx-auto pt-8 border-t border-slate-200">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-6 text-center">
                    
                    <!-- Metric 1: Freight Handled -->
                    <div class="flex flex-col items-center justify-center">
                        <div class="h-9 flex items-center justify-center">
                            <span class="font-heading text-2xl sm:text-3xl font-extrabold text-[#101C2C] tracking-tight tabular-nums">$1.8B+</span>
                        </div>
                        <span class="text-[11px] sm:text-xs font-bold text-slate-500 uppercase tracking-wider mt-1 flex items-center gap-1.5">
                            <i class="fa-solid fa-chart-line text-[11px] text-[#F28C28]"></i>
                            <span>Freight Handled</span>
                        </span>
                    </div>

                    <!-- Metric 2: On-Time Telemetry -->
                    <div class="flex flex-col items-center justify-center">
                        <div class="h-9 flex items-center justify-center">
                            <span class="font-heading text-2xl sm:text-3xl font-extrabold text-[#101C2C] tracking-tight tabular-nums">99.4%</span>
                        </div>
                        <span class="text-[11px] sm:text-xs font-bold text-slate-500 uppercase tracking-wider mt-1 flex items-center gap-1.5">
                            <i class="fa-solid fa-satellite-dish text-[11px] text-[#F28C28]"></i>
                            <span>On-Time Telemetry</span>
                        </span>
                    </div>

                    <!-- Metric 3: Loads Dispatched -->
                    <div class="flex flex-col items-center justify-center">
                        <div class="h-9 flex items-center justify-center">
                            <span class="font-heading text-2xl sm:text-3xl font-extrabold text-[#101C2C] tracking-tight tabular-nums">45,000+</span>
                        </div>
                        <span class="text-[11px] sm:text-xs font-bold text-slate-500 uppercase tracking-wider mt-1 flex items-center gap-1.5">
                            <i class="fa-solid fa-truck text-[11px] text-[#F28C28]"></i>
                            <span>Loads Dispatched</span>
                        </span>
                    </div>

                    <!-- Metric 4: FMCSA / ELD -->
                    <div class="flex flex-col items-center justify-center">
                        <div class="h-9 flex items-center justify-center">
                            <span class="font-heading text-xl sm:text-2xl font-extrabold text-[#101C2C] tracking-tight">FMCSA / ELD</span>
                        </div>
                        <span class="text-[11px] sm:text-xs font-bold text-slate-500 uppercase tracking-wider mt-1 flex items-center gap-1.5">
                            <i class="fa-solid fa-shield-halved text-[11px] text-[#F28C28]"></i>
                            <span>Certified Compliant</span>
                        </span>
                    </div>

                </div>
            </div>

        </div>
    </section>


    <!-- ========================================================================= -->
    <!-- 2B. ENTERPRISE PARTNER MARQUEE (Deep Navy Theme, Crisp Badges)            -->
    <!-- ========================================================================= -->
    <section class="py-7 bg-[#101C2C] border-y border-[#1E314B] overflow-hidden">
        <div class="relative w-full overflow-hidden">
            <div class="animate-marquee items-center gap-6 sm:gap-8">
                <!-- Group 1 -->
                <div class="flex items-center gap-6 sm:gap-8 shrink-0">
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-truck-ramp-box text-[#F28C28]"></i>
                        <span>CH ROBINSON</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-arrows-split-up-and-left text-[#F28C28]"></i>
                        <span>TQL FREIGHT</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-tower-broadcast text-[#F28C28]"></i>
                        <span>SAMSARA</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-microchip text-[#F28C28]"></i>
                        <span>MOTIVE ELD</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-cubes-stacked text-[#F28C28]"></i>
                        <span>DAT ONE</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-route text-[#F28C28]"></i>
                        <span>TRUCKSTOP</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-building-columns text-[#F28C28]"></i>
                        <span>OTR SOLUTIONS</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-satellite text-[#F28C28]"></i>
                        <span>GEOTAB</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-money-check-dollar text-[#F28C28]"></i>
                        <span>TRIUMPHPAY</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-truck-moving text-[#F28C28]"></i>
                        <span>KNIGHT-SWIFT</span>
                    </div>
                </div>

                <!-- Duplicate Group for Infinite Loop -->
                <div class="flex items-center gap-6 sm:gap-8 shrink-0" aria-hidden="true">
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-truck-ramp-box text-[#F28C28]"></i>
                        <span>CH ROBINSON</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-arrows-split-up-and-left text-[#F28C28]"></i>
                        <span>TQL FREIGHT</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-tower-broadcast text-[#F28C28]"></i>
                        <span>SAMSARA</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-microchip text-[#F28C28]"></i>
                        <span>MOTIVE ELD</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-cubes-stacked text-[#F28C28]"></i>
                        <span>DAT ONE</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-route text-[#F28C28]"></i>
                        <span>TRUCKSTOP</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-building-columns text-[#F28C28]"></i>
                        <span>OTR SOLUTIONS</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-satellite text-[#F28C28]"></i>
                        <span>GEOTAB</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-money-check-dollar text-[#F28C28]"></i>
                        <span>TRIUMPHPAY</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg bg-white/[0.05] border border-white/[0.1] text-slate-200 text-xs font-semibold tracking-wider hover:border-[#F28C28]/50 transition-colors">
                        <i class="fa-solid fa-truck-moving text-[#F28C28]"></i>
                        <span>KNIGHT-SWIFT</span>
                    </div>
                </div>
            </div>
        </div>
    </section>


    <!-- ========================================================================= -->
    <!-- 3. PLATFORM OVERVIEW (Unified 3-Product Suite with Rich Contrast)         -->
    <!-- ========================================================================= -->
    <section id="platform" class="py-24 lg:py-32 bg-white">
        <div class="w-[90%] max-w-[1600px] mx-auto">
            
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs font-bold uppercase tracking-widest text-[#F28C28]">
                    Connected Architecture
                </span>
                <h2 class="font-heading text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#101C2C] tracking-tight mt-2">
                    Everything Your Fleet Needs. One Connected Platform.
                </h2>
                <p class="mt-4 text-base sm:text-lg text-slate-600 leading-relaxed">
                    Manage your trucking operations with a platform designed to simplify your work, connect your teams, and keep every load moving.
                </p>
            </div>

            <!-- Tabbed Platform Suite -->
            <div class="rounded-2xl border border-slate-200 bg-[#FAFAFA] p-6 sm:p-8">
                
                <!-- Tab Buttons -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-8">
                    <button @click="activeProductTab = 'tms'" 
                            :class="activeProductTab === 'tms' ? 'bg-white border-l-4 border-l-[#F28C28] border-slate-300 shadow-sm text-slate-900' : 'bg-transparent border-slate-200 text-slate-600 hover:bg-white/60'"
                            class="p-5 rounded-xl border text-left transition-all cursor-pointer">
                        <span :class="activeProductTab === 'tms' ? 'text-[#F28C28] font-bold' : 'text-slate-400 font-semibold'" class="text-xs uppercase tracking-wider block mb-1">Product 01</span>
                        <h3 class="font-heading text-lg font-bold text-[#101C2C]">Core TMS</h3>
                        <p class="text-xs text-slate-500 mt-1">Loads, dispatch, drivers, documents, billing, and settlements.</p>
                    </button>

                    <button @click="activeProductTab = 'broker'" 
                            :class="activeProductTab === 'broker' ? 'bg-white border-l-4 border-l-[#F28C28] border-slate-300 shadow-sm text-slate-900' : 'bg-transparent border-slate-200 text-slate-600 hover:bg-white/60'"
                            class="p-5 rounded-xl border text-left transition-all cursor-pointer">
                        <span :class="activeProductTab === 'broker' ? 'text-[#F28C28] font-bold' : 'text-slate-400 font-semibold'" class="text-xs uppercase tracking-wider block mb-1">Product 02</span>
                        <h3 class="font-heading text-lg font-bold text-[#101C2C]">Broker Automation</h3>
                        <p class="text-xs text-slate-500 mt-1">Instant rate con extraction, lane intelligence, and negotiations.</p>
                    </button>

                    <button @click="activeProductTab = 'comm'" 
                            :class="activeProductTab === 'comm' ? 'bg-white border-l-4 border-l-[#F28C28] border-slate-300 shadow-sm text-slate-900' : 'bg-transparent border-slate-200 text-slate-600 hover:bg-white/60'"
                            class="p-5 rounded-xl border text-left transition-all cursor-pointer">
                        <span :class="activeProductTab === 'comm' ? 'text-[#F28C28] font-bold' : 'text-slate-400 font-semibold'" class="text-xs uppercase tracking-wider block mb-1">Product 03</span>
                        <h3 class="font-heading text-lg font-bold text-[#101C2C]">Communication Intelligence</h3>
                        <p class="text-xs text-slate-500 mt-1">Dock check-in audio logging, detention timing, and auto-ETAs.</p>
                    </button>
                </div>

                <!-- Product 1 View: Core TMS -->
                <div x-show="activeProductTab === 'tms'" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center bg-white p-8 sm:p-10 rounded-xl border border-slate-200">
                    <div class="lg:col-span-6 space-y-4">
                        <span class="px-3 py-1 rounded-md bg-orange-50 text-orange-900 text-xs font-bold uppercase tracking-wider border border-orange-200/80">
                            Operations & Dispatch
                        </span>
                        <h3 class="font-heading text-2xl sm:text-3xl font-extrabold text-[#101C2C]">
                            Your Entire Fleet. Under Control.
                        </h3>
                        <p class="text-slate-600 text-sm sm:text-base leading-relaxed">
                            Manage loads, dispatch, drivers, documents, billing, and settlements from one connected platform.
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                            <div class="p-3.5 rounded-lg border border-slate-200 bg-[#FAFAFA] hover:border-[#F28C28]/40 transition-colors">
                                <strong class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-check text-[10px] text-[#F28C28]"></i>
                                    Dynamic Dispatch Board
                                </strong>
                                <span class="text-xs text-slate-500 mt-1 block">Live staging, driver HOS verification, and tractor matching.</span>
                            </div>
                            <div class="p-3.5 rounded-lg border border-slate-200 bg-[#FAFAFA] hover:border-[#F28C28]/40 transition-colors">
                                <strong class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-check text-[10px] text-[#F28C28]"></i>
                                    Driver Mobile App
                                </strong>
                                <span class="text-xs text-slate-500 mt-1 block">Turn-by-turn routing, pickup details, and digital PODs.</span>
                            </div>
                            <div class="p-3.5 rounded-lg border border-slate-200 bg-[#FAFAFA] hover:border-[#F28C28]/40 transition-colors">
                                <strong class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-check text-[10px] text-[#F28C28]"></i>
                                    Document Vault
                                </strong>
                                <span class="text-xs text-slate-500 mt-1 block">Automated BOL and POD indexing with instant search.</span>
                            </div>
                            <div class="p-3.5 rounded-lg border border-slate-200 bg-[#FAFAFA] hover:border-[#F28C28]/40 transition-colors">
                                <strong class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-check text-[10px] text-[#F28C28]"></i>
                                    Driver Settlements
                                </strong>
                                <span class="text-xs text-slate-500 mt-1 block">Accurate per-mile, per-load, or percentage splits.</span>
                            </div>
                        </div>

                        <div class="pt-3">
                            <a href="{{ route('register') }}" 
                               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#101C2C] hover:bg-[#202B36] text-white text-xs font-bold transition-all">
                                <span>Explore Core TMS</span>
                                <i class="fa-solid fa-arrow-right text-[10px] text-[#F28C28]"></i>
                            </a>
                        </div>
                    </div>

                    <div class="lg:col-span-6 bg-[#FAFAFA] rounded-xl p-5 border border-slate-200 space-y-3">
                        <div class="flex justify-between items-center text-xs font-bold text-slate-700 pb-2.5 border-b border-slate-200">
                            <span>DISPATCH ROSTER</span>
                            <span class="text-[#F28C28] font-extrabold">28 Power Units Active</span>
                        </div>
                        <div class="space-y-2 text-xs">
                            <div class="bg-white p-3.5 rounded-lg border border-slate-200 flex justify-between items-center shadow-2xs">
                                <div>
                                    <div class="font-bold text-slate-900">Chicago, IL → Dallas, TX</div>
                                    <div class="text-slate-500 text-[11px]">Tractor #104 · Driver: Marcus Vance</div>
                                </div>
                                <span class="px-2.5 py-1 rounded bg-orange-50 text-orange-800 text-[11px] font-bold border border-orange-200">In Transit</span>
                            </div>
                            <div class="bg-white p-3.5 rounded-lg border border-slate-200 flex justify-between items-center shadow-2xs">
                                <div>
                                    <div class="font-bold text-slate-900">Columbus, OH → Charlotte, NC</div>
                                    <div class="text-slate-500 text-[11px]">Tractor #108 · Driver: Dmitri Koval</div>
                                </div>
                                <span class="px-2.5 py-1 rounded bg-blue-50 text-blue-700 text-[11px] font-bold border border-blue-200">Assigned</span>
                            </div>
                            <div class="bg-white p-3.5 rounded-lg border border-slate-200 flex justify-between items-center shadow-2xs">
                                <div>
                                    <div class="font-bold text-slate-900">Atlanta, GA → Dallas, TX</div>
                                    <div class="text-slate-500 text-[11px]">Tractor #112 · Driver: Caleb Reynolds</div>
                                </div>
                                <span class="px-2.5 py-1 rounded bg-emerald-50 text-emerald-700 text-[11px] font-bold border border-emerald-200">At Shipper</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Product 2 View: Outbound Broker Automation -->
                <div x-show="activeProductTab === 'broker'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center bg-white p-8 sm:p-10 rounded-xl border border-slate-200">
                    <div class="lg:col-span-6 space-y-4">
                        <span class="px-3 py-1 rounded-md bg-orange-50 text-orange-900 text-xs font-bold uppercase tracking-wider border border-orange-200/80">
                            Broker Negotiation
                        </span>
                        <h3 class="font-heading text-2xl sm:text-3xl font-extrabold text-[#101C2C]">
                            Turn Broker Conversations Into Opportunities.
                        </h3>
                        <p class="text-slate-600 text-sm sm:text-base leading-relaxed">
                            Simplify broker communication, manage load opportunities, and streamline negotiation workflows.
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                            <div class="p-3.5 rounded-lg border border-slate-200 bg-[#FAFAFA] hover:border-[#F28C28]/40 transition-colors">
                                <strong class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-check text-[10px] text-[#F28C28]"></i>
                                    Instant Rate Con OCR
                                </strong>
                                <span class="text-xs text-slate-500 mt-1 block">Parse PDF rate confirmations into load records in seconds.</span>
                            </div>
                            <div class="p-3.5 rounded-lg border border-slate-200 bg-[#FAFAFA] hover:border-[#F28C28]/40 transition-colors">
                                <strong class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-check text-[10px] text-[#F28C28]"></i>
                                    Lane Margin Analyzer
                                </strong>
                                <span class="text-xs text-slate-500 mt-1 block">Evaluate spot bids against market lane rates and your cost floor.</span>
                            </div>
                            <div class="p-3.5 rounded-lg border border-slate-200 bg-[#FAFAFA] hover:border-[#F28C28]/40 transition-colors">
                                <strong class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-check text-[10px] text-[#F28C28]"></i>
                                    Carrier Packet Dispatch
                                </strong>
                                <span class="text-xs text-slate-500 mt-1 block">Instant delivery of verified COI, W-9, and documentation.</span>
                            </div>
                            <div class="p-3.5 rounded-lg border border-slate-200 bg-[#FAFAFA] hover:border-[#F28C28]/40 transition-colors">
                                <strong class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-check text-[10px] text-[#F28C28]"></i>
                                    Broker Credit Checks
                                </strong>
                                <span class="text-xs text-slate-500 mt-1 block">Verify credit score and factoring eligibility before booking.</span>
                            </div>
                        </div>

                        <div class="pt-3">
                            <a href="{{ route('register') }}" 
                               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#101C2C] hover:bg-[#202B36] text-white text-xs font-bold transition-all">
                                <span>Explore Broker Automation</span>
                                <i class="fa-solid fa-arrow-right text-[10px] text-[#F28C28]"></i>
                            </a>
                        </div>
                    </div>

                    <div class="lg:col-span-6 bg-[#FAFAFA] rounded-xl p-5 border border-slate-200 space-y-3">
                        <div class="flex justify-between items-center text-xs font-bold text-slate-700 pb-2.5 border-b border-slate-200">
                            <span>BROKER WORKFLOW</span>
                            <span class="text-emerald-700 font-extrabold flex items-center gap-1">
                                <i class="fa-solid fa-bolt text-[#F28C28]"></i> Auto-Matched
                            </span>
                        </div>
                        <div class="space-y-2 text-xs">
                            <div class="bg-white p-3.5 rounded-lg border border-slate-200 space-y-1 shadow-2xs">
                                <div class="flex justify-between items-center">
                                    <span class="font-bold text-slate-900">CH Robinson Freight · Load #CH-8821</span>
                                    <span class="font-extrabold text-[#101C2C]">$3,650</span>
                                </div>
                                <p class="text-slate-500 text-[11px]">Rate confirmation parsed. Lane and accessorials validated.</p>
                                <div class="flex justify-between items-center text-[11px] pt-1.5 border-t border-slate-100">
                                    <span class="text-slate-500">Chicago → Atlanta</span>
                                    <span class="text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">Rate Con Signed</span>
                                </div>
                            </div>
                            <div class="bg-white p-3.5 rounded-lg border border-slate-200 space-y-1 shadow-2xs">
                                <div class="flex justify-between items-center">
                                    <span class="font-bold text-slate-900">Echo Global Logistics · Load #EC-4019</span>
                                    <span class="font-extrabold text-[#101C2C]">$2,450</span>
                                </div>
                                <p class="text-slate-500 text-[11px]">Carrier packet requested. Documentation dispatched.</p>
                                <div class="flex justify-between items-center text-[11px] pt-1.5 border-t border-slate-100">
                                    <span class="text-slate-500">Detroit → Columbus</span>
                                    <span class="text-blue-700 font-bold bg-blue-50 px-2 py-0.5 rounded border border-blue-200">Packet Sent</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Product 3 View: Inbound Communication Intelligence -->
                <div x-show="activeProductTab === 'comm'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center bg-white p-8 sm:p-10 rounded-xl border border-slate-200">
                    <div class="lg:col-span-6 space-y-4">
                        <span class="px-3 py-1 rounded-md bg-orange-50 text-orange-900 text-xs font-bold uppercase tracking-wider border border-orange-200/80">
                            Communication Suite
                        </span>
                        <h3 class="font-heading text-2xl sm:text-3xl font-extrabold text-[#101C2C]">
                            Every Conversation. Connected to Operations.
                        </h3>
                        <p class="text-slate-600 text-sm sm:text-base leading-relaxed">
                            Bring inbound calls and communication into your trucking workflow to capture important information and support faster decisions.
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                            <div class="p-3.5 rounded-lg border border-slate-200 bg-[#FAFAFA] hover:border-[#F28C28]/40 transition-colors">
                                <strong class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-check text-[10px] text-[#F28C28]"></i>
                                    Voice Transcription
                                </strong>
                                <span class="text-xs text-slate-500 mt-1 block">Convert phone conversations into searchable operational notes.</span>
                            </div>
                            <div class="p-3.5 rounded-lg border border-slate-200 bg-[#FAFAFA] hover:border-[#F28C28]/40 transition-colors">
                                <strong class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-check text-[10px] text-[#F28C28]"></i>
                                    Detention Time Capture
                                </strong>
                                <span class="text-xs text-slate-500 mt-1 block">Detect detention events from check calls and geofences.</span>
                            </div>
                            <div class="p-3.5 rounded-lg border border-slate-200 bg-[#FAFAFA] hover:border-[#F28C28]/40 transition-colors">
                                <strong class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-check text-[10px] text-[#F28C28]"></i>
                                    Automated ETA Sharing
                                </strong>
                                <span class="text-xs text-slate-500 mt-1 block">Proactively send updated delivery estimates to brokers.</span>
                            </div>
                            <div class="p-3.5 rounded-lg border border-slate-200 bg-[#FAFAFA] hover:border-[#F28C28]/40 transition-colors">
                                <strong class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-check text-[10px] text-[#F28C28]"></i>
                                    Exception Alerts
                                </strong>
                                <span class="text-xs text-slate-500 mt-1 block">Notifications for unexpected delays or dock closures.</span>
                            </div>
                        </div>

                        <div class="pt-3">
                            <a href="{{ route('register') }}" 
                               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#101C2C] hover:bg-[#202B36] text-white text-xs font-bold transition-all">
                                <span>Explore Communication Intelligence</span>
                                <i class="fa-solid fa-arrow-right text-[10px] text-[#F28C28]"></i>
                            </a>
                        </div>
                    </div>

                    <div class="lg:col-span-6 bg-[#FAFAFA] rounded-xl p-5 border border-slate-200 space-y-3">
                        <div class="flex justify-between items-center text-xs font-bold text-slate-700 pb-2.5 border-b border-slate-200">
                            <span>ACTIVITY HUB</span>
                            <span class="text-[#F28C28] font-extrabold">Live Sync</span>
                        </div>
                        <div class="space-y-2 text-xs">
                            <div class="bg-white p-3.5 rounded-lg border border-slate-200 space-y-1 shadow-2xs">
                                <div class="flex justify-between items-center">
                                    <span class="font-bold text-slate-900">Driver Check-In · Miles Vance</span>
                                    <span class="text-slate-400 text-[11px]">10m ago</span>
                                </div>
                                <p class="text-slate-500 text-[11px] italic">"Docked at Harbor Logistics door 18. Unload confirmed in 45 min."</p>
                                <div class="flex justify-between items-center text-[11px] pt-1.5 border-t border-slate-100">
                                    <span class="text-orange-800 font-bold bg-orange-50 px-2 py-0.5 rounded border border-orange-200">Detention Clock Logged</span>
                                    <span class="text-slate-500">Geofence Confirmed</span>
                                </div>
                            </div>
                            <div class="bg-white p-3.5 rounded-lg border border-slate-200 space-y-1 shadow-2xs">
                                <div class="flex justify-between items-center">
                                    <span class="font-bold text-slate-900">Automated ETA Dispatch</span>
                                    <span class="text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">Delivered</span>
                                </div>
                                <p class="text-slate-500 text-[11px]">Updated delivery ETA of 16:30 sent to broker check-in desk.</p>
                                <div class="flex justify-between items-center text-[11px] pt-1.5 border-t border-slate-100 text-slate-400">
                                    <span>Recipient: TQL Desk</span>
                                    <span class="text-[#101C2C] font-semibold">Automated Push</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </section>


    <!-- ========================================================================= -->
    <!-- 4. HOW LOGIMIND WORKS (Visual 6-Step Journey, Clean & Vibrant)             -->
    <!-- ========================================================================= -->
    <section id="how-it-works" class="py-24 lg:py-32 bg-[#FAFAFA] border-t border-b border-slate-200">
        <div class="w-[90%] max-w-[1600px] mx-auto">
            
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs font-bold uppercase tracking-widest text-[#F28C28]">
                    Operational Workflow
                </span>
                <h2 class="font-heading text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#101C2C] tracking-tight mt-2">
                    From First Quote to Final Settlement.
                </h2>
                <p class="mt-4 text-base sm:text-lg text-slate-600 leading-relaxed">
                    Show the complete trucking workflow through a connected, automated visual journey.
                </p>
            </div>

            <!-- 6-Step Modern Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                
                <!-- Step 1 -->
                <div class="rounded-xl bg-white p-7 border border-slate-200 shadow-sm flex flex-col justify-between hover:border-[#F28C28]/50 hover:shadow-md transition-all group">
                    <div>
                        <div class="flex items-center justify-between mb-5">
                            <span class="h-10 w-10 rounded-lg bg-orange-50 border border-orange-200/80 text-[#F28C28] flex items-center justify-center text-sm font-bold group-hover:scale-105 transition-transform">
                                <i class="fa-solid fa-magnifying-glass-location"></i>
                            </span>
                            <span class="font-mono text-xs font-black px-2 py-0.5 rounded bg-orange-100 text-[#F28C28]">01</span>
                        </div>
                        <h3 class="font-heading text-lg font-bold text-[#101C2C] mb-2">
                            Find and manage load opportunities
                        </h3>
                        <p class="text-slate-600 text-sm leading-relaxed">
                            Organize contract freight and spot board opportunities with instant lane profitability metrics and cost floor verification.
                        </p>
                    </div>
                    <div class="mt-6 pt-3 border-t border-slate-100 text-xs font-bold text-[#F28C28]">
                        Lane Analysis & Matching
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="rounded-xl bg-white p-7 border border-slate-200 shadow-sm flex flex-col justify-between hover:border-[#F28C28]/50 hover:shadow-md transition-all group">
                    <div>
                        <div class="flex items-center justify-between mb-5">
                            <span class="h-10 w-10 rounded-lg bg-orange-50 border border-orange-200/80 text-[#F28C28] flex items-center justify-center text-sm font-bold group-hover:scale-105 transition-transform">
                                <i class="fa-solid fa-handshake"></i>
                            </span>
                            <span class="font-mono text-xs font-black px-2 py-0.5 rounded bg-orange-100 text-[#F28C28]">02</span>
                        </div>
                        <h3 class="font-heading text-lg font-bold text-[#101C2C] mb-2">
                            Coordinate broker communication
                        </h3>
                        <p class="text-slate-600 text-sm leading-relaxed">
                            Communicate with brokers efficiently, verify broker credit ratings, and execute rate confirmations digitally without delays.
                        </p>
                    </div>
                    <div class="mt-6 pt-3 border-t border-slate-100 text-xs font-bold text-[#F28C28]">
                        Digital Rate Confirmation
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="rounded-xl bg-white p-7 border border-slate-200 shadow-sm flex flex-col justify-between hover:border-[#F28C28]/50 hover:shadow-md transition-all group">
                    <div>
                        <div class="flex items-center justify-between mb-5">
                            <span class="h-10 w-10 rounded-lg bg-orange-50 border border-orange-200/80 text-[#F28C28] flex items-center justify-center text-sm font-bold group-hover:scale-105 transition-transform">
                                <i class="fa-solid fa-route"></i>
                            </span>
                            <span class="font-mono text-xs font-black px-2 py-0.5 rounded bg-orange-100 text-[#F28C28]">03</span>
                        </div>
                        <h3 class="font-heading text-lg font-bold text-[#101C2C] mb-2">
                            Dispatch drivers and manage loads
                        </h3>
                        <p class="text-slate-600 text-sm leading-relaxed">
                            Assign equipment based on driver hours and location. Dispatch digital load manifests directly to the driver mobile application.
                        </p>
                    </div>
                    <div class="mt-6 pt-3 border-t border-slate-100 text-xs font-bold text-[#F28C28]">
                        Mobile Driver Dispatch
                    </div>
                </div>

                <!-- Step 4 -->
                <div class="rounded-xl bg-white p-7 border border-slate-200 shadow-sm flex flex-col justify-between hover:border-[#F28C28]/50 hover:shadow-md transition-all group">
                    <div>
                        <div class="flex items-center justify-between mb-5">
                            <span class="h-10 w-10 rounded-lg bg-orange-50 border border-orange-200/80 text-[#F28C28] flex items-center justify-center text-sm font-bold group-hover:scale-105 transition-transform">
                                <i class="fa-solid fa-file-shield"></i>
                            </span>
                            <span class="font-mono text-xs font-black px-2 py-0.5 rounded bg-orange-100 text-[#F28C28]">04</span>
                        </div>
                        <h3 class="font-heading text-lg font-bold text-[#101C2C] mb-2">
                            Monitor deliveries and documentation
                        </h3>
                        <p class="text-slate-600 text-sm leading-relaxed">
                            Track transit progress, capture dock arrival times, and allow drivers to scan signed BOLs and PODs immediately upon delivery.
                        </p>
                    </div>
                    <div class="mt-6 pt-3 border-t border-slate-100 text-xs font-bold text-[#F28C28]">
                        Instant POD Scanning
                    </div>
                </div>

                <!-- Step 5 -->
                <div class="rounded-xl bg-white p-7 border border-slate-200 shadow-sm flex flex-col justify-between hover:border-[#F28C28]/50 hover:shadow-md transition-all group">
                    <div>
                        <div class="flex items-center justify-between mb-5">
                            <span class="h-10 w-10 rounded-lg bg-orange-50 border border-orange-200/80 text-[#F28C28] flex items-center justify-center text-sm font-bold group-hover:scale-105 transition-transform">
                                <i class="fa-solid fa-file-invoice-dollar"></i>
                            </span>
                            <span class="font-mono text-xs font-black px-2 py-0.5 rounded bg-orange-100 text-[#F28C28]">05</span>
                        </div>
                        <h3 class="font-heading text-lg font-bold text-[#101C2C] mb-2">
                            Manage billing and invoicing
                        </h3>
                        <p class="text-slate-600 text-sm leading-relaxed">
                            Automatically bundle rate confirmations, audited PODs, and accessorials into professional carrier invoices ready for factoring.
                        </p>
                    </div>
                    <div class="mt-6 pt-3 border-t border-slate-100 text-xs font-bold text-[#F28C28]">
                        Factoring Ready Invoices
                    </div>
                </div>

                <!-- Step 6 -->
                <div class="rounded-xl bg-white p-7 border border-slate-200 shadow-sm flex flex-col justify-between hover:border-[#F28C28]/50 hover:shadow-md transition-all group">
                    <div>
                        <div class="flex items-center justify-between mb-5">
                            <span class="h-10 w-10 rounded-lg bg-orange-50 border border-orange-200/80 text-[#F28C28] flex items-center justify-center text-sm font-bold group-hover:scale-105 transition-transform">
                                <i class="fa-solid fa-money-check-dollar"></i>
                            </span>
                            <span class="font-mono text-xs font-black px-2 py-0.5 rounded bg-orange-100 text-[#F28C28]">06</span>
                        </div>
                        <h3 class="font-heading text-lg font-bold text-[#101C2C] mb-2">
                            Complete driver settlements
                        </h3>
                        <p class="text-slate-600 text-sm leading-relaxed">
                            Generate accurate settlement statements for company drivers and owner-operators with fuel card deductions and payroll exports.
                        </p>
                    </div>
                    <div class="mt-6 pt-3 border-t border-slate-100 text-xs font-bold text-[#F28C28]">
                        Automated Settlement Ledger
                    </div>
                </div>

            </div>
        </div>
    </section>


    <!-- ========================================================================= -->
    <!-- 5. WHY LOGIMIND (High Contrast Value Cards)                               -->
    <!-- ========================================================================= -->
    <section id="why-logimind" class="py-24 lg:py-32 bg-white">
        <div class="w-[90%] max-w-[1600px] mx-auto">
            
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs font-bold uppercase tracking-widest text-[#F28C28]">
                    Operational Impact
                </span>
                <h2 class="font-heading text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#101C2C] tracking-tight mt-2">
                    Built Around the Way Trucking Really Works.
                </h2>
                <p class="mt-4 text-base sm:text-lg text-slate-600 leading-relaxed">
                    Designed to eliminate the everyday chaos of whiteboards, endless emails, and disconnected tools.
                </p>
            </div>

            <!-- 6 Value Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                
                <div class="rounded-xl p-7 bg-[#FAFAFA] border border-slate-200 shadow-sm hover:border-[#F28C28]/40 hover:shadow-md transition-all">
                    <div class="h-10 w-10 rounded-lg bg-[#101C2C] text-[#F28C28] flex items-center justify-center text-sm mb-5 shadow-xs">
                        <i class="fa-solid fa-eye"></i>
                    </div>
                    <h3 class="font-heading text-lg font-bold text-[#101C2C] mb-2">
                        Complete Operational Visibility
                    </h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Gain full transparency across your fleet, load statuses, driver schedules, and revenue metrics in one clear view.
                    </p>
                </div>

                <div class="rounded-xl p-7 bg-[#FAFAFA] border border-slate-200 shadow-sm hover:border-[#F28C28]/40 hover:shadow-md transition-all">
                    <div class="h-10 w-10 rounded-lg bg-[#101C2C] text-[#F28C28] flex items-center justify-center text-sm mb-5 shadow-xs">
                        <i class="fa-solid fa-network-wired"></i>
                    </div>
                    <h3 class="font-heading text-lg font-bold text-[#101C2C] mb-2">
                        Connected Fleet Management
                    </h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Connect dispatchers, drivers on the road, safety teams, and accounting into one synchronized workflow.
                    </p>
                </div>

                <div class="rounded-xl p-7 bg-[#FAFAFA] border border-slate-200 shadow-sm hover:border-[#F28C28]/40 hover:shadow-md transition-all">
                    <div class="h-10 w-10 rounded-lg bg-[#101C2C] text-[#F28C28] flex items-center justify-center text-sm mb-5 shadow-xs">
                        <i class="fa-solid fa-sliders"></i>
                    </div>
                    <h3 class="font-heading text-lg font-bold text-[#101C2C] mb-2">
                        Simplified Dispatch Operations
                    </h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Coordinate loads and drivers with simple, intuitive controls that eliminate repetitive manual entries.
                    </p>
                </div>

                <div class="rounded-xl p-7 bg-[#FAFAFA] border border-slate-200 shadow-sm hover:border-[#F28C28]/40 hover:shadow-md transition-all">
                    <div class="h-10 w-10 rounded-lg bg-[#101C2C] text-[#F28C28] flex items-center justify-center text-sm mb-5 shadow-xs">
                        <i class="fa-solid fa-folder-tree"></i>
                    </div>
                    <h3 class="font-heading text-lg font-bold text-[#101C2C] mb-2">
                        Organized Documentation
                    </h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Keep rate confirmations, bills of lading, and delivery receipts organized and instantly accessible whenever needed.
                    </p>
                </div>

                <div class="rounded-xl p-7 bg-[#FAFAFA] border border-slate-200 shadow-sm hover:border-[#F28C28]/40 hover:shadow-md transition-all">
                    <div class="h-10 w-10 rounded-lg bg-[#101C2C] text-[#F28C28] flex items-center justify-center text-sm mb-5 shadow-xs">
                        <i class="fa-solid fa-comments"></i>
                    </div>
                    <h3 class="font-heading text-lg font-bold text-[#101C2C] mb-2">
                        Smarter Broker Communication
                    </h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Respond quickly to broker requests, share automated status updates, and build stronger, long-term broker partnerships.
                    </p>
                </div>

                <div class="rounded-xl p-7 bg-[#FAFAFA] border border-slate-200 shadow-sm hover:border-[#F28C28]/40 hover:shadow-md transition-all">
                    <div class="h-10 w-10 rounded-lg bg-[#101C2C] text-[#F28C28] flex items-center justify-center text-sm mb-5 shadow-xs">
                        <i class="fa-solid fa-receipt"></i>
                    </div>
                    <h3 class="font-heading text-lg font-bold text-[#101C2C] mb-2">
                        Streamlined Billing Workflows
                    </h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Accelerate cash flow with rapid invoice generation and direct integration with your freight factoring partners.
                    </p>
                </div>

            </div>
        </div>
    </section>


    <!-- ========================================================================= -->
    <!-- 6. DESIGNED FOR TRUCKING BUSINESSES (3 Audience Cards)                    -->
    <!-- ========================================================================= -->
    <section id="solutions" class="py-24 lg:py-32 bg-[#FAFAFA] border-t border-slate-200">
        <div class="w-[90%] max-w-[1600px] mx-auto">
            
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs font-bold uppercase tracking-widest text-[#F28C28]">
                    Roles & Workflows
                </span>
                <h2 class="font-heading text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#101C2C] tracking-tight mt-2">
                    Made for the People Who Keep Freight Moving.
                </h2>
                <p class="mt-4 text-base sm:text-lg text-slate-600 leading-relaxed">
                    Designed specifically for the dedicated professionals driving American trucking operations forward every day.
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Fleet Owners -->
                <div class="rounded-xl bg-white border border-slate-200 p-8 flex flex-col justify-between shadow-sm hover:border-[#F28C28]/40 hover:shadow-md transition-all group">
                    <div>
                        <div class="h-10 w-10 rounded-lg bg-orange-50 border border-orange-200/80 text-[#F28C28] flex items-center justify-center text-lg mb-5 group-hover:scale-105 transition-transform">
                            <i class="fa-solid fa-chart-line"></i>
                        </div>
                        <h3 class="font-heading text-xl font-bold text-[#101C2C] mb-2">
                            Fleet Owners
                        </h3>
                        <blockquote class="text-sm text-slate-700 italic border-l-2 border-[#F28C28] pl-3 mb-4 font-medium">
                            "Gain better visibility into your fleet, loads, and business operations."
                        </blockquote>
                        <p class="text-slate-600 text-xs leading-relaxed mb-6">
                            Make confident business decisions with clear metrics on revenue per truck, asset utilization, and total operating margins.
                        </p>
                    </div>
                    <div class="pt-4 border-t border-slate-100">
                        <a href="{{ route('register') }}" class="text-xs font-bold text-[#F28C28] hover:text-[#E07B18] flex items-center gap-1.5 transition-colors">
                            <span>Schedule Fleet Owner Walkthrough</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                </div>

                <!-- Dispatch Teams -->
                <div class="rounded-xl bg-white border border-slate-200 p-8 flex flex-col justify-between shadow-sm hover:border-[#F28C28]/40 hover:shadow-md transition-all group">
                    <div>
                        <div class="h-10 w-10 rounded-lg bg-orange-50 border border-orange-200/80 text-[#F28C28] flex items-center justify-center text-lg mb-5 group-hover:scale-105 transition-transform">
                            <i class="fa-solid fa-headset"></i>
                        </div>
                        <h3 class="font-heading text-xl font-bold text-[#101C2C] mb-2">
                            Dispatch Teams
                        </h3>
                        <blockquote class="text-sm text-slate-700 italic border-l-2 border-[#F28C28] pl-3 mb-4 font-medium">
                            "Coordinate loads, drivers, and daily activities with greater clarity."
                        </blockquote>
                        <p class="text-slate-600 text-xs leading-relaxed mb-6">
                            Manage more loads with less stress, eliminate manual check calls, and keep drivers moving with clear, turn-by-turn mobile dispatch.
                        </p>
                    </div>
                    <div class="pt-4 border-t border-slate-100">
                        <a href="{{ route('register') }}" class="text-xs font-bold text-[#F28C28] hover:text-[#E07B18] flex items-center gap-1.5 transition-colors">
                            <span>See Dispatch Tools</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                </div>

                <!-- Operations Managers -->
                <div class="rounded-xl bg-white border border-slate-200 p-8 flex flex-col justify-between shadow-sm hover:border-[#F28C28]/40 hover:shadow-md transition-all group">
                    <div>
                        <div class="h-10 w-10 rounded-lg bg-orange-50 border border-orange-200/80 text-[#F28C28] flex items-center justify-center text-lg mb-5 group-hover:scale-105 transition-transform">
                            <i class="fa-solid fa-diagram-project"></i>
                        </div>
                        <h3 class="font-heading text-xl font-bold text-[#101C2C] mb-2">
                            Operations Managers
                        </h3>
                        <blockquote class="text-sm text-slate-700 italic border-l-2 border-[#F28C28] pl-3 mb-4 font-medium">
                            "Bring communication, documentation, and operational workflows together."
                        </blockquote>
                        <p class="text-slate-600 text-xs leading-relaxed mb-6">
                            Ensure regulatory compliance, audit documentation effortlessly, and maintain a seamless bridge between dispatch and accounting.
                        </p>
                    </div>
                    <div class="pt-4 border-t border-slate-100">
                        <a href="{{ route('register') }}" class="text-xs font-bold text-[#F28C28] hover:text-[#E07B18] flex items-center gap-1.5 transition-colors">
                            <span>Explore Operations Suite</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </section>


    <!-- ========================================================================= -->
    <!-- 7. FINAL CALL TO ACTION (Deep Navy with Ambient Orange Glow)              -->
    <!-- ========================================================================= -->
    <section class="py-24 bg-[#101C2C] bg-[radial-gradient(ellipse_80%_80%_at_50%_-20%,rgba(242,140,40,0.22),rgba(255,255,255,0))] text-white relative overflow-hidden border-t border-[#1E314B]">
        <div class="w-[90%] max-w-[1600px] mx-auto text-center">
            <div class="max-w-3xl mx-auto">
                
                <span class="text-xs font-bold uppercase tracking-widest text-[#F28C28]">
                    Ready to Move Forward
                </span>

                <h2 class="font-heading text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight mt-3 text-white leading-tight">
                    Your Fleet Deserves a <span class="text-[#F28C28]">Smarter Way Forward.</span>
                </h2>

                <p class="mt-5 text-base sm:text-lg text-slate-300 leading-relaxed max-w-xl mx-auto font-normal">
                    Bring your loads, drivers, communication, and operations together with LogiMind.
                </p>

                <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3.5">
                    <a href="{{ route('register') }}" 
                       class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-4 rounded-xl bg-[#F28C28] hover:bg-[#E07B18] text-white text-sm font-bold shadow-xl shadow-orange-500/30 transition-all hover:translate-y-[-1px]">
                        <span>Book Your Demo</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>

                    <a href="#platform" 
                       class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-7 py-4 rounded-xl bg-white/10 hover:bg-white/15 text-white text-sm font-semibold border border-white/20 transition-all">
                        <span>Explore LogiMind</span>
                    </a>
                </div>

                <div class="mt-12 flex flex-wrap items-center justify-center gap-8 text-xs font-semibold text-slate-300">
                    <span class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-[#F28C28]"></i>
                        FMCSA & DOT Compliant
                    </span>
                    <span class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-[#F28C28]"></i>
                        256-Bit Financial Encryption
                    </span>
                    <span class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-[#F28C28]"></i>
                        Dedicated US Carrier Support
                    </span>
                </div>

            </div>
        </div>
    </section>


    <!-- ========================================================================= -->
    <!-- 8. FOOTER                                                                 -->
    <!-- ========================================================================= -->
    <footer class="bg-white text-slate-600 border-t border-slate-200 pt-16 pb-12">
        <div class="w-[90%] max-w-[1600px] mx-auto">
            <div class="grid grid-cols-2 md:grid-cols-5 gap-8 mb-12">
                
                <!-- Brand Description Col -->
                <div class="col-span-2">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#101C2C] text-[#F28C28]">
                            <i class="fa-solid fa-truck-moving text-xs"></i>
                        </div>
                        <span class="font-heading text-lg font-bold tracking-tight text-[#101C2C]">
                            LogiMind
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-500 leading-relaxed max-w-sm mb-6">
                        An intelligent operational platform that helps trucking businesses manage loads, dispatch, broker communication, and fleet operations.
                    </p>
                    <div class="flex items-center space-x-2.5 text-sm">
                        <a href="https://linkedin.com" target="_blank" class="h-8 w-8 rounded-lg bg-slate-100 hover:bg-orange-50 hover:text-[#F28C28] text-slate-600 flex items-center justify-center transition-colors">
                            <i class="fa-brands fa-linkedin-in text-xs"></i>
                        </a>
                        <a href="https://twitter.com" target="_blank" class="h-8 w-8 rounded-lg bg-slate-100 hover:bg-orange-50 hover:text-[#F28C28] text-slate-600 flex items-center justify-center transition-colors">
                            <i class="fa-brands fa-x-twitter text-xs"></i>
                        </a>
                        <a href="https://youtube.com" target="_blank" class="h-8 w-8 rounded-lg bg-slate-100 hover:bg-orange-50 hover:text-[#F28C28] text-slate-600 flex items-center justify-center transition-colors">
                            <i class="fa-brands fa-youtube text-xs"></i>
                        </a>
                    </div>
                </div>

                <!-- Platform Col -->
                <div>
                    <h4 class="font-heading text-xs font-bold uppercase tracking-wider text-[#101C2C] mb-3.5">Platform</h4>
                    <ul class="space-y-2 text-xs sm:text-sm text-slate-500 font-medium">
                        <li><a href="#platform" class="hover:text-[#F28C28] transition-colors">Core TMS</a></li>
                        <li><a href="#platform" class="hover:text-[#F28C28] transition-colors">Broker Automation</a></li>
                        <li><a href="#platform" class="hover:text-[#F28C28] transition-colors">Communication Intelligence</a></li>
                    </ul>
                </div>

                <!-- Solutions Col -->
                <div>
                    <h4 class="font-heading text-xs font-bold uppercase tracking-wider text-[#101C2C] mb-3.5">Solutions</h4>
                    <ul class="space-y-2 text-xs sm:text-sm text-slate-500 font-medium">
                        <li><a href="#solutions" class="hover:text-[#F28C28] transition-colors">Fleet Owners</a></li>
                        <li><a href="#solutions" class="hover:text-[#F28C28] transition-colors">Dispatch Teams</a></li>
                        <li><a href="#solutions" class="hover:text-[#F28C28] transition-colors">Operations Managers</a></li>
                    </ul>
                </div>

                <!-- Company & Resources Col -->
                <div>
                    <h4 class="font-heading text-xs font-bold uppercase tracking-wider text-[#101C2C] mb-3.5">Company</h4>
                    <ul class="space-y-2 text-xs sm:text-sm text-slate-500 font-medium">
                        <li><a href="{{ route('register') }}" class="hover:text-[#F28C28] transition-colors">About Us</a></li>
                        <li><a href="{{ route('register') }}" class="hover:text-[#F28C28] transition-colors">Contact</a></li>
                        <li><a href="{{ route('register') }}" class="hover:text-[#F28C28] transition-colors">Book a Demo</a></li>
                        <li><a href="{{ route('register') }}" class="hover:text-[#F28C28] transition-colors">Help Center</a></li>
                        <li><a href="{{ route('register') }}" class="hover:text-[#F28C28] transition-colors">FAQs</a></li>
                    </ul>
                </div>

            </div>

            <!-- Bottom Line -->
            <div class="pt-6 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                <div>
                    © 2026 LogiMind Technologies, Inc. All rights reserved.
                </div>
                <div class="flex items-center space-x-5">
                    <a href="#" class="hover:text-[#F28C28] transition-colors">Privacy Policy</a>
                    <a href="#" class="hover:text-[#F28C28] transition-colors">Terms of Service</a>
                    <a href="#" class="hover:text-[#F28C28] transition-colors">FMCSA Compliance</a>
                </div>
            </div>
        </div>
    </footer>


    <!-- ========================================================================= -->
    <!-- 9. INTERACTIVE DEMO BOOKING MODAL                                         -->
    <!-- ========================================================================= -->
    <div x-show="demoModalOpen" 
         x-cloak 
         class="fixed inset-0 z-[90] overflow-y-auto" 
         aria-labelledby="modal-title" 
         role="dialog" 
         aria-modal="true">
        
        <div x-show="demoModalOpen"
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"
             @click="demoModalOpen = false"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div x-show="demoModalOpen"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="relative transform overflow-hidden rounded-2xl bg-white border border-slate-200 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-md p-6 sm:p-8">
                
                <button @click="demoModalOpen = false" 
                        class="absolute top-4 right-4 h-8 w-8 rounded-lg bg-slate-100 text-slate-500 hover:text-slate-800 flex items-center justify-center cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>

                <div class="mb-4">
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-orange-50 text-[#F28C28] text-[11px] font-bold uppercase tracking-wider mb-2">
                        LogiMind Walkthrough
                    </div>
                    <h3 class="font-heading text-xl font-extrabold text-[#101C2C]">Book a Live Demo</h3>
                    <p class="text-xs text-slate-500 mt-1">Discover how LogiMind streamlines your operations</p>
                </div>

                <template x-if="!demoSubmitted">
                    <form @submit.prevent="submitDemoForm" class="space-y-3.5 mt-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name</label>
                            <input type="text" x-model="demoForm.name" required placeholder="Marcus Vance"
                                   class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-[#F28C28] focus:ring-1 focus:ring-[#F28C28] focus:outline-none">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Work Email</label>
                                <input type="email" x-model="demoForm.email" required placeholder="marcus@carrier.com"
                                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-[#F28C28] focus:ring-1 focus:ring-[#F28C28] focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Phone</label>
                                <input type="tel" x-model="demoForm.phone" placeholder="(555) 234-5678"
                                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-[#F28C28] focus:ring-1 focus:ring-[#F28C28] focus:outline-none">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Company</label>
                                <input type="text" x-model="demoForm.company" required placeholder="Vance Transport LLC"
                                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-[#F28C28] focus:ring-1 focus:ring-[#F28C28] focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Fleet Size</label>
                                <select x-model="demoForm.fleet_size" 
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-[#F28C28] focus:ring-1 focus:ring-[#F28C28] focus:outline-none">
                                    <option value="1-10">1 - 10 Trucks</option>
                                    <option value="11-50">11 - 50 Trucks</option>
                                    <option value="51-200">51 - 200 Trucks</option>
                                    <option value="200+">200+ Trucks</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Product of Interest</label>
                            <select x-model="demoForm.interest" 
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-[#F28C28] focus:ring-1 focus:ring-[#F28C28] focus:outline-none">
                                <option value="Full Platform Demo">Full Platform Demo</option>
                                <option value="Core TMS">Core TMS</option>
                                <option value="Broker Automation">Outbound Broker Automation</option>
                                <option value="Communication Intelligence">Inbound Communication Intelligence</option>
                            </select>
                        </div>
                        <button type="submit" 
                                :disabled="demoLoading"
                                class="w-full py-3 rounded-xl bg-[#F28C28] hover:bg-[#E07B18] text-white font-bold text-sm shadow-md shadow-orange-500/25 transition-all flex items-center justify-center gap-2 cursor-pointer mt-3">
                            <span x-show="!demoLoading">Schedule Fleet Demo</span>
                            <span x-show="demoLoading" class="inline-flex items-center gap-2">
                                <i class="fa-solid fa-spinner animate-spin"></i> Submitting...
                            </span>
                        </button>
                    </form>
                </template>

                <template x-if="demoSubmitted">
                    <div class="py-6 text-center space-y-3">
                        <div class="h-12 w-12 rounded-full bg-orange-50 text-[#F28C28] flex items-center justify-center mx-auto text-xl border border-orange-200">
                            <i class="fa-solid fa-check"></i>
                        </div>
                        <h4 class="font-heading text-base font-bold text-[#101C2C]">Demo Request Received</h4>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Thank you! A LogiMind fleet specialist will contact you within 1 business day to schedule your walkthrough.
                        </p>
                        <button @click="demoModalOpen = false; demoSubmitted = false" 
                                class="px-5 py-2.5 rounded-lg bg-[#101C2C] text-white text-xs font-bold hover:bg-[#202B36] transition-colors mt-2 cursor-pointer">
                            Close
                        </button>
                    </div>
                </template>

            </div>
        </div>
    </div>

</body>
</html>