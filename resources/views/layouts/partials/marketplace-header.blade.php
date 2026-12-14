@php
    $user = auth()->user();
    $currentCat = request()->query('cat', 'all');
    $currentType = request()->query('type', 'all');
    $isPremiumFilter = request()->boolean('premium');
    $isBrowseRoute = request()->routeIs('marketplace.browse');
@endphp

<header class="sticky top-0 z-40 bg-white border-b border-slate-200 noprint">
    <!-- Top Sticky Navigation Bar -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
        <!-- Left: Logo + Mobile Menu Trigger -->
        <div class="flex items-center gap-3 shrink-0">
            <button
                type="button"
                id="mobileNavOpenBtn"
                aria-label="Buka menu navigasi"
                aria-expanded="false"
                aria-controls="mobileMarketplaceDrawer"
                onclick="openMobileDrawer()"
                class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 transition-colors"
            >
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>
            <a href="{{ route('home') }}" aria-label="Revio Beranda" class="inline-flex items-center">
                <x-revio-logo size="md" />
            </a>
        </div>

        <!-- Center: Global Search Bar -->
        <form action="{{ route('marketplace.browse') }}" method="GET" class="hidden md:flex flex-1 max-w-xl">
            <label for="global-marketplace-search" class="sr-only">Cari Expert, skill, atau bounty</label>
            <div class="relative w-full">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 6.05 6.05a7.5 7.5 0 0 0 10.6 10.6Z" />
                    </svg>
                </span>
                <input
                    id="global-marketplace-search"
                    name="q"
                    type="search"
                    value="{{ request()->query('q', '') }}"
                    placeholder="Cari Expert, keahlian (JavaScript, Python), atau bounty…"
                    class="w-full pl-9 pr-20 py-2 text-sm bg-slate-100 border border-transparent rounded-lg text-[#0F172A] placeholder:text-slate-500 focus:bg-white focus:border-[#2563EB] focus:outline-none transition-colors"
                >
                <button
                    type="submit"
                    class="absolute right-1.5 top-1/2 -translate-y-1/2 px-3 py-1 rounded-md text-xs font-semibold text-slate-700 hover:bg-slate-200 transition-colors"
                >
                    Cari
                </button>
            </div>
        </form>

        <!-- Right: Context-Aware Controls -->
        <div class="flex items-center gap-2 sm:gap-3 shrink-0">
            @guest
                <nav class="hidden lg:flex items-center gap-5 mr-2 text-sm font-medium text-slate-700">
                    <a href="{{ route('marketplace.browse', ['type' => 'experts']) }}" class="hover:text-[#2563EB] transition-colors {{ $isBrowseRoute && $currentType === 'experts' ? 'text-[#2563EB] font-semibold' : '' }}">
                        Eksplorasi Expert
                    </a>
                    <a href="{{ route('marketplace.browse', ['type' => 'bounties']) }}" class="hover:text-[#2563EB] transition-colors {{ $isBrowseRoute && $currentType === 'bounties' ? 'text-[#2563EB] font-semibold' : '' }}">
                        Bounty Terbuka
                    </a>
                    <a href="{{ route('home') }}#cara-kerja-escrow" class="hover:text-[#2563EB] transition-colors">
                        Cara Kerja Escrow
                    </a>
                </nav>
                <a href="{{ route('login') }}" class="px-3.5 py-2 text-sm font-semibold text-[#0F172A] hover:text-[#2563EB] transition-colors">
                    Masuk
                </a>
                <a href="{{ route('register') }}" class="px-4 py-2 text-sm font-semibold bg-[#0F172A] text-white hover:bg-slate-800 rounded-lg transition-colors">
                    Daftar
                </a>
            @else
                <nav class="hidden lg:flex items-center gap-4 text-sm font-medium text-slate-700">
                    @if($user->role === 'Developer')
                        <a href="{{ route('developer.projects.index') }}" class="hover:text-[#2563EB] transition-colors">Proyek Saya</a>
                        <a href="{{ route('developer.projects.create') }}" class="hover:text-[#2563EB] transition-colors">Unggah Proyek</a>
                    @elseif($user->role === 'Expert')
                        <a href="{{ route('expert.showcase.index') }}" class="hover:text-[#2563EB] transition-colors">Showcase</a>
                        <a href="{{ route('expert.claims.index') }}" class="hover:text-[#2563EB] transition-colors">Klaim &amp; Review</a>
                    @elseif($user->role === 'Perusahaan')
                        <a href="{{ route('company.talent.index') }}" class="hover:text-[#2563EB] transition-colors">Direktori Talenta</a>
                    @elseif($user->role === 'Admin')
                        <a href="{{ route('admin.escrow.index') }}" class="hover:text-[#2563EB] transition-colors">Pengawasan Escrow</a>
                        <a href="{{ route('admin.users.index') }}" class="hover:text-[#2563EB] transition-colors">Pengguna</a>
                    @endif
                </nav>

                @if(in_array($user->role, ['Developer', 'Expert'], true))
                    <a
                        href="{{ $user->role === 'Developer' ? route('developer.projects.index') : route('expert.claims.index') }}"
                        class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-100 border border-slate-200 text-xs font-semibold text-[#0F172A] hover:border-slate-400 transition-colors tabular-nums"
                    >
                        <span class="text-slate-500 font-normal">Saldo:</span>
                        Rp {{ number_format($user->balance, 0, ',', '.') }}
                    </a>
                @endif

                <!-- Profile Dropdown -->
                <div class="relative" id="profileDropdownWrapper">
                    <button
                        type="button"
                        id="profileDropdownBtn"
                        aria-expanded="false"
                        aria-haspopup="true"
                        onclick="toggleProfileDropdown()"
                        class="inline-flex items-center gap-2 pl-1.5 pr-2.5 py-1 rounded-full border border-slate-200 hover:border-slate-400 bg-white transition-colors"
                    >
                        <span class="w-7 h-7 rounded-full bg-[#0F172A] text-white text-xs font-bold flex items-center justify-center">
                            {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                        </span>
                        <span class="hidden sm:inline text-xs font-semibold text-[#0F172A] max-w-[110px] truncate">{{ $user->name }}</span>
                        <svg class="w-3.5 h-3.5 text-slate-500" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 8 4 4 4-4" />
                        </svg>
                    </button>

                    <div
                        id="profileDropdownMenu"
                        class="hidden absolute right-0 mt-2 w-56 bg-white border border-slate-200 rounded-xl shadow-lg py-1.5 z-50"
                        role="menu"
                    >
                        <div class="px-3.5 py-2 border-b border-slate-100">
                            <p class="text-xs font-semibold text-[#0F172A] truncate">{{ $user->name }}</p>
                            <p class="text-[11px] text-slate-500">{{ $user->role }}</p>
                        </div>
                        <a href="{{ route('dashboard') }}" class="block px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-[#2563EB]" role="menuitem">
                            Dashboard {{ $user->role }}
                        </a>
                        @if($user->role === 'Expert')
                            <a href="{{ route('expert.portfolio.edit') }}" class="block px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-[#2563EB]" role="menuitem">
                                Kelola Portofolio
                            </a>
                        @elseif($user->role === 'Developer')
                            <a href="{{ route('developer.premium.index') }}" class="block px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-[#2563EB]" role="menuitem">
                                Visibilitas Premium
                            </a>
                        @endif
                        <div class="border-t border-slate-100 mt-1 pt-1">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-3.5 py-2 text-sm text-rose-700 hover:bg-rose-50" role="menuitem">
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endguest
        </div>
    </div>

    <!-- Mobile Search Bar -->
    <div class="md:hidden px-4 pb-3">
        <form action="{{ route('marketplace.browse') }}" method="GET" class="relative">
            <label for="mobile-marketplace-search" class="sr-only">Cari Expert atau bounty</label>
            <input
                id="mobile-marketplace-search"
                name="q"
                type="search"
                value="{{ request()->query('q', '') }}"
                placeholder="Cari Expert, skill, atau bounty…"
                class="w-full pl-9 pr-4 py-2 text-sm bg-slate-100 border border-transparent rounded-lg text-[#0F172A] placeholder:text-slate-500 focus:bg-white focus:border-[#2563EB] focus:outline-none"
            >
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 6.05 6.05a7.5 7.5 0 0 0 10.6 10.6Z" />
                </svg>
            </span>
        </form>
    </div>

    <!-- Sub-Navbar Category Strip -->
    <div class="border-t border-slate-200 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav aria-label="Kategori Marketplace" class="flex items-center gap-2 py-2.5 overflow-x-auto no-scrollbar text-sm">
                @php
                    $stripItems = [
                        ['label' => 'Semua', 'url' => route('marketplace.browse'), 'active' => $isBrowseRoute && $currentCat === 'all' && $currentType === 'all' && !$isPremiumFilter],
                        ['label' => 'HTML/CSS', 'url' => route('marketplace.browse', ['cat' => 'HTML/CSS']), 'active' => $isBrowseRoute && $currentCat === 'HTML/CSS'],
                        ['label' => 'JavaScript', 'url' => route('marketplace.browse', ['cat' => 'JavaScript']), 'active' => $isBrowseRoute && $currentCat === 'JavaScript'],
                        ['label' => 'Python', 'url' => route('marketplace.browse', ['cat' => 'Python']), 'active' => $isBrowseRoute && $currentCat === 'Python'],
                        ['label' => 'Algoritma', 'url' => route('marketplace.browse', ['cat' => 'Algoritma']), 'active' => $isBrowseRoute && $currentCat === 'Algoritma'],
                        ['label' => 'Expert Terverifikasi', 'url' => route('marketplace.browse', ['type' => 'experts']), 'active' => $isBrowseRoute && $currentType === 'experts'],
                        ['label' => 'Bounty Terbuka', 'url' => route('marketplace.browse', ['type' => 'bounties']), 'active' => $isBrowseRoute && $currentType === 'bounties' && !$isPremiumFilter],
                        ['label' => 'Visibilitas Premium', 'url' => route('marketplace.browse', ['type' => 'bounties', 'premium' => 1]), 'active' => $isBrowseRoute && $isPremiumFilter],
                    ];
                @endphp

                @foreach($stripItems as $strip)
                    <a
                        href="{{ $strip['url'] }}"
                        class="shrink-0 px-3 py-1 rounded-full text-xs font-medium transition-colors border {{ $strip['active'] ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-400 hover:text-[#0F172A]' }}"
                    >
                        {{ $strip['label'] }}
                    </a>
                @endforeach
            </nav>
        </div>
    </div>
</header>

<!-- Mobile Drawer -->
<div id="mobileMarketplaceDrawer" class="hidden fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu Navigasi">
    <div class="fixed inset-0 bg-slate-900/40" onclick="closeMobileDrawer()"></div>
    <div class="fixed inset-y-0 left-0 w-72 max-w-full bg-white border-r border-slate-200 p-5 flex flex-col justify-between shadow-lg">
        <div>
            <div class="flex items-center justify-between pb-4 border-b border-slate-200">
                <x-revio-logo size="sm" />
                <button type="button" onclick="closeMobileDrawer()" aria-label="Tutup menu" class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-600 hover:bg-slate-100">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <nav class="mt-4 space-y-1 text-sm">
                <a href="{{ route('home') }}" class="block px-3 py-2.5 rounded-lg font-medium text-slate-700 hover:bg-slate-100">Beranda</a>
                <a href="{{ route('marketplace.browse', ['type' => 'experts']) }}" class="block px-3 py-2.5 rounded-lg font-medium text-slate-700 hover:bg-slate-100">Eksplorasi Expert</a>
                <a href="{{ route('marketplace.browse', ['type' => 'bounties']) }}" class="block px-3 py-2.5 rounded-lg font-medium text-slate-700 hover:bg-slate-100">Bounty Terbuka</a>
                <a href="{{ route('home') }}#cara-kerja-escrow" onclick="closeMobileDrawer()" class="block px-3 py-2.5 rounded-lg font-medium text-slate-700 hover:bg-slate-100">Cara Kerja Escrow</a>
                @auth
                    <div class="pt-3 mt-3 border-t border-slate-200">
                        <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Workspace {{ $user->role }}</p>
                        <a href="{{ route('dashboard') }}" class="mt-1 block px-3 py-2.5 rounded-lg font-semibold text-[#2563EB] bg-blue-50">Buka Dashboard</a>
                    </div>
                @endauth
            </nav>
        </div>

        <div class="pt-4 border-t border-slate-200 space-y-2">
            @guest
                <a href="{{ route('login') }}" class="block w-full text-center py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-[#0F172A]">Masuk</a>
                <a href="{{ route('register') }}" class="block w-full text-center py-2.5 rounded-lg bg-[#0F172A] text-sm font-semibold text-white">Daftar</a>
            @else
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full py-2.5 rounded-lg border border-rose-200 text-sm font-semibold text-rose-700 hover:bg-rose-50">Keluar</button>
                </form>
            @endguest
        </div>
    </div>
</div>
