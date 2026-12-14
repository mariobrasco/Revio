<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Workspace · Revio')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Open+Sans:wght@400;500;600;700&family=Raleway:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAFC] text-[#0F172A] min-h-screen font-sans">
@php
    $user = auth()->user();
    $notifications = $user->appNotifications()->latest()->take(20)->get();
    $unreadCount = $notifications->where('is_read', false)->count();

    $navGroups = match ($user->role) {
        'Developer' => [
            'Workspace' => [
                ['label' => 'Proyek Saya', 'route' => 'developer.projects.index', 'active' => request()->routeIs('developer.projects.index')],
                ['label' => 'Unggah Proyek', 'route' => 'developer.projects.create', 'active' => request()->routeIs('developer.projects.create')],
                ['label' => 'Visibilitas Premium', 'route' => 'developer.premium.index', 'active' => request()->routeIs('developer.premium.index')],
            ],
            'Eksplorasi' => [
                ['label' => 'Jelajahi Proyek', 'route' => 'developer.projects.browse', 'active' => request()->routeIs('developer.projects.browse')],
                ['label' => 'Marketplace Publik', 'route' => 'home', 'active' => false],
            ],
        ],
        'Expert' => [
            'Workspace' => [
                ['label' => 'Showcase Proyek', 'route' => 'expert.showcase.index', 'active' => request()->routeIs('expert.showcase.index')],
                ['label' => 'Klaim & Review', 'route' => 'expert.claims.index', 'active' => request()->routeIs('expert.claims.index')],
                ['label' => 'Portofolio Saya', 'route' => 'expert.portfolio.edit', 'active' => request()->routeIs('expert.portfolio.edit')],
            ],
            'Eksplorasi' => [
                ['label' => 'Marketplace Publik', 'route' => 'home', 'active' => false],
            ],
        ],
        'Perusahaan' => [
            'Rekrutmen' => [
                ['label' => 'Direktori Talenta', 'route' => 'company.talent.index', 'active' => request()->routeIs('company.talent.index')],
            ],
            'Eksplorasi' => [
                ['label' => 'Marketplace Publik', 'route' => 'home', 'active' => false],
            ],
        ],
        'Admin' => [
            'Pengawasan' => [
                ['label' => 'Mekanisme Escrow', 'route' => 'admin.escrow.index', 'active' => request()->routeIs('admin.escrow.index')],
                ['label' => 'Pengelolaan Pengguna', 'route' => 'admin.users.index', 'active' => request()->routeIs('admin.users.index')],
            ],
            'Eksplorasi' => [
                ['label' => 'Marketplace Publik', 'route' => 'home', 'active' => false],
            ],
        ],
        default => [],
    };
@endphp

<div class="min-h-screen flex">
    <!-- Desktop Sidebar -->
    <aside class="hidden lg:flex lg:flex-col lg:w-64 lg:shrink-0 bg-white border-r border-slate-200 sticky top-0 h-screen noprint">
        <div class="h-16 px-5 flex items-center border-b border-slate-200">
            <a href="{{ route('home') }}" aria-label="Revio Beranda" class="inline-flex items-center">
                <x-revio-logo size="md" />
            </a>
        </div>

        <div class="flex-1 overflow-y-auto px-3 py-5 space-y-6">
            @foreach($navGroups as $groupTitle => $items)
                <div>
                    <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $groupTitle }}</p>
                    <nav class="space-y-1">
                        @foreach($items as $item)
                            <a
                                href="{{ route($item['route']) }}"
                                class="flex items-center justify-between px-3 py-2.5 rounded-lg text-sm transition-colors {{ $item['active'] ? 'bg-blue-50 text-[#2563EB] font-semibold' : 'text-slate-600 font-medium hover:bg-slate-100 hover:text-[#0F172A]' }}"
                            >
                                <span>{{ $item['label'] }}</span>
                                @if($item['active'])
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#2563EB]" aria-hidden="true"></span>
                                @endif
                            </a>
                        @endforeach
                    </nav>
                </div>
            @endforeach
        </div>

        <div class="p-4 border-t border-slate-200 space-y-3">
            @if(in_array($user->role, ['Developer', 'Expert'], true))
                <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 p-3.5">
                    <span class="block text-xs text-slate-500">Saldo Tersedia</span>
                    <span class="mt-0.5 block font-heading font-bold text-lg text-[#0F172A] tabular-nums">
                        Rp {{ number_format($user->balance, 0, ',', '.') }}
                    </span>
                    @if($user->role === 'Expert')
                        <span class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-[#B45309]">
                            Reputasi: <strong class="tabular-nums">{{ $user->reputation_score }}</strong>
                        </span>
                    @endif
                </div>
            @elseif($user->role === 'Perusahaan')
                <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 p-3.5">
                    <span class="block text-xs text-slate-500">Status Langganan</span>
                    @if($user->checkSubscription())
                        <span class="mt-1 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#047857]">Aktif</span>
                        <span class="mt-1 block text-[11px] text-slate-500">s/d {{ $user->subscription_expiry->format('d M Y') }}</span>
                    @else
                        <span class="mt-1 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-200 text-slate-700">Belum Aktif</span>
                    @endif
                </div>
            @endif

            <div class="flex items-center gap-2.5 px-1">
                <div class="w-8 h-8 rounded-full bg-[#0F172A] text-white text-xs font-bold flex items-center justify-center shrink-0">
                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold text-[#0F172A] truncate">{{ $user->name }}</p>
                    <p class="text-[11px] text-slate-500">{{ $user->role }}</p>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Column -->
    <div class="flex-1 min-w-0 flex flex-col">
        <!-- Top Workspace Bar -->
        <header class="sticky top-0 z-30 bg-white border-b border-slate-200 h-16 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4 noprint">
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    id="workspaceDrawerBtn"
                    aria-label="Buka navigasi workspace"
                    aria-expanded="false"
                    aria-controls="workspaceMobileDrawer"
                    onclick="openWorkspaceDrawer()"
                    class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
                <a href="{{ route('home') }}" class="lg:hidden inline-flex items-center">
                    <x-revio-logo size="sm" />
                </a>

                <form action="{{ route('marketplace.browse') }}" method="GET" class="hidden md:block w-72 lg:w-80">
                    <label for="workspace-global-search" class="sr-only">Cari di Marketplace</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 6.05 6.05a7.5 7.5 0 0 0 10.6 10.6Z" />
                            </svg>
                        </span>
                        <input
                            id="workspace-global-search"
                            name="q"
                            type="search"
                            placeholder="Cari Expert atau bounty di marketplace…"
                            class="w-full pl-9 pr-3 py-1.5 text-sm bg-slate-100 border border-transparent rounded-lg text-[#0F172A] placeholder:text-slate-500 focus:bg-white focus:border-[#2563EB] focus:outline-none"
                        >
                    </div>
                </form>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <a href="{{ route('home') }}" class="hidden sm:inline-flex px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-[#2563EB] hover:bg-slate-100 transition-colors">
                    Beranda Marketplace
                </a>

                <button
                    type="button"
                    aria-label="Notifikasi"
                    onclick="openModal('modalNotifications')"
                    class="relative inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 bg-white text-slate-700 hover:border-slate-400 transition-colors"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                    </svg>
                    @if($unreadCount > 0)
                        <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#2563EB] text-white text-[10px] font-bold flex items-center justify-center tabular-nums">
                            {{ $unreadCount }}
                        </span>
                    @endif
                </button>

                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:border-slate-400 hover:bg-slate-50 transition-colors">
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
            @if($errors->any())
                <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 noprint">
                    <p class="font-semibold">Periksa kembali input Anda:</p>
                    <ul class="mt-1 list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<!-- Mobile Workspace Drawer -->
<div id="workspaceMobileDrawer" class="hidden fixed inset-0 z-50 lg:hidden noprint" role="dialog" aria-modal="true" aria-label="Menu Workspace">
    <div class="fixed inset-0 bg-slate-900/40" onclick="closeWorkspaceDrawer()"></div>
    <div class="fixed inset-y-0 left-0 w-72 max-w-full bg-white border-r border-slate-200 p-5 flex flex-col justify-between shadow-lg">
        <div>
            <div class="flex items-center justify-between pb-4 border-b border-slate-200">
                <x-revio-logo size="sm" />
                <button type="button" onclick="closeWorkspaceDrawer()" aria-label="Tutup menu" class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-600 hover:bg-slate-100">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="mt-4 space-y-5">
                @foreach($navGroups as $groupTitle => $items)
                    <div>
                        <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $groupTitle }}</p>
                        <nav class="space-y-1">
                            @foreach($items as $item)
                                <a
                                    href="{{ route($item['route']) }}"
                                    class="block px-3 py-2.5 rounded-lg text-sm {{ $item['active'] ? 'bg-blue-50 text-[#2563EB] font-semibold' : 'text-slate-700 font-medium hover:bg-slate-100' }}"
                                >
                                    {{ $item['label'] }}
                                </a>
                            @endforeach
                        </nav>
                    </div>
                @endforeach
            </div>
        </div>

        @if(in_array($user->role, ['Developer', 'Expert'], true))
            <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 p-3.5">
                <span class="block text-xs text-slate-500">Saldo Tersedia</span>
                <span class="mt-0.5 block font-heading font-bold text-lg text-[#0F172A] tabular-nums">
                    Rp {{ number_format($user->balance, 0, ',', '.') }}
                </span>
            </div>
        @endif
    </div>
