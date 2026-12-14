@extends('layouts.marketplace')

@section('title', $project->title.' · Detail Bounty Revio')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Breadcrumb -->
    <nav aria-label="Breadcrumb" class="mb-6 flex items-center gap-2 text-xs text-slate-500">
        <a href="{{ route('home') }}" class="hover:text-[#0F172A]">Beranda</a>
        <span>/</span>
        <a href="{{ route('marketplace.browse', ['type' => 'bounties']) }}" class="hover:text-[#0F172A]">Bounty Terbuka</a>
        <span>/</span>
        <span class="text-[#0F172A] font-medium truncate">{{ $project->title }}</span>
    </nav>

    <!-- Back Market PDP Split 2-Column Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Left Column: Brief, Preview, Tech Stack & Pipeline -->
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white border border-slate-200 rounded-xl p-6 space-y-5">
                <x-project-thumbnail :project="$project" />

                <div class="flex flex-wrap items-center gap-2">
                    <x-status-chip :status="$project->skill_category" tone="info" />
                    <x-status-chip :status="$project->project_status" />
                    <x-status-chip :status="'Dana '.$project->bounty_status" :tone="$project->bounty_status === 'Released' || $project->bounty_status === 'Locked' ? 'emerald' : 'rose'" />
                    @if($project->isPremiumActive())
                        <x-status-chip status="Premium Visibility" tone="amber" />
                    @endif
                </div>

                <div>
                    <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-[#0F172A] leading-tight">
                        {{ $project->title }}
                    </h1>
                    <p class="mt-2 text-sm text-slate-600">
                        Dipublikasikan oleh <strong class="font-semibold text-[#0F172A]">{{ $project->developer->name }}</strong>
                        &middot; {{ $project->created_at->format('d M Y') }}
                    </p>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <h2 class="font-heading font-bold text-sm text-[#0F172A] mb-3">Status Siklus Audit (Input &rarr; Review &rarr; Output)</h2>
                    <x-pipeline :project="$project" />
                </div>
            </div>

            <!-- Source Links (Strictly Gated per UC-04) -->
            <div class="bg-white border border-slate-200 rounded-xl p-6 space-y-4">
                <h2 class="font-heading font-bold text-lg text-[#0F172A]">Sumber Proyek &amp; Lingkungan Pengujian</h2>

                @if($canSeeSourceLinks)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <a href="{{ $project->repository_link }}" target="_blank" rel="noopener" class="flex items-center justify-between p-4 rounded-lg border border-slate-200 hover:border-[#2563EB] transition-colors">
                            <div>
                                <p class="text-xs text-slate-500">Tautan Repository</p>
                                <p class="mt-0.5 text-sm font-semibold text-[#2563EB] truncate max-w-[200px]">Buka Repository</p>
                            </div>
                            <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                            </svg>
                        </a>
                        <a href="{{ $project->sandbox_link }}" target="_blank" rel="noopener" class="flex items-center justify-between p-4 rounded-lg border border-slate-200 hover:border-[#2563EB] transition-colors">
                            <div>
                                <p class="text-xs text-slate-500">Cloud Sandbox</p>
                                <p class="mt-0.5 text-sm font-semibold text-[#2563EB] truncate max-w-[200px]">Buka Cloud Sandbox</p>
                            </div>
                            <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                            </svg>
                        </a>
                    </div>
                @else
                    <div class="rounded-lg border border-slate-200 bg-[#F8FAFC] p-4 text-sm text-slate-600">
                        Tautan repository dan cloud sandbox disembunyikan untuk menjaga kerahasiaan kode proyek. Akses penuh terbuka otomatis setelah Developer menyetujui klaim review Expert (UC-04).
                    </div>
                @endif
            </div>

            <!-- Escrow Safeguard Notes -->
            <div class="bg-white border border-slate-200 rounded-xl p-6 space-y-3">
                <h2 class="font-heading font-bold text-lg text-[#0F172A]">Mekanisme Perlindungan Escrow</h2>
                <ul class="space-y-2 text-sm text-slate-600 list-disc list-inside">
                    <li>Dana bounty sebesar <strong class="text-[#0F172A]">Rp {{ number_format($project->bounty_amount, 0, ',', '.') }}</strong> telah didebit dan dikunci aman di sistem escrow Revio.</li>
                    <li>Pencairan otomatis ke saldo Expert terjadi setelah Developer memvalidasi kelengkapan hasil review.</li>
                    <li>Komisi platform sebesar <strong class="text-[#0F172A]">2,5%</strong> dipotong saat pencairan dana berhasil.</li>
                </ul>
            </div>
        </div>

        <!-- Right Column: Sticky Action & Escrow Summary Panel -->
        <aside class="lg:col-span-5 lg:sticky lg:top-28 space-y-4">
            <div class="bg-white border border-slate-200 rounded-xl p-6 space-y-5">
                <div class="flex items-baseline justify-between border-b border-slate-100 pb-4">
                    <div>
                        <p class="text-xs text-slate-500">Bounty Terkunci</p>
                        <p class="mt-0.5 font-heading font-extrabold text-3xl text-[#B45309] tabular-nums">
                            Rp {{ number_format($project->bounty_amount, 0, ',', '.') }}
                        </p>
                    </div>
                    <x-status-chip status="Escrow Secured" tone="emerald" />
                </div>

                <div class="space-y-2.5 text-sm">
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Estimasi Diterima Expert</span>
                        <span class="font-semibold text-[#0F172A] tabular-nums">Rp {{ number_format($project->netBountyAmount(), 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Komisi Platform (2,5%)</span>
                        <span class="tabular-nums">Rp {{ number_format($project->calculateCommission(), 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Klaim Masuk Saat Ini</span>
                        <span class="font-semibold text-[#0F172A] tabular-nums">{{ $project->pendingClaims->count() }} Expert</span>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    @guest
                        <p class="text-xs text-slate-600 mb-3">
                            Masuk sebagai akun <strong>Expert</strong> untuk mengajukan klaim audit proyek ini.
                        </p>
                        <a href="{{ route('login') }}" class="block w-full rounded-lg bg-[#0F172A] text-white py-2.5 px-4 text-sm font-semibold text-center hover:bg-slate-800 transition-colors">
                            Masuk untuk Ajukan Klaim
                        </a>
                        <a href="{{ route('register') }}" class="mt-2 block w-full rounded-lg border border-slate-300 text-[#0F172A] py-2.5 px-4 text-sm font-semibold text-center hover:bg-slate-50 transition-colors">
                            Daftar Akun Expert
                        </a>
                    @else
                        @if(auth()->user()->role === 'Expert')
                            @if($myClaim)
                                <div class="rounded-lg bg-[#F8FAFC] border border-slate-200 p-4 space-y-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs text-slate-500">Status Klaim Anda</span>
                                        <x-status-chip :status="$myClaim->claim_status" />
                                    </div>
                                    @if($myClaim->claim_status === 'Pending')
                                        <p class="text-xs text-slate-600">Menunggu persetujuan Developer.</p>
                                        <form method="POST" action="{{ route('expert.claims.cancel', $myClaim) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="w-full rounded-lg border border-slate-300 text-slate-700 py-2 text-xs font-semibold hover:bg-slate-100">
                                                Batalkan Klaim
                                            </button>
                                        </form>
                                    @elseif($myClaim->claim_status === 'Approved')
                                        <a href="{{ route('expert.claims.index') }}" class="block w-full rounded-lg bg-[#0F172A] text-white py-2.5 text-sm font-semibold text-center hover:bg-slate-800">
                                            Tulis / Kelola Review
                                        </a>
                                    @else
                                        <p class="text-xs text-slate-600">Developer memilih Expert lain untuk proyek ini.</p>
                                    @endif
                                </div>
                            @elseif($project->project_status === 'Open')
                                <form method="POST" action="{{ route('expert.showcase.claim', $project) }}" class="space-y-3">
                                    @csrf
                                    <div>
                                        <label for="bounty-pitch" class="block text-xs font-semibold text-[#0F172A] mb-1.5">
                                            Catatan Pendekatan Audit (opsional)
                                        </label>
                                        <textarea
                                            id="bounty-pitch"
                                            name="pitch_note"
                                            rows="3"
                                            placeholder="Jelaskan aspek kode yang akan Anda audit…"
                                            class="w-full rounded-lg border border-slate-300 bg-[#F8FAFC] px-3 py-2 text-sm focus:bg-white focus:border-[#2563EB] focus:outline-none"
                                        ></textarea>
                                    </div>
                                    <button type="submit" class="w-full rounded-lg bg-[#0F172A] text-white py-2.5 px-4 text-sm font-semibold hover:bg-slate-800 transition-colors">
                                        Ajukan Klaim Review
                                    </button>
                                </form>
                            @else
                                <p class="text-sm text-slate-600">Proyek ini sudah memiliki Expert yang ditugaskan.</p>
                            @endif
                        @elseif(auth()->id() === $project->developer_id)
                            <a href="{{ route('developer.projects.index') }}" class="block w-full rounded-lg bg-[#0F172A] text-white py-2.5 px-4 text-sm font-semibold text-center hover:bg-slate-800 transition-colors">
                                Kelola di Dashboard Developer
                            </a>
                        @else
                            <a href="{{ route('dashboard') }}" class="block w-full rounded-lg border border-[#0F172A] text-[#0F172A] py-2.5 px-4 text-sm font-semibold text-center hover:bg-[#0F172A] hover:text-white transition-colors">
                                Kembali ke Dashboard {{ auth()->user()->role }}
                            </a>
                        @endif
                    @endguest
                </div>
            </div>
        </aside>
    </div>

    @if($relatedBounties->isNotEmpty())
        <section class="mt-14 pt-8 border-t border-slate-200">
            <h2 class="font-heading font-bold text-xl text-[#0F172A] mb-5">Bounty {{ $project->skill_category }} lainnya</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($relatedBounties as $related)
                    <x-marketplace-card type="bounty" :item="$related" />
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
