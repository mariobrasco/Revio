<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Revio · Masuk atau Daftar')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Open+Sans:wght@400;500;600;700&family=Raleway:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-[#0F172A] min-h-screen font-sans">
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
        <!-- Left Brand Panel (Solid Deep Slate Navy, Zero Gradients/Orbs) -->
        <section class="lg:col-span-5 bg-[#0F172A] text-white p-8 sm:p-12 lg:p-14 flex flex-col justify-between">
            <div>
                <a href="{{ route('home') }}" class="inline-flex items-center">
                    <x-revio-logo variant="light" size="md" />
                </a>

                <h1 class="mt-10 font-heading font-extrabold text-3xl sm:text-4xl leading-tight tracking-tight">
                    Audit kode asinkron dengan dana escrow terlindung.
                </h1>
                <p class="mt-4 text-sm sm:text-base text-slate-300 leading-relaxed max-w-md">
                    Developer mengunci bounty saat mengunggah proyek, Expert mengirimkan temuan terstruktur, dan dana cair otomatis setelah hasil review divalidasi.
                </p>
            </div>

            <div class="mt-10 pt-8 border-t border-slate-800 space-y-4">
                <div class="grid grid-cols-3 gap-3 text-xs">
                    <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-3">
                        <span class="block text-slate-400">1. Input</span>
                        <span class="mt-1 block font-semibold text-white">Kunci Bounty</span>
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-3">
                        <span class="block text-slate-400">2. Review</span>
                        <span class="mt-1 block font-semibold text-white">Audit Expert</span>
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-3">
                        <span class="block text-slate-400">3. Output</span>
                        <span class="mt-1 block font-semibold text-white">Cair &amp; Reputasi</span>
                    </div>
                </div>
                <p class="text-xs text-slate-400">
                    Komisi platform transparan 2,5% &middot; <a href="{{ route('home') }}" class="text-white underline underline-offset-4 hover:text-slate-200">Kembali ke Marketplace</a>
                </p>
            </div>
        </section>

        <!-- Right Form Panel -->
        <section class="lg:col-span-7 flex items-center justify-center p-6 sm:p-12 bg-[#F8FAFC]">
            <div class="w-full max-w-md bg-white border border-slate-200 rounded-2xl p-6 sm:p-8">
                <div class="grid grid-cols-2 border-b border-slate-200 mb-6">
                    <a
                        href="{{ route('login') }}"
                        class="pb-3 text-center text-sm font-semibold border-b-2 transition-colors {{ request()->routeIs('login') ? 'border-[#0F172A] text-[#0F172A]' : 'border-transparent text-slate-500 hover:text-[#0F172A]' }}"
                    >
                        Masuk
                    </a>
                    <a
                        href="{{ route('register') }}"
                        class="pb-3 text-center text-sm font-semibold border-b-2 transition-colors {{ request()->routeIs('register') ? 'border-[#0F172A] text-[#0F172A]' : 'border-transparent text-slate-500 hover:text-[#0F172A]' }}"
                    >
                        Daftar Akun
                    </a>
                </div>

                @yield('content')
            </div>
        </section>
    </div>

    @if(session('toast_ok'))
        <div id="toastBanner" role="status" class="fixed bottom-5 right-5 z-50 max-w-md rounded-xl border border-emerald-200 bg-[#ECFDF5] px-4 py-3 text-sm font-medium text-[#047857] shadow-lg">
            {{ session('toast_ok') }}
        </div>
    @elseif(session('toast_err'))
        <div id="toastBanner" role="alert" class="fixed bottom-5 right-5 z-50 max-w-md rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700 shadow-lg">
            {{ session('toast_err') }}
        </div>
    @endif

    <script>
        setTimeout(() => document.getElementById('toastBanner')?.remove(), 4500);
    </script>
</body>
</html>
