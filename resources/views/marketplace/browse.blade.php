@extends('layouts.marketplace')

@section('title', 'Eksplorasi Marketplace · Revio')

@section('content')
@php
    $hasActiveFilters = $search !== '' || $category !== 'all' || $type !== 'all' || $onlyPremium;
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6 border-b border-slate-200">
        <div>
            <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-[#0F172A]">Eksplorasi Marketplace</h1>
            <p class="mt-1 text-sm text-slate-600">Temukan Expert code reviewer terverifikasi dan permintaan bounty aktif di Revio.</p>
        </div>

        <div class="flex items-center gap-3">
            <!-- Mobile Filter Trigger -->
            <button
                type="button"
                onclick="document.getElementById('filterDrawer').classList.remove('hidden')"
                class="lg:hidden inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-[#0F172A]"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
                </svg>
                Filter
            </button>

            <!-- Sort Dropdown -->
            <form method="GET" action="{{ route('marketplace.browse') }}" class="flex items-center gap-2">
                <input type="hidden" name="q" value="{{ $search }}">
                <input type="hidden" name="cat" value="{{ $category }}">
                <input type="hidden" name="type" value="{{ $type }}">
                @if($onlyPremium)
                    <input type="hidden" name="premium" value="1">
                @endif
                <label for="browse-sort" class="text-xs font-medium text-slate-500 hidden sm:inline">Urutkan:</label>
                <select
                    id="browse-sort"
                    name="sort"
                    onchange="this.form.submit()"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
                >
                    <option value="terbaru" {{ $sort === 'terbaru' ? 'selected' : '' }}>Terbaru</option>
                    <option value="bounty" {{ $sort === 'bounty' ? 'selected' : '' }}>Bounty Terbesar</option>
                    <option value="reputasi" {{ $sort === 'reputasi' ? 'selected' : '' }}>Reputasi Tertinggi</option>
                </select>
            </form>
        </div>
    </div>

    <!-- Active Filter Chips -->
    @if($hasActiveFilters)
        <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
            <span class="text-slate-500 font-medium">Filter aktif:</span>
            @if($search !== '')
                <a href="{{ route('marketplace.browse', array_filter(['cat' => $category !== 'all' ? $category : null, 'type' => $type !== 'all' ? $type : null, 'premium' => $onlyPremium ? 1 : null, 'sort' => $sort])) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-[#0F172A] hover:border-slate-400">
                    Kata kunci: "{{ $search }}" &times;
                </a>
            @endif
            @if($type !== 'all')
                <a href="{{ route('marketplace.browse', array_filter(['q' => $search ?: null, 'cat' => $category !== 'all' ? $category : null, 'premium' => $onlyPremium ? 1 : null, 'sort' => $sort])) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-[#0F172A] hover:border-slate-400">
                    Tipe: {{ $type === 'bounties' ? 'Bounty Terbuka' : 'Expert Terverifikasi' }} &times;
                </a>
            @endif
            @if($category !== 'all')
                <a href="{{ route('marketplace.browse', array_filter(['q' => $search ?: null, 'type' => $type !== 'all' ? $type : null, 'premium' => $onlyPremium ? 1 : null, 'sort' => $sort])) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-[#0F172A] hover:border-slate-400">
                    Keahlian: {{ $category }} &times;
                </a>
            @endif
            @if($onlyPremium)
                <a href="{{ route('marketplace.browse', array_filter(['q' => $search ?: null, 'cat' => $category !== 'all' ? $category : null, 'type' => $type !== 'all' ? $type : null, 'sort' => $sort])) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#FFFBEB] border border-amber-200 text-[#B45309]">
                    Visibilitas Premium &times;
                </a>
            @endif
            <a href="{{ route('marketplace.browse') }}" class="text-[#2563EB] font-semibold hover:underline ml-1">Reset semua</a>
        </div>
    @endif

    <div class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Left Desktop Filter Sidebar -->
        <aside class="hidden lg:block lg:col-span-3">
            <form method="GET" action="{{ route('marketplace.browse') }}" class="bg-white border border-slate-200 rounded-xl p-5 space-y-6 sticky top-32">
                <input type="hidden" name="sort" value="{{ $sort }}">

                <div>
                    <label for="sidebar-q" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Kata Kunci</label>
                    <input
                        id="sidebar-q"
                        name="q"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Nama, judul, atau skill…"
                        class="w-full rounded-lg border border-slate-300 bg-[#F8FAFC] px-3 py-2 text-sm text-[#0F172A] focus:bg-white focus:border-[#2563EB] focus:outline-none"
                    >
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Tipe Katalog</p>
                    <div class="space-y-2 text-sm">
                        @foreach(['all' => 'Semua (Expert & Bounty)', 'bounties' => 'Bounty Terbuka', 'experts' => 'Expert Terverifikasi'] as $tKey => $tLabel)
                            <label class="flex items-center gap-2.5 cursor-pointer text-slate-700">
                                <input type="radio" name="type" value="{{ $tKey }}" {{ $type === $tKey ? 'checked' : '' }} class="text-[#2563EB] focus:ring-[#2563EB]">
                                <span>{{ $tLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Kategori Keahlian</p>
                    <div class="space-y-2 text-sm">
                        <label class="flex items-center gap-2.5 cursor-pointer text-slate-700">
                            <input type="radio" name="cat" value="all" {{ $category === 'all' ? 'checked' : '' }} class="text-[#2563EB] focus:ring-[#2563EB]">
                            <span>Semua Keahlian</span>
                        </label>
                        @foreach($categories as $cat)
                            <label class="flex items-center gap-2.5 cursor-pointer text-slate-700">
                                <input type="radio" name="cat" value="{{ $cat }}" {{ $category === $cat ? 'checked' : '' }} class="text-[#2563EB] focus:ring-[#2563EB]">
                                <span>{{ $cat }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <label class="flex items-center gap-2.5 cursor-pointer text-sm text-slate-700">
                        <input type="checkbox" name="premium" value="1" {{ $onlyPremium ? 'checked' : '' }} class="rounded text-[#2563EB] focus:ring-[#2563EB]">
                        <span>Hanya Bounty Visibilitas Premium</span>
                    </label>
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-[#0F172A] text-white py-2 px-3 text-sm font-semibold hover:bg-slate-800 transition-colors">
                        Terapkan
                    </button>
                    <a href="{{ route('marketplace.browse') }}" class="rounded-lg border border-slate-300 text-slate-700 py-2 px-3 text-sm font-semibold hover:bg-slate-50 transition-colors">
                        Reset
                    </a>
                </div>
            </form>
        </aside>

        <!-- Main Results Area -->
        <div class="lg:col-span-9 space-y-10">
            @if(($type === 'all' || $type === 'bounties') && $bounties->isNotEmpty())
                <section>
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-heading font-bold text-xl text-[#0F172A]">
                            Permintaan Review &amp; Bounty Terbuka
                        </h2>
                        <span class="text-xs text-slate-500 tabular-nums">
                            {{ method_exists($bounties, 'total') ? $bounties->total() : $bounties->count() }} hasil
                        </span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                        @foreach($bounties as $bounty)
                            <x-marketplace-card type="bounty" :item="$bounty" />
                        @endforeach
                    </div>
                    @if(method_exists($bounties, 'links'))
                        <div class="mt-6">{{ $bounties->links() }}</div>
                    @endif
                </section>
            @endif

            @if(($type === 'all' || $type === 'experts') && $experts->isNotEmpty())
                <section>
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-heading font-bold text-xl text-[#0F172A]">
                            Expert Terverifikasi
                        </h2>
                        <span class="text-xs text-slate-500 tabular-nums">
                            {{ method_exists($experts, 'total') ? $experts->total() : $experts->count() }} hasil
                        </span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                        @foreach($experts as $expert)
                            <x-marketplace-card type="expert" :item="$expert" />
                        @endforeach
                    </div>
                    @if(method_exists($experts, 'links'))
                        <div class="mt-6">{{ $experts->links() }}</div>
                    @endif
                </section>
            @endif

            @if($bounties->isEmpty() && $experts->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-[#F8FAFC] p-10 text-center">
                    <h2 class="font-heading font-bold text-lg text-[#0F172A]">Tidak ada hasil yang sesuai filter Anda</h2>
                    <p class="mt-1.5 text-sm text-slate-600 max-w-md mx-auto">
                        Coba ubah kata kunci pencarian atau pilih kategori keahlian lain untuk melihat daftar Expert dan bounty yang tersedia.
                    </p>
                    <div class="mt-5 flex justify-center gap-3">
                        <a href="{{ route('marketplace.browse') }}" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white text-sm font-semibold hover:bg-slate-800">
                            Reset Filter
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Mobile Filter Drawer -->
<div id="filterDrawer" class="hidden fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Filter Marketplace">
    <div class="fixed inset-0 bg-slate-900/40" onclick="document.getElementById('filterDrawer').classList.add('hidden')"></div>
    <div class="fixed inset-y-0 right-0 w-80 max-w-full bg-white border-l border-slate-200 p-5 overflow-y-auto shadow-lg">
        <div class="flex items-center justify-between pb-4 border-b border-slate-200">
            <h3 class="font-heading font-bold text-base text-[#0F172A]">Filter Katalog</h3>
            <button type="button" onclick="document.getElementById('filterDrawer').classList.add('hidden')" aria-label="Tutup filter" class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-600">
                &times;
            </button>
        </div>

        <form method="GET" action="{{ route('marketplace.browse') }}" class="mt-5 space-y-5">
            <input type="hidden" name="sort" value="{{ $sort }}">
            <div>
                <label for="mobile-filter-q" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Kata Kunci</label>
                <input id="mobile-filter-q" name="q" type="search" value="{{ $search }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Tipe Katalog</p>
                <div class="space-y-2 text-sm">
                    @foreach(['all' => 'Semua', 'bounties' => 'Bounty Terbuka', 'experts' => 'Expert Terverifikasi'] as $tKey => $tLabel)
                        <label class="flex items-center gap-2"><input type="radio" name="type" value="{{ $tKey }}" {{ $type === $tKey ? 'checked' : '' }}><span>{{ $tLabel }}</span></label>
                    @endforeach
                </div>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Kategori Keahlian</p>
                <div class="space-y-2 text-sm">
                    <label class="flex items-center gap-2"><input type="radio" name="cat" value="all" {{ $category === 'all' ? 'checked' : '' }}><span>Semua</span></label>
                    @foreach($categories as $cat)
                        <label class="flex items-center gap-2"><input type="radio" name="cat" value="{{ $cat }}" {{ $category === $cat ? 'checked' : '' }}><span>{{ $cat }}</span></label>
                    @endforeach
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="premium" value="1" {{ $onlyPremium ? 'checked' : '' }}>
                <span>Hanya Bounty Premium</span>
            </label>
            <button type="submit" class="w-full rounded-lg bg-[#0F172A] text-white py-2.5 text-sm font-semibold">Terapkan Filter</button>
        </form>
    </div>
</div>
@endsection
