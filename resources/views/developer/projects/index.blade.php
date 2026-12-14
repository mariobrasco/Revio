@extends('layouts.app')

@section('title', 'Proyek Saya · Revio')

@section('content')
<div class="space-y-6">
    <!-- Header & Primary Decisions -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-[#0F172A]">Proyek Saya</h1>
            <p class="mt-1 text-sm text-slate-600">Setujui klaim Expert, validasi hasil audit kode, dan pantau dana bounty yang terkunci di escrow.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" onclick="openModal('modalTopUp')" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-[#0F172A] hover:border-[#0F172A] transition-colors">
                Top-Up Saldo
            </button>
            <a href="{{ route('developer.projects.create') }}" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white text-sm font-semibold hover:bg-slate-800 transition-colors">
                Unggah Proyek
            </a>
        </div>
    </div>

    <!-- Real Wallet & Action Summary Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <p class="text-xs text-slate-500">Saldo Tersedia</p>
            <p class="mt-1 font-heading font-bold text-xl text-[#0F172A] tabular-nums">Rp {{ number_format($stats['balance'], 0, ',', '.') }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <p class="text-xs text-slate-500">Dana Terkunci Escrow</p>
            <p class="mt-1 font-heading font-bold text-xl text-[#B45309] tabular-nums">Rp {{ number_format($stats['locked'], 0, ',', '.') }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <p class="text-xs text-slate-500">Perlu Validasi Anda</p>
            <p class="mt-1 font-heading font-bold text-xl text-[#2563EB] tabular-nums">{{ $stats['pending_validation'] }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <p class="text-xs text-slate-500">Audit Selesai</p>
            <p class="mt-1 font-heading font-bold text-xl text-[#047857] tabular-nums">{{ $stats['completed'] }}</p>
        </div>
    </div>

    <!-- Status Filter Tabs -->
    <div class="flex flex-wrap items-center gap-2">
        @foreach(['Semua', 'Open', 'In Review', 'Pending Validation', 'Completed'] as $st)
            <a
                href="{{ route('developer.projects.index', ['status' => $st]) }}"
                class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition-colors {{ $statusFilter === $st ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-400 hover:text-[#0F172A]' }}"
            >
                {{ $st }}
            </a>
        @endforeach
    </div>

    <!-- Projects Grid -->
    @if($projects->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <h2 class="font-heading font-bold text-lg text-[#0F172A]">Belum ada proyek pada filter "{{ $statusFilter }}"</h2>
            <p class="mt-1.5 text-sm text-slate-600 max-w-md mx-auto">
                Unggah proyek dengan tautan repository dan cloud sandbox untuk mendapatkan ulasan dari Expert terverifikasi.
            </p>
            <a href="{{ route('developer.projects.create') }}" class="mt-5 inline-block px-5 py-2.5 rounded-lg bg-[#0F172A] text-white text-sm font-semibold hover:bg-slate-800">
                Unggah Proyek Pertama
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($projects as $project)
                <article class="bg-white border {{ $project->isPremiumActive() ? 'border-amber-400' : 'border-slate-200' }} rounded-xl p-4 flex flex-col justify-between transition-colors hover:border-slate-400">
                    <div class="space-y-3.5">
                        <x-project-thumbnail :project="$project" />

                        <div class="flex flex-wrap items-center gap-1.5">
                            <x-status-chip :status="$project->skill_category" tone="info" />
                            <x-status-chip :status="'Dana '.$project->bounty_status" :tone="$project->bounty_status === 'Released' || $project->bounty_status === 'Locked' ? 'emerald' : 'rose'" />
                            @if($project->isPremiumActive())
                                <x-status-chip status="Premium" tone="amber" />
                            @endif
                        </div>

                        <div>
                            <h2 class="font-heading font-bold text-base text-[#0F172A] line-clamp-2">{{ $project->title }}</h2>
                            <p class="mt-1 text-xs text-slate-500">
                                Bounty: <strong class="font-heading text-sm text-[#B45309] tabular-nums">Rp {{ number_format($project->bounty_amount, 0, ',', '.') }}</strong>
                            </p>
                        </div>

                        <div class="pt-2 border-t border-slate-100">
                            <x-pipeline :project="$project" />
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100">
                        @if($project->project_status === 'Open')
                            <button
                                type="button"
                                onclick="openModal('modalClaims-{{ $project->id }}')"
                                class="w-full rounded-lg border border-[#0F172A] text-[#0F172A] hover:bg-[#0F172A] hover:text-white py-2 px-3 text-sm font-semibold transition-colors"
                            >
                                Lihat Klaim Expert ({{ $project->pendingClaims->count() }})
                            </button>
                        @elseif($project->project_status === 'In Review')
                            <p class="text-xs font-medium text-slate-600">
                                Sedang direview oleh <strong class="text-[#0F172A]">{{ $project->expert?->name }}</strong>
                            </p>
                        @elseif($project->project_status === 'Pending Validation')
                            @if($project->bounty_status === 'Disputed')
                                <x-status-chip status="Sengketa · Menunggu Admin" tone="rose" />
                            @else
                                <button
                                    type="button"
                                    onclick="openModal('modalReview-{{ $project->id }}')"
                                    class="w-full rounded-lg bg-[#2563EB] text-white hover:bg-blue-700 py-2 px-3 text-sm font-semibold transition-colors"
                                >
                                    Periksa &amp; Validasi Review
                                </button>
                            @endif
                        @else
                            <p class="text-xs text-slate-600">
                                @if($project->bounty_status === 'Refunded')
                                    Dana dikembalikan penuh oleh Admin
                                @else
                                    Bounty cair &middot; komisi Rp {{ number_format($project->commission_amount, 0, ',', '.') }}
                                @endif
                            </p>
                        @endif
                    </div>
                </article>

                <!-- Modal Claims (UC-04) -->
                @if($project->project_status === 'Open')
                    <div id="modalClaims-{{ $project->id }}" class="hidden fixed inset-0 z-50 bg-slate-900/50 p-4 items-center justify-center" onclick="if(event.target===this)closeModal('modalClaims-{{ $project->id }}')">
                        <div class="bg-white border border-slate-200 rounded-xl shadow-lg w-full max-w-2xl max-h-[90vh] overflow-y-auto p-6 space-y-4">
                            <div class="flex items-start justify-between gap-4 border-b border-slate-200 pb-4">
                                <div>
                                    <h3 class="font-heading font-bold text-lg text-[#0F172A]">Expert yang Mengajukan Klaim</h3>
                                    <p class="mt-0.5 text-xs text-slate-600">Pilih satu Expert terbaik untuk "{{ $project->title }}". Klaim lain otomatis ditolak (SM-03).</p>
                                </div>
                                <button type="button" onclick="closeModal('modalClaims-{{ $project->id }}')" class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-500 hover:bg-slate-50">&times;</button>
                            </div>

                            <div class="space-y-3">
                                @forelse($project->pendingClaims as $claim)
                                    @php
                                        $exp = $claim->expert;
                                        $avgDepth = $exp->getAverageDepthScore();
                                        $valCount = $exp->getValidatedReviews(false)->count();
                                    @endphp
                                    <div class="rounded-xl border border-slate-200 bg-[#F8FAFC] p-4 space-y-2.5">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <p class="font-heading font-bold text-sm text-[#0F172A]">{{ $exp->name }}</p>
                                            <x-status-chip :status="'Reputasi '.$exp->reputation_score" tone="amber" />
                                        </div>
                                        <p class="text-xs text-slate-600">
                                            Keahlian: {{ implode(', ', $exp->skills ?? []) }} &middot; {{ $valCount }} review valid (Kedalaman {{ $avgDepth }}/100)
                                        </p>
                                        @if($claim->pitch_note)
                                            <p class="text-sm text-slate-700 bg-white border border-slate-200 rounded-lg p-3">{{ $claim->pitch_note }}</p>
                                        @endif
                                        <div class="flex flex-wrap items-center gap-2 pt-1">
                                            <form method="POST" action="{{ route('developer.claims.approve', $claim) }}" class="m-0">
                                                @csrf
                                                <button type="submit" class="px-3.5 py-2 rounded-lg bg-[#0F172A] text-white text-xs font-semibold hover:bg-slate-800">
                                                    Setujui Expert
                                                </button>
                                            </form>
                                            <a href="{{ route('portfolio.show', $exp) }}" target="_blank" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-[#0F172A] hover:border-[#0F172A]">
                                                Lihat Portofolio
                                            </a>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-sm text-slate-500 py-4 text-center">Belum ada klaim yang masuk. Proyek Anda aktif tampil di Showcase.</p>
                                @endforelse
                            </div>

                            <div class="pt-2 flex justify-end">
                                <button type="button" onclick="closeModal('modalClaims-{{ $project->id }}')" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Tutup</button>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Modal Validate Review (UC-06, UC-14) -->
                @if($project->project_status === 'Pending Validation' && $project->reviewResult)
                    @php $rev = $project->reviewResult; @endphp
                    <div id="modalReview-{{ $project->id }}" class="hidden fixed inset-0 z-50 bg-slate-900/50 p-4 items-center justify-center" onclick="if(event.target===this)closeModal('modalReview-{{ $project->id }}')">
                        <div class="bg-white border border-slate-200 rounded-xl shadow-lg w-full max-w-3xl max-h-[90vh] overflow-y-auto p-6 space-y-5">
                            <div class="flex items-start justify-between gap-4 border-b border-slate-200 pb-4">
                                <div>
                                    <h3 class="font-heading font-bold text-lg text-[#0F172A]">Hasil Review: {{ $project->title }}</h3>
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-600">
                                        <span>oleh <strong class="text-[#0F172A]">{{ $project->expert?->name }}</strong></span>
                                        <x-status-chip :status="'Reputasi '.$project->expert?->reputation_score" tone="amber" />
                                        <a href="{{ $project->repository_link }}" target="_blank" rel="noopener" class="text-[#2563EB] font-semibold hover:underline">Repository</a>
                                        <a href="{{ $project->sandbox_link }}" target="_blank" rel="noopener" class="text-[#2563EB] font-semibold hover:underline">Sandbox</a>
                                    </div>
                                </div>
                                <button type="button" onclick="closeModal('modalReview-{{ $project->id }}')" class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-500 hover:bg-slate-50">&times;</button>
                            </div>

                            <div class="rounded-lg border border-emerald-200 bg-[#ECFDF5] p-3.5 text-xs text-[#047857]">
                                Bounty: <strong>Rp {{ number_format($project->bounty_amount, 0, ',', '.') }}</strong> &middot;
                                Expert menerima <strong>Rp {{ number_format($project->netBountyAmount(), 0, ',', '.') }}</strong> setelah komisi platform 2,5% (Rp {{ number_format($project->calculateCommission(), 0, ',', '.') }}).
                            </div>

                            <div class="space-y-3 text-sm">
                                <div class="rounded-xl border border-slate-200 bg-[#F8FAFC] p-4">
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        <strong class="text-[#0F172A]">Anotasi Kode</strong>
                                        <span class="text-xs text-slate-500">catatan per bagian kode</span>
                                    </div>
                                    <p class="text-slate-700 whitespace-pre-wrap break-words leading-relaxed font-mono text-xs">{{ $rev->annotation ?: 'Tidak diisi' }}</p>
                                </div>

                                <div class="rounded-xl border border-slate-200 bg-[#F8FAFC] p-4">
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        <strong class="text-[#0F172A]">Komentar Umum</strong>
                                        <span class="text-xs text-slate-500">penilaian keseluruhan</span>
                                    </div>
                                    <p class="text-slate-700 whitespace-pre-wrap break-words leading-relaxed">{{ $rev->comment ?: 'Tidak diisi' }}</p>
                                </div>

                                <div class="rounded-xl border border-rose-200 bg-rose-50/40 p-4">
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        <strong class="text-rose-900">Identifikasi Masalah</strong>
                                        <span class="text-xs text-rose-700">yang perlu diperbaiki</span>
                                    </div>
                                    <p class="text-slate-800 whitespace-pre-wrap break-words leading-relaxed">{{ $rev->problem_identification ?: 'Tidak diisi' }}</p>
                                </div>

                                <div class="rounded-xl border border-emerald-200 bg-[#ECFDF5]/50 p-4">
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        <strong class="text-[#047857]">Saran Perbaikan</strong>
                                        <span class="text-xs text-[#047857]">langkah konkret</span>
                                    </div>
                                    <p class="text-slate-800 whitespace-pre-wrap break-words leading-relaxed">{{ $rev->improvement_suggestion ?: 'Tidak diisi' }}</p>
                                </div>

                                @if($rev->sandbox_fork_link)
                                    <div class="rounded-xl border border-blue-200 bg-blue-50/50 p-4 flex items-center justify-between">
                                        <strong class="text-[#0F172A] text-xs">Eksperimen Fork Sandbox Expert</strong>
                                        <a href="{{ $rev->sandbox_fork_link }}" target="_blank" rel="noopener" class="text-xs font-semibold text-[#2563EB] hover:underline">Buka Fork Sandbox</a>
                                    </div>
                                @endif
                            </div>

                            <!-- Validate & Release Form -->
                            <form method="POST" action="{{ route('developer.projects.validate', $project) }}" class="pt-4 border-t border-slate-200 space-y-3">
                                @csrf
                                <label class="flex items-center gap-2.5 text-sm text-[#0F172A] cursor-pointer">
                                    <input type="checkbox" required onchange="document.getElementById('btnVal-{{ $project->id }}').disabled = !this.checked" class="rounded text-[#2563EB] focus:ring-[#2563EB]">
                                    <span>Saya sudah membaca dan memverifikasi seluruh hasil review</span>
                                </label>
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <button type="submit" id="btnVal-{{ $project->id }}" disabled class="px-4 py-2 rounded-lg bg-[#0F172A] text-white text-sm font-semibold hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed">
                                        Validasi &amp; Cairkan Bounty
                                    </button>
                                    <button type="button" onclick="closeModal('modalReview-{{ $project->id }}')" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                        Tutup
                                    </button>
                                </div>
                            </form>

                            <!-- Request Revision & Dispute -->
                            <div class="pt-4 border-t border-slate-200 space-y-4">
                                <form method="POST" action="{{ route('developer.projects.revise', $project) }}" class="space-y-2">
                                    @csrf
                                    <label for="revNote-{{ $project->id }}" class="block text-xs font-semibold text-[#0F172A]">Catatan Revisi (jika review belum sesuai)</label>
                                    <textarea id="revNote-{{ $project->id }}" name="revision_note" rows="2" placeholder="Tuliskan bagian yang perlu diperbaiki Expert…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none"></textarea>
                                    <button type="submit" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-[#0F172A] hover:border-[#0F172A]">
                                        Minta Revisi
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('developer.projects.dispute', $project) }}" onsubmit="return confirm('Ajukan sengketa? Dana bounty akan ditahan sampai Admin melakukan investigasi.')">
                                    @csrf
                                    <button type="submit" class="px-3.5 py-2 rounded-lg bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700">
                                        Ajukan Sengketa ke Admin
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</div>

<!-- Modal Top-Up Saldo -->
<div id="modalTopUp" class="hidden fixed inset-0 z-50 bg-slate-900/50 p-4 items-center justify-center" onclick="if(event.target===this)closeModal('modalTopUp')">
    <div class="bg-white border border-slate-200 rounded-xl shadow-lg w-full max-w-md p-6 space-y-4">
        <div class="flex items-start justify-between border-b border-slate-200 pb-3">
            <div>
                <h3 class="font-heading font-bold text-lg text-[#0F172A]">Top-Up Saldo Developer</h3>
                <p class="mt-0.5 text-xs text-slate-500">Tambahkan saldo untuk mengunci dana bounty proyek di escrow (UC-12).</p>
            </div>
            <button type="button" onclick="closeModal('modalTopUp')" class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-500 hover:bg-slate-50">&times;</button>
        </div>

        <form method="POST" action="{{ route('developer.wallet.topup') }}" class="space-y-4">
            @csrf
            <div>
                <label for="topup_amount" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Nominal Top-Up (Rp)</label>
                <input id="topup_amount" name="amount" type="number" min="10000" step="5000" value="500000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none" required>
            </div>

            <div>
                <label for="topup_method" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Metode Pembayaran</label>
                <select id="topup_method" name="payment_method" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:border-[#2563EB] focus:outline-none">
                    <option value="QRIS">QRIS</option>
                    <option value="Virtual Account">Virtual Account</option>
                    <option value="E-Wallet">E-Wallet</option>
                </select>
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                <input type="checkbox" name="simulate_fail" value="1" class="rounded text-[#2563EB]">
                <span>Simulasikan pembayaran gagal (demo SM-05)</span>
            </label>

            <div class="flex items-center gap-2.5 pt-2">
                <button type="submit" class="flex-1 rounded-lg bg-[#0F172A] text-white py-2.5 text-sm font-semibold hover:bg-slate-800">
                    Konfirmasi &amp; Bayar
                </button>
                <button type="button" onclick="closeModal('modalTopUp')" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
