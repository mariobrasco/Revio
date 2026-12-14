@extends('layouts.app')

@section('title', 'Direktori Talenta · Revio')

@section('content')
<div class="space-y-6">
    @if(!$hasActiveSubscription)
        <div>
            <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-[#0F172A]">Talenta Muda Terverifikasi</h1>
            <p class="mt-1 text-sm text-slate-600">Akses rekam jejak portofolio lengkap Expert melalui layanan langganan bulanan (UC-09, FR-09).</p>
        </div>

        <div class="max-w-lg bg-white border border-slate-200 rounded-xl p-6 sm:p-8 space-y-5">
            <div class="flex items-center justify-between">
                <x-status-chip status="Langganan Tidak Aktif" tone="slate" />
                <span class="text-xs font-medium text-slate-500">Durasi 30 Hari</span>
            </div>

            <div>
                <h2 class="font-heading font-bold text-xl text-[#0F172A]">Buka Akses Portofolio Rekrutmen</h2>
                <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                    Lihat skor reputasi, kedalaman review kode tervalidasi, keahlian teknis, lampiran CV PDF, serta kontak langsung seluruh talenta muda di Revio.
                </p>
            </div>

            <div class="rounded-lg bg-[#F8FAFC] border border-slate-200 p-4 flex items-baseline justify-between">
                <span class="text-xs font-medium text-slate-600">Biaya Langganan</span>
                <span class="font-heading font-extrabold text-2xl text-[#0F172A] tabular-nums">
                    Rp {{ number_format($subscriptionPrice, 0, ',', '.') }} <span class="text-xs font-normal text-slate-500">/ 30 hari</span>
                </span>
            </div>

            <form method="POST" action="{{ route('company.subscribe') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="sub_pm" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Metode Pembayaran</label>
                    <select id="sub_pm" name="payment_method" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-[#2563EB] focus:outline-none">
                        <option value="QRIS">QRIS</option>
                        <option value="Virtual Account">Virtual Account</option>
                        <option value="E-Wallet">E-Wallet</option>
                    </select>
                </div>

                <label class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                    <input type="checkbox" name="simulate_fail" value="1" class="rounded text-[#2563EB]">
                    <span>Simulasikan pembayaran gagal (demo E1 UC-09)</span>
                </label>

                <button type="submit" class="w-full rounded-lg bg-[#0F172A] text-white py-2.5 px-4 text-sm font-semibold hover:bg-slate-800 transition-colors">
                    Pilih Paket &amp; Bayar Langganan
                </button>
            </form>
        </div>
    @else
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-[#0F172A]">Direktori Talenta Muda</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Langganan aktif sampai <strong class="text-[#0F172A]">{{ $company->subscription_expiry->format('d M Y H:i') }}</strong>.
                </p>
            </div>
            <x-status-chip status="Langganan Aktif" tone="emerald" />
        </div>

        <form method="GET" action="{{ route('company.talent.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="hidden" name="skill" value="{{ $skillFilter }}">
            <input
                name="q"
                value="{{ $search ?? '' }}"
                placeholder="Cari nama talenta atau headline…"
                class="flex-1 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
            >
            <button type="submit" class="px-5 py-2 rounded-lg bg-[#0F172A] text-white text-sm font-semibold hover:bg-slate-800">Cari Talenta</button>
        </form>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('company.talent.index', ['skill' => 'all', 'q' => $search ?? '']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold border {{ $skillFilter === 'all' ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-400' }}">Semua Keahlian</a>
            @foreach($categories as $cat)
                <a href="{{ route('company.talent.index', ['skill' => $cat, 'q' => $search ?? '']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold border {{ $skillFilter === $cat ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-400' }}">{{ $cat }}</a>
            @endforeach
        </div>

        @if($talents->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <h2 class="font-heading font-bold text-lg text-[#0F172A]">Data talenta belum tersedia pada filter ini</h2>
                <p class="mt-1 text-sm text-slate-600">Reset filter keahlian atau kata kunci untuk melihat seluruh talenta aktif.</p>
                <a href="{{ route('company.talent.index') }}" class="mt-4 inline-block px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-[#0F172A]">Reset Filter</a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                @foreach($talents as $talent)
                    @php
                        $valCount = $talent->getValidatedReviews(false)->count();
                    @endphp
                    <article class="bg-white border border-slate-200 rounded-xl p-5 flex flex-col justify-between space-y-4 transition-colors hover:border-slate-400">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <h2 class="font-heading font-bold text-base text-[#0F172A]">{{ $talent->name }}</h2>
                                <x-status-chip :status="'Reputasi '.$talent->reputation_score" tone="amber" />
                            </div>
                            <p class="text-xs text-slate-600 line-clamp-2">{{ $talent->portfolio_headline ?: implode(', ', $talent->skills ?? []) }}</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($talent->skills ?? [] as $sk)
                                    <span class="text-xs text-slate-600 bg-slate-100 px-2 py-0.5 rounded">{{ $sk }}</span>
                                @endforeach
                                <x-status-chip :status="$valCount.' review valid'" tone="emerald" />
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100">
                            @if($talent->portfolio_public)
                                <a href="{{ route('portfolio.show', $talent) }}" class="block w-full rounded-lg border border-[#0F172A] text-[#0F172A] hover:bg-[#0F172A] hover:text-white py-2 px-3 text-sm font-semibold text-center transition-colors">
                                    Lihat Portofolio Lengkap
                                </a>
                            @else
                                <span class="block text-xs text-slate-500">Portofolio disembunyikan oleh Expert</span>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    @endif
</div>
@endsection
