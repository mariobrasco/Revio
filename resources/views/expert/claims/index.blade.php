@extends('layouts.app')

@section('title', 'Klaim & Review · Revio')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-[#0F172A]">Klaim &amp; Review</h1>
            <p class="mt-1 text-sm text-slate-600">Tulis dan kirimkan hasil ulasan asinkron untuk proyek yang telah disetujui Developer (UC-05).</p>
        </div>
        <form method="POST" action="{{ route('expert.wallet.withdraw') }}" class="m-0" onsubmit="return confirm('Tarik seluruh saldo Rp {{ number_format($stats['balance'], 0, ',', '.') }} ke rekening bank Anda?')">
            @csrf
            <button type="submit" {{ $stats['balance'] <= 0 ? 'disabled' : '' }} class="px-4 py-2 rounded-lg bg-[#0F172A] text-white text-sm font-semibold hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed">
                Tarik Saldo
            </button>
        </form>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <p class="text-xs text-slate-500">Saldo Tersedia</p>
            <p class="mt-1 font-heading font-bold text-xl text-[#0F172A] tabular-nums">Rp {{ number_format($stats['balance'], 0, ',', '.') }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <p class="text-xs text-slate-500">Skor Reputasi</p>
            <p class="mt-1 font-heading font-bold text-xl text-[#B45309] tabular-nums">{{ $stats['reputation'] }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <p class="text-xs text-slate-500">Klaim Menunggu</p>
            <p class="mt-1 font-heading font-bold text-xl text-[#2563EB] tabular-nums">{{ $stats['pending_claims'] }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <p class="text-xs text-slate-500">Review Tervalidasi</p>
            <p class="mt-1 font-heading font-bold text-xl text-[#047857] tabular-nums">{{ $stats['validated_reviews'] }}</p>
        </div>
    </div>

    @if($claims->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <h2 class="font-heading font-bold text-lg text-[#0F172A]">Belum ada klaim review yang diajukan</h2>
            <p class="mt-1 text-sm text-slate-600">Telusuri Showcase Proyek dan pilih proyek yang sesuai keahlian Anda.</p>
            <a href="{{ route('expert.showcase.index') }}" class="mt-4 inline-block px-5 py-2.5 rounded-lg bg-[#0F172A] text-white text-sm font-semibold">Buka Showcase</a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($claims as $claim)
                @php
                    $project = $claim->project;
                    $review = $project->reviewResult;
                @endphp
                <article class="bg-white border border-slate-200 rounded-xl p-5 flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <x-status-chip :status="'Klaim '.$claim->claim_status" />
                            <x-status-chip :status="$project->skill_category" tone="info" />
                        </div>

                        <div>
                            <h2 class="font-heading font-bold text-base text-[#0F172A]">{{ $project->title }}</h2>
                            <p class="mt-1 text-xs text-slate-600">
                                Bounty: <strong class="tabular-nums text-[#0F172A]">Rp {{ number_format($project->bounty_amount, 0, ',', '.') }}</strong>
                                (Net: <span class="tabular-nums text-[#047857] font-semibold">Rp {{ number_format($project->netBountyAmount(), 0, ',', '.') }}</span>)
                            </p>
                        </div>

                        @if($claim->claim_status === 'Approved')
                            <div class="pt-2 border-t border-slate-100">
                                <x-pipeline :project="$project" />
                            </div>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-slate-100 space-y-2.5">
                        @if($claim->claim_status === 'Approved')
                            @if($project->project_status === 'In Review')
                                @if($review?->review_status === 'Needs Revision')
                                    <div class="rounded-lg border border-amber-200 bg-[#FFFBEB] p-3 text-xs text-[#B45309]">
                                        <strong>Revisi diminta:</strong> {{ $review->revision_note }}
                                    </div>
                                @endif
                                <button type="button" onclick="openModal('modalWriteReview-{{ $project->id }}')" class="w-full rounded-lg bg-[#0F172A] text-white py-2 px-3 text-sm font-semibold hover:bg-slate-800">
                                    @if($review?->review_status === 'Draft')
                                        Lanjutkan Draf Review
                                    @elseif($review?->review_status === 'Needs Revision')
                                        Perbaiki Review
                                    @else
                                        Tulis Review
                                    @endif
                                </button>
                            @elseif($project->project_status === 'Pending Validation')
                                @if($project->bounty_status === 'Disputed')
                                    <x-status-chip status="Sengketa · Menunggu Admin" tone="rose" />
                                @else
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs text-slate-600">Menunggu validasi Developer</span>
                                        <form method="POST" action="{{ route('expert.projects.dispute', $project) }}" class="m-0" onsubmit="return confirm('Ajukan sengketa ke Admin?')">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 text-xs font-semibold text-rose-700 hover:bg-rose-50">Sengketa</button>
                                        </form>
                                    </div>
                                @endif
                            @else
                                <p class="text-xs font-medium text-[#047857]">
                                    {{ $project->bounty_status === 'Refunded' ? 'Dana dikembalikan ke Developer' : 'Bounty berhasil dicairkan!' }}
                                </p>
                            @endif
                        @elseif($claim->claim_status === 'Pending')
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs text-slate-500">Menunggu persetujuan Developer</span>
                                <form method="POST" action="{{ route('expert.claims.cancel', $claim) }}" class="m-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:border-[#0F172A]">Batalkan Klaim</button>
                                </form>
                            </div>
                        @else
                            <p class="text-xs text-slate-500">Developer memilih Expert lain untuk proyek ini.</p>
                        @endif
                    </div>
                </article>

                <!-- Review Editor Modal (UC-05: Save Draft or Submit Review) -->
                @if($claim->claim_status === 'Approved' && $project->project_status === 'In Review')
                    <div id="modalWriteReview-{{ $project->id }}" class="hidden fixed inset-0 z-50 bg-slate-900/50 p-4 items-center justify-center" onclick="if(event.target===this)closeModal('modalWriteReview-{{ $project->id }}')">
                        <div class="bg-white border border-slate-200 rounded-xl shadow-lg w-full max-w-3xl max-h-[90vh] overflow-y-auto p-6 space-y-5">
                            <div class="flex items-start justify-between gap-4 border-b border-slate-200 pb-4">
                                <div>
                                    <h3 class="font-heading font-bold text-lg text-[#0F172A]">{{ $project->title }}</h3>
                                    <div class="mt-1 flex flex-wrap items-center gap-3 text-xs">
                                        <a href="{{ $project->repository_link }}" target="_blank" rel="noopener" class="font-semibold text-[#2563EB] hover:underline">Buka Repository</a>
                                        <a href="{{ $project->sandbox_link }}" target="_blank" rel="noopener" class="font-semibold text-[#2563EB] hover:underline">Buka Cloud Sandbox</a>
                                        <span class="text-slate-500">Fork sandbox untuk menguji perubahan secara terpisah</span>
                                    </div>
                                </div>
                                <button type="button" onclick="closeModal('modalWriteReview-{{ $project->id }}')" class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-500">&times;</button>
                            </div>

                            @if($review?->review_status === 'Needs Revision')
                                <div class="rounded-lg border border-amber-200 bg-[#FFFBEB] p-3.5 text-xs text-[#B45309]">
                                    <strong>Catatan revisi Developer:</strong> {{ $review->revision_note }}
                                </div>
                            @endif

                            <form method="POST" action="{{ route('expert.reviews.save', $project) }}" class="space-y-4">
                                @csrf
                                <div>
                                    <label for="ann-{{ $project->id }}" class="block text-xs font-semibold text-[#0F172A] mb-1.5">
                                        Anotasi Kode <span class="font-normal text-slate-500">(mis. file &amp; nomor baris)</span>
                                    </label>
                                    <textarea id="ann-{{ $project->id }}" name="annotation" rows="3" placeholder="Baris 24 pada app.js: ..." class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs focus:border-[#2563EB] focus:outline-none">{{ old('annotation', $review?->annotation) }}</textarea>
                                </div>

                                <div>
                                    <label for="com-{{ $project->id }}" class="block text-xs font-semibold text-[#0F172A] mb-1.5">
                                        Komentar Umum <span class="text-rose-600">*</span>
                                    </label>
                                    <textarea id="com-{{ $project->id }}" name="comment" rows="3" placeholder="Penilaian keseluruhan mengenai arsitektur dan kualitas kode…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none">{{ old('comment', $review?->comment) }}</textarea>
                                </div>

                                <div>
                                    <label for="prob-{{ $project->id }}" class="block text-xs font-semibold text-[#0F172A] mb-1.5">
                                        Identifikasi Masalah <span class="text-rose-600">*</span> <span class="font-normal text-slate-500">(satu masalah per baris)</span>
                                    </label>
                                    <textarea id="prob-{{ $project->id }}" name="problem_identification" rows="3" placeholder="Bug, celah keamanan, atau edge-case yang ditemukan…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none">{{ old('problem_identification', $review?->problem_identification) }}</textarea>
                                </div>

                                <div>
                                    <label for="sug-{{ $project->id }}" class="block text-xs font-semibold text-[#0F172A] mb-1.5">
                                        Saran Perbaikan <span class="text-rose-600">*</span>
                                    </label>
                                    <textarea id="sug-{{ $project->id }}" name="improvement_suggestion" rows="3" placeholder="Langkah konkret perbaikan yang direkomendasikan…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none">{{ old('improvement_suggestion', $review?->improvement_suggestion) }}</textarea>
                                </div>

                                <div>
                                    <label for="fork-{{ $project->id }}" class="block text-xs font-semibold text-[#0F172A] mb-1.5">
                                        Tautan Fork Sandbox <span class="font-normal text-slate-500">(opsional)</span>
                                    </label>
                                    <input id="fork-{{ $project->id }}" name="sandbox_fork_link" type="url" value="{{ old('sandbox_fork_link', $review?->sandbox_fork_link) }}" placeholder="https://codesandbox.io/s/..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none">
                                </div>

                                <div class="flex flex-wrap items-center gap-2.5 pt-2">
                                    <button type="submit" name="action" value="submit" class="px-5 py-2.5 rounded-lg bg-[#0F172A] text-white text-sm font-semibold hover:bg-slate-800">Kirim Review</button>
                                    <button type="submit" name="action" value="draft" class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-[#0F172A] hover:border-[#0F172A]">Simpan Draf</button>
                                    <button type="button" onclick="closeModal('modalWriteReview-{{ $project->id }}')" class="px-4 py-2.5 rounded-lg text-sm font-semibold text-slate-600 hover:bg-slate-100">Batal</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</div>
@endsection
