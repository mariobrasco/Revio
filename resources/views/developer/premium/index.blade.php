@extends('layouts.app')

@section('title', 'Visibilitas Premium · Revio')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-[#0F172A]">Visibilitas Premium</h1>
        <p class="mt-1 text-sm text-slate-600">Sematkan proyek Anda di posisi teratas halaman Showcase agar lebih cepat ditemukan Expert (UC-08, FR-08).</p>
    </div>

    @if($projects->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <h2 class="font-heading font-bold text-lg text-[#0F172A]">Belum ada proyek yang dapat dipromosikan</h2>
            <p class="mt-1 text-sm text-slate-600">Unggah proyek terlebih dahulu sebelum mengaktifkan Visibilitas Premium.</p>
            <a href="{{ route('developer.projects.create') }}" class="mt-4 inline-block px-5 py-2.5 rounded-lg bg-[#0F172A] text-white text-sm font-semibold">Unggah Proyek</a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($projects as $project)
                <article class="bg-white border {{ $project->isPremiumActive() ? 'border-amber-400' : 'border-slate-200' }} rounded-xl p-4 flex flex-col justify-between">
                    <div class="space-y-3">
                        <x-project-thumbnail :project="$project" />
                        <div class="flex flex-wrap items-center gap-1.5">
                            <x-status-chip :status="$project->skill_category" tone="info" />
                            @if($project->isPremiumActive())
                                <x-status-chip status="Premium Aktif" tone="amber" />
                            @endif
                        </div>
                        <h2 class="font-heading font-bold text-base text-[#0F172A]">{{ $project->title }}</h2>
                        <p class="text-xs text-slate-600">
                            @if($project->isPremiumActive())
                                Masa aktif tersisa hingga <strong>{{ $project->premium_expiry->format('d M Y H:i') }}</strong>
                            @else
                                Status reguler &middot; belum disematkan
                            @endif
                        </p>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap gap-2">
                        @foreach($packages as $days => $pkg)
                            <button
                                type="button"
                                onclick="openModal('modalPrem-{{ $project->id }}-{{ $days }}')"
                                class="flex-1 rounded-lg py-2 px-3 text-xs font-semibold transition-colors {{ $project->isPremiumActive() ? 'border border-slate-300 text-[#0F172A] hover:border-[#0F172A]' : 'bg-[#0F172A] text-white hover:bg-slate-800' }}"
                            >
                                {{ $project->isPremiumActive() ? 'Perpanjang' : 'Pilih' }} {{ $days }}h &middot; Rp {{ number_format($pkg['price'], 0, ',', '.') }}
                            </button>

                            <div id="modalPrem-{{ $project->id }}-{{ $days }}" class="hidden fixed inset-0 z-50 bg-slate-900/50 p-4 items-center justify-center" onclick="if(event.target===this)closeModal('modalPrem-{{ $project->id }}-{{ $days }}')">
                                <div class="bg-white border border-slate-200 rounded-xl shadow-lg w-full max-w-md p-6 space-y-4">
                                    <div class="flex items-start justify-between border-b border-slate-200 pb-3">
                                        <div>
                                            <h3 class="font-heading font-bold text-lg text-[#0F172A]">Ringkasan Pesanan Premium</h3>
                                            <p class="mt-0.5 text-xs text-slate-600">{{ $pkg['label'] }} untuk "{{ $project->title }}"</p>
                                        </div>
                                        <button type="button" onclick="closeModal('modalPrem-{{ $project->id }}-{{ $days }}')" class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-500">&times;</button>
                                    </div>

                                    <p class="font-heading font-extrabold text-2xl text-[#B45309] tabular-nums">
                                        Rp {{ number_format($pkg['price'], 0, ',', '.') }}
                                    </p>

                                    <form method="POST" action="{{ route('developer.premium.purchase', $project) }}" class="space-y-4">
                                        @csrf
                                        <input type="hidden" name="days" value="{{ $days }}">

                                        <div>
                                            <label for="pm-{{ $project->id }}-{{ $days }}" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Metode Pembayaran</label>
                                            <select id="pm-{{ $project->id }}-{{ $days }}" name="payment_method" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                                                <option value="QRIS">QRIS</option>
                                                <option value="Virtual Account">Virtual Account</option>
                                                <option value="E-Wallet">E-Wallet</option>
                                            </select>
                                        </div>

                                        <label class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                                            <input type="checkbox" name="simulate_fail" value="1" class="rounded text-[#2563EB]">
                                            <span>Simulasikan pembayaran gagal (demo E2 UC-08)</span>
                                        </label>

                                        <div class="flex gap-2.5 pt-2">
                                            <button type="submit" class="flex-1 rounded-lg bg-[#0F172A] text-white py-2.5 text-sm font-semibold hover:bg-slate-800">Konfirmasi &amp; Bayar</button>
                                            <button type="button" onclick="closeModal('modalPrem-{{ $project->id }}-{{ $days }}')" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Batal</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
