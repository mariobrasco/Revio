@extends('layouts.marketplace')

@section('title', 'Revio · Marketplace Code Review Asinkron & Escrow Bounty')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-14">

    <!-- 1. Asymmetric Hero Banner (Back Market Rhythm, Zero Gradients / Glows / Eyebrow Pills) -->
    <section class="rounded-2xl bg-[#F1F5F9] border border-slate-200 p-6 sm:p-10 lg:p-12">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
            <div class="lg:col-span-7 space-y-5">
                <h1 class="font-heading font-extrabold text-3xl sm:text-4xl lg:text-5xl text-[#0F172A] tracking-tight leading-[1.15]">
                    Audit kode oleh Expert terverifikasi dengan dana escrow terlindung.
                </h1>
                <p class="text-base text-slate-600 leading-relaxed max-w-xl">
                    Unggah tautan repository dan cloud sandbox Anda, kunci nominal bounty di rekening bersama Revio, dan cairkan dana hanya setelah hasil ulasan kode memenuhi standar validasi.
                </p>

                <div class="flex flex-wrap items-center gap-4 pt-1">
                    @auth
                        @if(auth()->user()->role === 'Developer')
                            <a href="{{ route('developer.projects.create') }}" class="px-6 py-3 rounded-lg bg-[#0F172A] text-white text-sm font-semibold hover:bg-slate-800 transition-colors">
                                Unggah Proyek &amp; Kunci Bounty
                            </a>
                        @elseif(auth()->user()->role === 'Expert')
                            <a href="{{ route('expert.showcase.index') }}" class="px-6 py-3 rounded-lg bg-[#0F172A] text-white text-sm font-semibold hover:bg-slate-800 transition-colors">
                                Buka Showcase Bounty
                            </a>
                        @else
                            <a href="{{ route('dashboard') }}" class="px-6 py-3 rounded-lg bg-[#0F172A] text-white text-sm font-semibold hover:bg-slate-800 transition-colors">
                                Masuk ke Dashboard
                            </a>
                        @endif
                    @else
                        <a href="{{ route('marketplace.browse') }}" class="px-6 py-3 rounded-lg bg-[#0F172A] text-white text-sm font-semibold hover:bg-slate-800 transition-colors">
                            Eksplorasi Marketplace
                        </a>
                    @endauth
                    <a href="#cara-kerja-escrow" class="text-sm font-semibold text-[#2563EB] hover:underline underline-offset-4">
                        Pelajari cara kerja escrow
                    </a>
                </div>

                <div class="pt-4 border-t border-slate-200/80 grid grid-cols-3 gap-4 max-w-lg">
                    <div>
                        <p class="font-heading font-bold text-xl text-[#0F172A] tabular-nums">{{ $platformStats['open_bounties'] }}</p>
                        <p class="text-xs text-slate-600">Bounty Terbuka</p>
                    </div>
                    <div>
                        <p class="font-heading font-bold text-xl text-[#0F172A] tabular-nums">{{ $platformStats['active_experts'] }}</p>
                        <p class="text-xs text-slate-600">Expert Aktif</p>
                    </div>
                    <div>
                        <p class="font-heading font-bold text-xl text-[#0F172A] tabular-nums">Rp {{ number_format($platformStats['locked_escrow'], 0, ',', '.') }}</p>
                        <p class="text-xs text-slate-600">Escrow Terkunci</p>
                    </div>
                </div>
            </div>

            <!-- Right: Real Structured Audit & Escrow Card Preview -->
            <div class="lg:col-span-5">
                @if($featuredBounty)
                    <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#047857] border border-emerald-200">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.25 6.25 8.5 14l-4.75-4.75" />
                                </svg>
                                Escrow Secured
                            </span>
                            <span class="text-xs font-medium text-slate-500">{{ $featuredBounty->skill_category }}</span>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Permintaan Audit Aktif</p>
                            <h2 class="mt-1 font-heading font-bold text-lg text-[#0F172A] leading-snug">
                                {{ $featuredBounty->title }}
                            </h2>
                            <p class="mt-1 text-xs text-slate-600">
                                Diajukan oleh <strong class="font-semibold text-[#0F172A]">{{ $featuredBounty->developer->name }}</strong>
                            </p>
                        </div>

                        <div class="rounded-lg bg-[#F8FAFC] border border-slate-200 p-3.5 space-y-2 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">Dana Terkunci di Escrow</span>
                                <span class="font-heading font-bold text-sm text-[#B45309] tabular-nums">
                                    Rp {{ number_format($featuredBounty->bounty_amount, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">Komisi Platform (2,5%)</span>
                                <span class="text-slate-700 tabular-nums">
                                    Rp {{ number_format($featuredBounty->calculateCommission(), 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="pt-2 border-t border-slate-200 flex items-center justify-between font-semibold text-[#0F172A]">
                                <span>Estimasi Diterima Expert</span>
                                <span class="tabular-nums">Rp {{ number_format($featuredBounty->netBountyAmount(), 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <a href="{{ route('marketplace.bounty.show', $featuredBounty) }}" class="block w-full border border-[#0F172A] text-[#0F172A] hover:bg-[#0F172A] hover:text-white rounded-lg py-2.5 px-4 text-sm font-semibold text-center transition-colors">
                            Tinjau Detail Bounty
                        </a>
                    </div>
                @else
                    <div class="bg-white border border-slate-200 rounded-xl p-6 space-y-3">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#047857] border border-emerald-200">
                            Escrow Protection
                        </span>
                        <h2 class="font-heading font-bold text-lg text-[#0F172A]">Belum ada bounty terbuka saat ini</h2>
                        <p class="text-sm text-slate-600">
                            Developer dapat mengunggah proyek beserta tautan repository dan cloud sandbox untuk diaudit oleh Expert.
                        </p>
                        <a href="{{ route('register') }}" class="inline-block border border-[#0F172A] text-[#0F172A] hover:bg-[#0F172A] hover:text-white rounded-lg py-2 px-4 text-sm font-semibold transition-colors">
                            Mulai Unggah Proyek
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <!-- 2. Quick Category Tiles -->
    <section aria-labelledby="kategori-heading">
        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 id="kategori-heading" class="font-heading font-bold text-xl text-[#0F172A]">Jelajahi berdasarkan keahlian</h2>
            <a href="{{ route('marketplace.browse') }}" class="text-sm font-semibold text-[#2563EB] hover:underline underline-offset-4">Lihat semua</a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            @php
                $categoryMeta = [
                    'HTML/CSS' => ['code' => 'UI', 'desc' => 'Layout, responsif & aksesibilitas'],
                    'JavaScript' => ['code' => 'JS', 'desc' => 'Logika frontend & DOM interaktif'],
                    'Python' => ['code' => 'PY', 'desc' => 'Backend API & pemrosesan data'],
                    'Algoritma' => ['code' => 'AL', 'desc' => 'Kompleksitas, struktur data & edge-case'],
                ];
            @endphp
            @foreach($categories as $cat)
                @php
                    $meta = $categoryMeta[$cat] ?? ['code' => 'RV', 'desc' => 'Audit kode terstruktur'];
                    $openCount = $categoryCounts[$cat] ?? 0;
                @endphp
                <a href="{{ route('marketplace.browse', ['cat' => $cat]) }}" class="group bg-white border border-slate-200 hover:border-[#0F172A] rounded-xl p-4 transition-colors flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between">
                        <span class="w-9 h-9 rounded-lg bg-slate-100 text-[#0F172A] group-hover:bg-[#0F172A] group-hover:text-white font-heading font-bold text-xs flex items-center justify-center transition-colors">
                            {{ $meta['code'] }}
                        </span>
                        <span class="text-xs font-medium text-slate-500 tabular-nums">{{ $openCount }} bounty</span>
                    </div>
                    <div>
                        <p class="font-heading font-bold text-sm text-[#0F172A]">{{ $cat }}</p>
                        <p class="mt-0.5 text-xs text-slate-500 line-clamp-1">{{ $meta['desc'] }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    <!-- 3. Marketplace Shelf 1: Expert Terverifikasi Siap Audit -->
    <section aria-labelledby="experts-shelf-heading">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-5">
            <div>
                <h2 id="experts-shelf-heading" class="font-heading font-bold text-2xl text-[#0F172A]">Expert terverifikasi siap audit</h2>
                <p class="mt-1 text-sm text-slate-600">Reviewer aktif berdasarkan skor reputasi tervalidasi dan rekam jejak audit kode.</p>
            </div>
            <a href="{{ route('marketplace.browse', ['type' => 'experts']) }}" class="text-sm font-semibold text-[#2563EB] hover:underline underline-offset-4 shrink-0">
                Lihat semua Expert
            </a>
        </div>

        @if($experts->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-300 bg-[#F8FAFC] p-8 text-center">
                <p class="text-sm font-medium text-[#0F172A]">Belum ada Expert publik yang terdaftar.</p>
                <p class="mt-1 text-xs text-slate-500">Daftar sebagai Expert untuk mulai membangun reputasi review kode Anda.</p>
                <a href="{{ route('register') }}" class="mt-4 inline-block px-4 py-2 rounded-lg bg-[#0F172A] text-white text-xs font-semibold">Daftar sebagai Expert</a>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($experts as $expert)
                    <x-marketplace-card type="expert" :item="$expert" />
                @endforeach
            </div>
        @endif
    </section>

    <!-- 4. Marketplace Shelf 2: Permintaan Review & Bounty Aktif -->
    <section aria-labelledby="bounties-shelf-heading">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-5">
            <div>
                <h2 id="bounties-shelf-heading" class="font-heading font-bold text-2xl text-[#0F172A]">Permintaan review &amp; bounty aktif</h2>
                <p class="mt-1 text-sm text-slate-600">Proyek dengan dana bounty terkunci aman di escrow, siap diklaim oleh Expert sesuai keahlian.</p>
            </div>
            <a href="{{ route('marketplace.browse', ['type' => 'bounties']) }}" class="text-sm font-semibold text-[#2563EB] hover:underline underline-offset-4 shrink-0">
                Lihat semua Bounty
            </a>
        </div>

        @if($bounties->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-300 bg-[#F8FAFC] p-8 text-center">
                <p class="text-sm font-medium text-[#0F172A]">Belum ada bounty terbuka saat ini.</p>
                <p class="mt-1 text-xs text-slate-500">Unggah proyek pertama Anda dan kunci dana bounty di sistem escrow Revio.</p>
                <a href="{{ auth()->check() && auth()->user()->role === 'Developer' ? route('developer.projects.create') : route('register') }}" class="mt-4 inline-block px-4 py-2 rounded-lg bg-[#0F172A] text-white text-xs font-semibold">
                    Unggah Proyek
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($bounties as $bounty)
                    <x-marketplace-card type="bounty" :item="$bounty" />
                @endforeach
            </div>
        @endif
    </section>

    <!-- 5. 4-Column Trust & Escrow Guarantee Strip -->
    <section aria-labelledby="trust-strip-heading">
        <h2 id="trust-strip-heading" class="sr-only">Jaminan Sistem Revio</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-5">
                <div class="w-9 h-9 rounded-lg bg-[#ECFDF5] text-[#047857] flex items-center justify-center mb-3">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                </div>
                <h3 class="font-heading font-bold text-sm text-[#0F172A]">Dana Escrow Terkunci</h3>
                <p class="mt-1.5 text-xs text-slate-600 leading-relaxed">
                    Nominal bounty dikunci di rekening bersama sebelum review dimulai, dengan opsi mediasi Admin saat terjadi sengketa.
                </p>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-5">
                <div class="w-9 h-9 rounded-lg bg-slate-100 text-[#0F172A] flex items-center justify-center mb-3">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75 22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3-4.5 16.5" />
                    </svg>
                </div>
                <h3 class="font-heading font-bold text-sm text-[#0F172A]">Audit Kode Asinkron</h3>
                <p class="mt-1.5 text-xs text-slate-600 leading-relaxed">
                    Review terstruktur berisi anotasi baris kode, komentar arsitektur, identifikasi bug, saran perbaikan, dan fork sandbox.
                </p>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-5">
                <div class="w-9 h-9 rounded-lg bg-[#FFFBEB] text-[#B45309] flex items-center justify-center mb-3">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 0 1-1.043 3.296 3.745 3.745 0 0 1-3.296 1.043A3.745 3.745 0 0 1 12 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 0 1-3.296-1.043 3.745 3.745 0 0 1-1.043-3.296A3.745 3.745 0 0 1 3 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 0 1 1.043-3.296 3.746 3.746 0 0 1 3.296-1.043A3.746 3.746 0 0 1 12 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 0 1 3.296 1.043 3.746 3.746 0 0 1 1.043 3.296A3.745 3.745 0 0 1 21 12Z" />
                    </svg>
                </div>
                <h3 class="font-heading font-bold text-sm text-[#0F172A]">Reputasi Terverifikasi</h3>
                <p class="mt-1.5 text-xs text-slate-600 leading-relaxed">
                    Skor reputasi Expert bertambah seketika setelah Developer memvalidasi hasil review yang tuntas dan akurat.
                </p>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-5">
                <div class="w-9 h-9 rounded-lg bg-blue-50 text-[#2563EB] flex items-center justify-center mb-3">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                </div>
                <h3 class="font-heading font-bold text-sm text-[#0F172A]">Kurasi Portofolio Talenta</h3>
                <p class="mt-1.5 text-xs text-slate-600 leading-relaxed">
                    Expert mengatur riwayat review yang tampil ke publik, dan Perusahaan berlangganan dapat merekrut langsung.
                </p>
            </div>
        </div>
    </section>

    <!-- 6. Alternating Editorial Workflow Split (2-Column, #paid Inspired) -->
    <section id="cara-kerja-escrow" class="pt-4 space-y-12">
        <div class="max-w-2xl">
            <h2 class="font-heading font-bold text-2xl sm:text-3xl text-[#0F172A]">Alur kerja transparan untuk setiap peran</h2>
            <p class="mt-2 text-sm text-slate-600">
                Setiap tahapan di Revio mengikuti siklus Input, Review, dan Output dengan aturan akses dan pencairan dana yang jelas.
            </p>
        </div>

        <!-- Row 1: Developer -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center bg-[#F8FAFC] border border-slate-200 rounded-2xl p-6 sm:p-8">
            <div class="lg:col-span-6 space-y-3">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#2563EB]">Untuk Developer</span>
                <h3 class="font-heading font-bold text-xl text-[#0F172A]">Unggah proyek, pilih Expert terbaik, dan validasi sebelum dana cair</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Saat mengunggah proyek, dana bounty dikunci di escrow. Anda dapat meninjau portofolio para Expert yang mengajukan klaim, menyetujui satu reviewer, meminta revisi bila perlu, atau memakai Visibilitas Premium agar proyek disematkan di posisi teratas.
                </p>
            </div>
            <div class="lg:col-span-6 bg-white border border-slate-200 rounded-xl p-5 space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <span class="font-semibold text-[#0F172A]">Tahapan Developer</span>
                    <span class="text-slate-500">UC-01 · UC-04 · UC-06</span>
                </div>
                <ol class="space-y-2.5 text-slate-700">
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-[#0F172A] text-white text-[11px] font-bold flex items-center justify-center shrink-0">1</span>
                        <span>Isi judul proyek, tautan repository, cloud sandbox, dan nominal bounty.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-[#0F172A] text-white text-[11px] font-bold flex items-center justify-center shrink-0">2</span>
                        <span>Bandingkan profil &amp; kedalaman review pengklaim, lalu setujui satu Expert.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-[#0F172A] text-white text-[11px] font-bold flex items-center justify-center shrink-0">3</span>
                        <span>Verifikasi hasil audit; dana bounty cair ke Expert (dipotong komisi 2,5%).</span>
                    </li>
                </ol>
            </div>
        </div>

        <!-- Row 2: Expert (Reversed on Desktop) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center bg-white border border-slate-200 rounded-2xl p-6 sm:p-8">
            <div class="lg:col-span-6 lg:order-2 space-y-3">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#047857]">Untuk Expert</span>
                <h3 class="font-heading font-bold text-xl text-[#0F172A]">Saring proyek sesuai keahlian, kirim audit terstruktur, dan bangun reputasi</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Filter bounty berdasarkan keahlian Anda, ajukan klaim dengan catatan pendekatan audit, lalu kirimkan anotasi, identifikasi masalah, serta saran perbaikan melalui editor review atau simpan sebagai draf. Setiap review tervalidasi menambah skor reputasi dan masuk ke portofolio CV Anda.
                </p>
            </div>
            <div class="lg:col-span-6 lg:order-1 bg-[#F8FAFC] border border-slate-200 rounded-xl p-5 space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-200 pb-2.5">
                    <span class="font-semibold text-[#0F172A]">Komponen Hasil Audit</span>
                    <span class="text-slate-500">UC-02 · UC-03 · UC-05</span>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="bg-white border border-slate-200 rounded-lg p-3">
                        <p class="font-semibold text-[#0F172A]">Anotasi Kode</p>
                        <p class="mt-0.5 text-slate-500">Referensi file &amp; baris spesifik</p>
                    </div>
                    <div class="bg-white border border-slate-200 rounded-lg p-3">
                        <p class="font-semibold text-[#0F172A]">Identifikasi Masalah</p>
                        <p class="mt-0.5 text-slate-500">Daftar bug, celah &amp; edge-case</p>
                    </div>
                    <div class="bg-white border border-slate-200 rounded-lg p-3">
                        <p class="font-semibold text-[#0F172A]">Saran Perbaikan</p>
                        <p class="mt-0.5 text-slate-500">Langkah implementasi konkret</p>
                    </div>
                    <div class="bg-white border border-slate-200 rounded-lg p-3">
                        <p class="font-semibold text-[#0F172A]">Fork Sandbox</p>
                        <p class="mt-0.5 text-slate-500">Tautan uji coba terpisah</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 3: Perusahaan -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center bg-[#F8FAFC] border border-slate-200 rounded-2xl p-6 sm:p-8">
            <div class="lg:col-span-6 space-y-3">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#B45309]">Untuk Perusahaan</span>
                <h3 class="font-heading font-bold text-xl text-[#0F172A]">Rekrut talenta berdasarkan bukti nyata audit kode</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Melalui langganan bulanan aktif, Perusahaan dapat menyaring Expert berdasarkan keahlian, memeriksa skor kedalaman review yang telah divalidasi Developer, mengunduh lampiran CV PDF, serta menghubungi kandidat secara langsung.
                </p>
            </div>
            <div class="lg:col-span-6 bg-white border border-slate-200 rounded-xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <p class="font-heading font-bold text-base text-[#0F172A]">Akses Direktori Talenta</p>
                    <p class="mt-1 text-xs text-slate-600">Aktifkan langganan 30 hari dari dashboard Perusahaan untuk membuka kontak dan dokumen CV lengkap.</p>
                </div>
                <a href="{{ auth()->check() && auth()->user()->role === 'Perusahaan' ? route('company.talent.index') : route('register') }}" class="shrink-0 px-4 py-2.5 rounded-lg border border-[#0F172A] text-[#0F172A] hover:bg-[#0F172A] hover:text-white text-xs font-semibold transition-colors text-center">
                    {{ auth()->check() && auth()->user()->role === 'Perusahaan' ? 'Buka Talenta' : 'Daftar Perusahaan' }}
                </a>
            </div>
        </div>
    </section>

</div>
@endsection