</div>

<!-- Notifications Modal -->
<div id="modalNotifications" class="hidden fixed inset-0 z-50 bg-slate-900/50 p-4 flex items-center justify-center noprint" onclick="if(event.target===this)closeModal('modalNotifications')">
    <div class="bg-white border border-slate-200 rounded-xl shadow-lg w-full max-w-lg max-h-[85vh] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3">
            <h3 class="font-heading font-bold text-base text-[#0F172A]">Notifikasi</h3>
            <div class="flex items-center gap-2">
                @if($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.readAll') }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Tandai semua dibaca
                        </button>
                    </form>
                @endif
                <button type="button" onclick="closeModal('modalNotifications')" aria-label="Tutup" class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-500 hover:bg-slate-50">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <div class="p-5 overflow-y-auto space-y-2.5">
            @forelse($notifications as $note)
                <div class="rounded-lg border p-3 text-sm {{ $note->is_read ? 'border-slate-200 bg-white text-slate-600' : 'border-blue-200 bg-blue-50/60 text-[#0F172A]' }}">
                    <p>{{ $note->message }}</p>
                    <p class="mt-1 text-xs text-slate-400">{{ $note->created_at->diffForHumans() }}</p>
                </div>
            @empty
                <p class="text-sm text-slate-500 text-center py-6">Belum ada notifikasi aktivitas.</p>
            @endforelse
        </div>
    </div>
</div>

@if(session('toast_ok'))
    <div id="toastBanner" role="status" class="fixed bottom-5 right-5 z-50 max-w-md rounded-xl border border-emerald-200 bg-[#ECFDF5] px-4 py-3 text-sm font-medium text-[#047857] shadow-lg noprint">
        {{ session('toast_ok') }}
    </div>
@elseif(session('toast_err'))
    <div id="toastBanner" role="alert" class="fixed bottom-5 right-5 z-50 max-w-md rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700 shadow-lg noprint">
        {{ session('toast_err') }}
    </div>
@endif

<script>
    function openModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
        el.classList.add('flex');
    }
    function closeModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('hidden');
        el.classList.remove('flex');
    }
    function openWorkspaceDrawer() {
        const drawer = document.getElementById('workspaceMobileDrawer');
        const btn = document.getElementById('workspaceDrawerBtn');
        if (drawer) drawer.classList.remove('hidden');
        if (btn) btn.setAttribute('aria-expanded', 'true');
    }
    function closeWorkspaceDrawer() {
        const drawer = document.getElementById('workspaceMobileDrawer');
        const btn = document.getElementById('workspaceDrawerBtn');
        if (drawer) drawer.classList.add('hidden');
        if (btn) {
            btn.setAttribute('aria-expanded', 'false');
            btn.focus();
        }
    }
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('[id^="modal"].flex').forEach((modal) => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            });
            const drawer = document.getElementById('workspaceMobileDrawer');
            if (drawer && !drawer.classList.contains('hidden')) {
                closeWorkspaceDrawer();
            }
        }
    });
    setTimeout(() => document.getElementById('toastBanner')?.remove(), 4500);
</script>
@stack('scripts')
</body>
</html>
