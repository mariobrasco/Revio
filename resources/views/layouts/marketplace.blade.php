<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Revio · Marketplace Code Review & Escrow Bounty')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Open+Sans:wght@400;500;600;700&family=Raleway:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-[#0F172A] min-h-screen flex flex-col font-sans">
    @include('layouts.partials.marketplace-header')

    <main class="flex-1">
        @if($errors->any())
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                    <p class="font-semibold">Periksa kembali input Anda:</p>
                    <ul class="mt-1 list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    @include('layouts.partials.marketplace-footer')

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
        function openMobileDrawer() {
            const drawer = document.getElementById('mobileMarketplaceDrawer');
            const btn = document.getElementById('mobileNavOpenBtn');
            if (drawer) drawer.classList.remove('hidden');
            if (btn) btn.setAttribute('aria-expanded', 'true');
        }
        function closeMobileDrawer() {
            const drawer = document.getElementById('mobileMarketplaceDrawer');
            const btn = document.getElementById('mobileNavOpenBtn');
            if (drawer) drawer.classList.add('hidden');
            if (btn) {
                btn.setAttribute('aria-expanded', 'false');
                btn.focus();
            }
        }
        function toggleProfileDropdown() {
            const menu = document.getElementById('profileDropdownMenu');
            const btn = document.getElementById('profileDropdownBtn');
            if (!menu || !btn) return;
            const isHidden = menu.classList.contains('hidden');
            menu.classList.toggle('hidden');
            btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        }
        document.addEventListener('click', (event) => {
            const wrapper = document.getElementById('profileDropdownWrapper');
            const menu = document.getElementById('profileDropdownMenu');
            const btn = document.getElementById('profileDropdownBtn');
            if (wrapper && menu && !wrapper.contains(event.target)) {
                menu.classList.add('hidden');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                const drawer = document.getElementById('mobileMarketplaceDrawer');
                if (drawer && !drawer.classList.contains('hidden')) {
                    closeMobileDrawer();
                }
                const menu = document.getElementById('profileDropdownMenu');
                const btn = document.getElementById('profileDropdownBtn');
                if (menu && !menu.classList.contains('hidden')) {
                    menu.classList.add('hidden');
                    if (btn) btn.setAttribute('aria-expanded', 'false');
                }
            }
        });
        setTimeout(() => document.getElementById('toastBanner')?.remove(), 4500);
    </script>
    @stack('scripts')
</body>
</html>
