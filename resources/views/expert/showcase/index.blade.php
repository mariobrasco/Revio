@extends('layouts.app')

@section('title', 'Showcase Proyek · Revio')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-[#0F172A]">Showcase Proyek</h1>
        <p class="mt-1 text-sm text-slate-600">Pilih proyek yang sesuai dengan keahlian Anda (UC-02, UC-13), lalu ajukan klaim review (UC-03).</p>
    </div>

    <!-- Search & Sort Bar -->
    <form method="GET" action="{{ route('expert.showcase.index') }}" class="flex flex-col sm:flex-row gap-3">
        <input
            name="q"
            value="{{ $search }}"
            placeholder="Cari judul proyek, kategori, atau Developer…"
            class="flex-1 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
        >
        <input type="hidden" name="flt" value="{{ $filter }}">
        <select name="srt" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#2563EB] focus:outline-none">
            <option value="new" {{ $sort === 'new' ? 'selected' : '' }}>Terbaru</option>
            <option value="bounty" {{ $sort === 'bounty' ? 'selected' : '' }}>Bounty Tertinggi</option>
            <option value="old" {{ $sort === 'old' ? 'selected' : '' }}>Terlama</option>
        </select>
        <button type="submit" class="px-5 py-2 rounded-lg bg-[#0F172A] text-white text-sm font-semibold hover:bg-slate-800">Cari</button>
    </form>

    <!-- Category Filter Chips -->
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('expert.showcase.index', ['flt' => 'all', 'q' => $search, 'srt' => $sort]) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold border {{ $filter === 'all' ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-400' }}">Semua</a>
        @if(!empty($expertSkills))
            <a href="{{ route('expert.showcase.index', ['flt' => 'mine', 'q' => $search, 'srt' => $sort]) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold border {{ $filter === 'mine' ? 'bg-[#2563EB] text-white border-[#2563EB]' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-400' }}">
                Keahlian Saya ({{ implode(', ', $expertSkills) }})
            </a>
        @endif
        @foreach($categories as $cat)
            <a href="{{ route('expert.showcase.index', ['flt' => $cat, 'q' => $search, 'srt' => $sort]) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold border {{ $filter === $cat ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-400' }}">{{ $cat }}</a>
        @endforeach
    </div>

    <p class="text-xs font-medium text-slate-500 tabular-nums">{{ $projects->total() }} proyek tersedia di showcase</p>

    @if($projects->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <h2 class="font-heading font-bold text-lg text-[#0F172A]">Tidak ada proyek yang sesuai kriteria saat ini</h2>
            <p class="mt-1 text-sm text-slate-600">Reset filter atau pilih kategori keahlian lain untuk melihat proyek terbuka.</p>
            <a href="{{ route('expert.showcase.index') }}" class="mt-4 inline-block px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-[#0F172A]">Reset Filter</a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($projects as $project)
                @php
                    $existingClaim = $myClaimsByProject->get($project->id);
                @endphp
                <article class="bg-white border {{ $project->isPremiumActive() ? 'border-amber-400' : 'border-slate-200' }} rounded-xl p-4 flex flex-col justify-between transition-colors hover:border-slate-400">
                    <div class="space-y-3">
                        <div class="cursor-pointer" onclick="openModal('modalProject-{{ $project->id }}')">
                            <x-project-thumbnail :project="$project" />
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <x-status-chip :status="$project->skill_category" tone="info" />
                            @if($project->isPremiumActive())
                                <x-status-chip status="Premium" tone="amber" />
                            @else
                                <x-status-chip status="Escrow Secured" tone="emerald" />
                            @endif
                        </div>

                        <h2 class="font-heading font-bold text-base text-[#0F172A] line-clamp-2">{{ $project->title }}</h2>
                        <p class="text-xs text-slate-500">oleh {{ $project->developer->name }} &middot; {{ $project->created_at->format('d M Y') }}</p>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 space-y-3">
                        <div class="flex items-baseline justify-between">
                            <span class="text-xs text-slate-500">Bounty Escrow</span>
                            <span class="font-heading font-bold text-lg text-[#B45309] tabular-nums">
                                Rp {{ number_format($project->bounty_amount, 0, ',', '.') }}
                            </span>
                        </div>

                        @if($existingClaim)
                            <div class="flex items-center justify-between gap-2">
                                <x-status-chip :status="'Klaim '.$existingClaim->claim_status" />
                                @if($existingClaim->claim_status === 'Pending')
                                    <form method="POST" action="{{ route('expert.claims.cancel', $existingClaim) }}" class="m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:border-[#0F172A]">
                                            Batalkan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @else
                            <button type="button" onclick="openModal('modalProject-{{ $project->id }}')" class="w-full rounded-lg border border-[#0F172A] text-[#0F172A] hover:bg-[#0F172A] hover:text-white py-2 px-3 text-sm font-semibold transition-colors">
                                Detail &amp; Klaim
                            </button>
                        @endif
                    </div>
                </article>

                <!-- Project Info & Claim Modal (UC-02 & UC-03) -->
                <div id="modalProject-{{ $project->id }}" class="hidden fixed inset-0 z-50 bg-slate-900/50 p-4 items-center justify-center" onclick="if(event.target===this)closeModal('modalProject-{{ $project->id }}')">
                    <div class="bg-white border border-slate-200 rounded-xl shadow-lg w-full max-w-xl max-h-[90vh] overflow-y-auto p-6 space-y-4">
                        <div class="flex items-start justify-between gap-4 border-b border-slate-200 pb-3">
                            <h3 class="font-heading font-bold text-lg text-[#0F172A]">{{ $project->title }}</h3>
                            <button type="button" onclick="closeModal('modalProject-{{ $project->id }}')" class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-500">&times;</button>
                        </div>

                        <x-project-thumbnail :project="$project" />

                        <div class="flex flex-wrap items-center gap-1.5">
                            <x-status-chip :status="$project->skill_category" tone="info" />
                            <x-status-chip :status="'Dana '.$project->bounty_status" tone="emerald" />
                            @if($project->isPremiumActive())
                                <x-status-chip status="Premium" tone="amber" />
                            @endif
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-[#F8FAFC] p-4 text-xs space-y-1.5 text-slate-700">
                            <p>Developer: <strong class="text-[#0F172A]">{{ $project->developer->name }}</strong> &middot; {{ $project->created_at->format('d M Y') }}</p>
                            <p>Bounty Escrow: <strong class="text-[#0F172A] tabular-nums">Rp {{ number_format($project->bounty_amount, 0, ',', '.') }}</strong></p>
                            <p>Estimasi diterima Expert: <strong class="text-[#047857] tabular-nums">Rp {{ number_format($project->netBountyAmount(), 0, ',', '.') }}</strong> (setelah komisi platform 2,5%)</p>
                            <p>Klaim masuk saat ini: <strong class="tabular-nums">{{ $project->claims->where('claim_status', 'Pending')->count() }}</strong></p>
                        </div>

                        <p class="text-xs text-slate-500">Tautan repository dan cloud sandbox akan terbuka penuh setelah Developer menyetujui klaim Anda (UC-04).</p>

                        @if(!$existingClaim)
                            <form method="POST" action="{{ route('expert.showcase.claim', $project) }}" class="space-y-3">
                                @csrf
                                <div>
                                    <label for="pitch-{{ $project->id }}" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Catatan singkat untuk Developer (opsional)</label>
                                    <textarea id="pitch-{{ $project->id }}" name="pitch_note" rows="3" placeholder="Jelaskan pendekatan audit kode yang akan Anda lakukan…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"></textarea>
                                </div>
                                <div class="flex gap-2.5">
                                    <button type="submit" class="flex-1 rounded-lg bg-[#0F172A] text-white py-2.5 text-sm font-semibold hover:bg-slate-800">Ajukan Klaim Review</button>
                                    <button type="button" onclick="closeModal('modalProject-{{ $project->id }}')" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Tutup</button>
                                </div>
                            </form>
                        @else
                            <div class="flex justify-end">
                                <button type="button" onclick="closeModal('modalProject-{{ $project->id }}')" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Tutup</button>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div>{{ $projects->links() }}</div>
    @endif
</div>
@endsection
