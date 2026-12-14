@extends('layouts.marketplace')

@section('title', $expert->name.' · Profil Expert Revio')

@section('content')
@php
    $initials = collect(explode(' ', trim($expert->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Breadcrumb -->
    <nav aria-label="Breadcrumb" class="mb-6 flex items-center gap-2 text-xs text-slate-500">
        <a href="{{ route('home') }}" class="hover:text-[#0F172A]">Beranda</a>
        <span>/</span>
        <a href="{{ route('marketplace.browse', ['type' => 'experts']) }}" class="hover:text-[#0F172A]">Expert Terverifikasi</a>
        <span>/</span>
        <span class="text-[#0F172A] font-medium truncate">{{ $expert->name }}</span>
    </nav>

    <!-- Back Market PDP Split 2-Column Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Left Column: Expert Bio, Skills & Curated Validated Reviews -->
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white border border-slate-200 rounded-xl p-6 space-y-5">
                <div class="flex items-start gap-4">
                    <div class="w-16 h-16 rounded-full bg-[#0F172A] text-white font-heading font-bold text-xl flex items-center justify-center shrink-0">
                        {{ $initials ?: 'EX' }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-status-chip status="Verified Expert" tone="emerald" />
                            @if($expert->checkSubscription())
                                <x-status-chip status="Premium Expert" tone="amber" />
                            @endif
                        </div>
                        <h1 class="mt-2 font-heading font-extrabold text-2xl sm:text-3xl text-[#0F172A]">
                            {{ $expert->name }}
                        </h1>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $expert->portfolio_headline ?: 'Code Reviewer Terverifikasi di Revio' }}
                        </p>
                    </div>
                </div>

                @if(!empty($expert->skills))
                    <div class="flex flex-wrap gap-2 pt-2">
                        @foreach($expert->skills as $skill)
                            <span class="text-xs font-medium text-slate-700 bg-slate-100 border border-slate-200 px-2.5 py-1 rounded">
                                {{ $skill }}
                            </span>
                        @endforeach
                    </div>
                @endif

                <div class="pt-4 border-t border-slate-100">
                    <h2 class="font-heading font-bold text-base text-[#0F172A] mb-2">Tentang Reviewer</h2>
                    <p class="text-sm text-slate-600 leading-relaxed whitespace-pre-line">
                        {{ $expert->portfolio_bio ?: 'Reviewer kode aktif yang memberikan audit asinkron berbasis anotasi, identifikasi bug, dan saran perbaikan arsitektur.' }}
                    </p>
                </div>
            </div>

            <!-- Curated Validated Reviews (Strictly filtered via hidden_review_ids) -->
            <div class="bg-white border border-slate-200 rounded-xl p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-heading font-bold text-lg text-[#0F172A]">Riwayat Audit Tervalidasi</h2>
                    <span class="text-xs text-slate-500 tabular-nums">{{ $reviews->count() }} audit ditampilkan</span>
                </div>

                @forelse($reviews as $rev)
                    @php $score = $rev->depthScore(); @endphp
                    <article class="rounded-xl border border-slate-200 bg-[#F8FAFC] p-4 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="font-heading font-bold text-sm text-[#0F172A]">
                                {{ $rev->project?->title ?? 'Proyek Tervalidasi' }}
                            </h3>
                            <div class="flex items-center gap-2">
                                @if($rev->project)
                                    <x-status-chip :status="$rev->project->skill_category" tone="info" />
                                @endif
                                <x-status-chip :status="$rev->depthLabel().' ('.$score.'/100)'" :tone="$score >= 75 ? 'emerald' : 'slate'" />
                            </div>
                        </div>
                        <p class="text-xs text-slate-500">
                            Divalidasi {{ $rev->validated_date?->format('d M Y') ?? '-' }} &middot; {{ $rev->problemCount() }} masalah teridentifikasi
                        </p>
                        @if($rev->comment)
                            <p class="text-sm text-slate-700 leading-relaxed">{{ $rev->comment }}</p>
                        @endif
                    </article>
                @empty
                    <div class="rounded-lg border border-dashed border-slate-300 bg-[#F8FAFC] p-6 text-center text-sm text-slate-500">
                        Belum ada review tervalidasi yang ditampilkan pada portofolio publik ini.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Right Column: Sticky Reputation & Contact Summary -->
        <aside class="lg:col-span-5 lg:sticky lg:top-28 space-y-4">
            <div class="bg-white border border-slate-200 rounded-xl p-6 space-y-5">
                <div class="flex items-baseline justify-between border-b border-slate-100 pb-4">
                    <div>
                        <p class="text-xs text-slate-500">Skor Reputasi Terverifikasi</p>
                        <p class="mt-0.5 font-heading font-extrabold text-3xl text-[#0F172A] tabular-nums">
                            {{ $expert->reputation_score }}
                        </p>
                    </div>
                    <x-status-chip status="Audit Passed" tone="emerald" />
                </div>

                <div class="grid grid-cols-3 gap-3 text-center">
                    <div class="rounded-lg bg-[#F8FAFC] border border-slate-200 p-3">
                        <p class="font-heading font-bold text-lg text-[#0F172A] tabular-nums">{{ $reviews->count() }}</p>
                        <p class="text-[11px] text-slate-500">Audit Valid</p>
                    </div>
                    <div class="rounded-lg bg-[#F8FAFC] border border-slate-200 p-3">
                        <p class="font-heading font-bold text-lg text-[#0F172A] tabular-nums">{{ $avgDepthScore }}/100</p>
                        <p class="text-[11px] text-slate-500">Kedalaman</p>
                    </div>
                    <div class="rounded-lg bg-[#F8FAFC] border border-slate-200 p-3">
                        <p class="font-heading font-bold text-lg text-[#0F172A] tabular-nums">{{ $totalProblems }}</p>
                        <p class="text-[11px] text-slate-500">Temuan Bug</p>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 space-y-3">
                    @if($canViewPrivateContact)
                        <div class="rounded-lg bg-[#F8FAFC] border border-slate-200 p-4 space-y-1.5 text-xs">
                            <p class="font-semibold text-[#0F172A]">Kontak &amp; Dokumen Resmi</p>
                            <p class="text-slate-600">Email: {{ $expert->contact_email ?: $expert->email }}</p>
                            @if($expert->contact_phone)
                                <p class="text-slate-600">Telepon: {{ $expert->contact_phone }}</p>
                            @endif
                            @if($expert->portfolio_link)
                                <p class="truncate">
                                    <a href="{{ $expert->portfolio_link }}" target="_blank" rel="noopener" class="text-[#2563EB] hover:underline">
                                        {{ $expert->portfolio_link }}
                                    </a>
                                </p>
                            @endif
                        </div>

                        <a href="{{ route('portfolio.show', $expert) }}" class="block w-full rounded-lg bg-[#0F172A] text-white py-2.5 px-4 text-sm font-semibold text-center hover:bg-slate-800 transition-colors">
                            Buka Dokumen CV Lengkap
                        </a>
                        @if($expert->portfolio_file)
                            <a href="{{ asset('storage/'.$expert->portfolio_file) }}" target="_blank" class="block w-full rounded-lg border border-slate-300 text-[#0F172A] py-2.5 px-4 text-sm font-semibold text-center hover:bg-slate-50 transition-colors">
                                Unduh Lampiran PDF
                            </a>
                        @endif
                    @else
                        <div class="rounded-lg border border-slate-200 bg-[#F8FAFC] p-4 text-xs text-slate-600 leading-relaxed">
                            Kontak langsung dan lampiran CV lengkap tersedia bagi Perusahaan dengan langganan aktif (UC-09) atau Developer yang bekerja sama dengan Expert ini.
                        </div>
                        @if(auth()->check() && auth()->user()->role === 'Perusahaan')
                            <a href="{{ route('company.talent.index') }}" class="block w-full rounded-lg bg-[#0F172A] text-white py-2.5 px-4 text-sm font-semibold text-center hover:bg-slate-800 transition-colors">
                                Aktifkan Langganan Perusahaan
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="block w-full rounded-lg border border-[#0F172A] text-[#0F172A] py-2.5 px-4 text-sm font-semibold text-center hover:bg-[#0F172A] hover:text-white transition-colors">
                                Masuk untuk Akses Rekrutmen
                            </a>
                        @endif
                    @endif
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection
