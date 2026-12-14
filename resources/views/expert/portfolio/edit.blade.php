@extends('layouts.app')

@section('title', 'Portofolio Saya · Revio')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-[#0F172A]">Portofolio Saya</h1>
            <p class="mt-1 text-sm text-slate-600">Dilihat oleh Developer saat memilih klaim dan Perusahaan saat rekrutmen talenta (UC-09).</p>
        </div>
        <a href="{{ route('portfolio.show', $expert) }}" target="_blank" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white text-sm font-semibold hover:bg-slate-800 shrink-0">
            Pratinjau Dokumen CV / PDF
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Portfolio Form -->
        <div class="lg:col-span-5 bg-white border border-slate-200 rounded-xl p-6 space-y-5">
            <h2 class="font-heading font-bold text-lg text-[#0F172A]">Profil &amp; Kurasi Tampilan</h2>

            <form method="POST" action="{{ route('expert.portfolio.update') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="portfolio_headline" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Headline</label>
                    <input id="portfolio_headline" name="portfolio_headline" type="text" value="{{ old('portfolio_headline', $expert->portfolio_headline) }}" placeholder="Contoh: Frontend Reviewer · 2 Tahun" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none">
                </div>

                <div>
                    <label for="portfolio_bio" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Tentang Saya</label>
                    <textarea id="portfolio_bio" name="portfolio_bio" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none">{{ old('portfolio_bio', $expert->portfolio_bio) }}</textarea>
                </div>

                <div>
                    <label for="portfolio_link" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Tautan (GitHub / LinkedIn)</label>
                    <input id="portfolio_link" name="portfolio_link" type="url" value="{{ old('portfolio_link', $expert->portfolio_link) }}" placeholder="https://github.com/..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="contact_email" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Email Kontak</label>
                        <input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', $expert->contact_email ?: $expert->email) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none">
                    </div>

                    <div>
                        <label for="contact_phone" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Nomor Telepon / WA</label>
                        <input id="contact_phone" name="contact_phone" type="tel" value="{{ old('contact_phone', $expert->contact_phone) }}" placeholder="+62..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#2563EB] focus:outline-none">
                    </div>
                </div>

                <div>
                    <p class="block text-xs font-semibold text-[#0F172A] mb-2">Keahlian</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($categories as $cat)
                            <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-[#0F172A] cursor-pointer">
                                <input type="checkbox" name="skills[]" value="{{ $cat }}" {{ in_array($cat, old('skills', $expert->skills ?? [])) ? 'checked' : '' }} class="rounded text-[#2563EB]">
                                <span>{{ $cat }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <label class="flex items-center gap-2.5 text-xs font-medium text-[#0F172A] cursor-pointer pt-1">
                    <input type="checkbox" name="portfolio_public" value="1" {{ old('portfolio_public', $expert->portfolio_public) ? 'checked' : '' }} class="rounded text-[#2563EB]">
                    <span>Tampilkan portofolio ke Developer &amp; Perusahaan</span>
                </label>

                <div>
                    <label for="portfolio_pdf" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Unggah Lampiran CV PDF (maks 2 MB)</label>
                    <input id="portfolio_pdf" name="portfolio_pdf" type="file" accept="application/pdf" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                </div>

                @if($expert->portfolio_file)
                    <div class="rounded-lg border border-slate-200 bg-[#F8FAFC] p-3 flex items-center justify-between gap-2 text-xs">
                        <span class="font-medium text-[#0F172A]">Lampiran PDF tersimpan</span>
                        <a href="{{ asset('storage/'.$expert->portfolio_file) }}" target="_blank" class="font-semibold text-[#2563EB] hover:underline">Buka PDF</a>
                    </div>
                @endif

                <div class="pt-2 border-t border-slate-200 space-y-2">
                    <p class="text-xs font-semibold text-[#0F172A]">Pilih Review yang Ditampilkan</p>
                    @forelse($validatedReviews as $rev)
                        @php $isHidden = in_array($rev->id, $expert->hidden_review_ids ?? [], true); @endphp
                        <label class="flex items-start gap-2.5 text-xs text-slate-700 cursor-pointer">
                            <input type="checkbox" name="visible_reviews[]" value="{{ $rev->id }}" {{ !$isHidden ? 'checked' : '' }} class="mt-0.5 rounded text-[#2563EB]">
                            <span>{{ $rev->project->title }} &middot; Kedalaman {{ $rev->depthScore() }}/100</span>
                        </label>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada review tervalidasi.</p>
                    @endforelse
                </div>

                <button type="submit" class="w-full rounded-lg bg-[#0F172A] text-white py-2.5 text-sm font-semibold hover:bg-slate-800">
                    Simpan Portofolio
                </button>
            </form>

            @if($expert->portfolio_file)
                <form method="POST" action="{{ route('expert.portfolio.deletePdf') }}" class="pt-2 border-t border-slate-100">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full rounded-lg border border-rose-200 text-rose-700 py-2 text-xs font-semibold hover:bg-rose-50">
                        Hapus Lampiran PDF
                    </button>
                </form>
            @endif
        </div>

        <!-- Right: Live Preview -->
        <div class="lg:col-span-7 bg-white border border-slate-200 rounded-xl p-6 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 pb-4">
                <div>
                    <h2 class="font-heading font-extrabold text-xl text-[#0F172A]">{{ $expert->name }}</h2>
                    <p class="mt-0.5 text-sm text-slate-600">{{ $expert->portfolio_headline ?: 'Expert di Revio' }}</p>
                </div>
                <x-status-chip :status="'Reputasi '.$expert->reputation_score" tone="amber" />
            </div>

            @if(!empty($expert->skills))
                <div class="flex flex-wrap gap-1.5">
                    @foreach($expert->skills as $sk)
                        <span class="text-xs font-medium text-slate-700 bg-slate-100 border border-slate-200 px-2.5 py-0.5 rounded">{{ $sk }}</span>
                    @endforeach
                </div>
            @endif

            @if($expert->portfolio_bio)
                <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $expert->portfolio_bio }}</p>
            @endif

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="rounded-lg bg-[#F8FAFC] border border-slate-200 p-3">
                    <p class="text-xs text-slate-500">Reputasi</p>
                    <p class="mt-0.5 font-heading font-bold text-lg text-[#0F172A] tabular-nums">{{ $expert->reputation_score }}</p>
                </div>
                <div class="rounded-lg bg-[#F8FAFC] border border-slate-200 p-3">
                    <p class="text-xs text-slate-500">Review Valid</p>
                    <p class="mt-0.5 font-heading font-bold text-lg text-[#0F172A] tabular-nums">{{ $expert->getValidatedReviews(false)->count() }}</p>
                </div>
                <div class="rounded-lg bg-[#F8FAFC] border border-slate-200 p-3">
                    <p class="text-xs text-slate-500">Rata-rata Detail</p>
                    <p class="mt-0.5 font-heading font-bold text-lg text-[#0F172A] tabular-nums">{{ $expert->getAverageDepthScore() }}/100</p>
                </div>
                <div class="rounded-lg bg-[#F8FAFC] border border-slate-200 p-3">
                    <p class="text-xs text-slate-500">Masalah Ditemukan</p>
                    <p class="mt-0.5 font-heading font-bold text-lg text-[#0F172A] tabular-nums">{{ $expert->getTotalProblemsIdentified() }}</p>
                </div>
            </div>

            <div class="space-y-3 pt-2">
                <h3 class="font-heading font-bold text-base text-[#0F172A]">Riwayat Review Tervalidasi</h3>
                @forelse($expert->getValidatedReviews(false) as $rev)
                    @php $score = $rev->depthScore(); @endphp
                    <div class="rounded-xl border border-slate-200 bg-[#F8FAFC] p-4 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <strong class="font-heading text-sm text-[#0F172A]">{{ $rev->project->title }}</strong>
                            <x-status-chip :status="$rev->project->skill_category" tone="info" />
                        </div>
                        <p class="text-xs text-slate-500">
                            Kualitas: <strong class="text-[#0F172A]">{{ $rev->depthLabel() }}</strong> ({{ $score }}/100) &middot; {{ $rev->problemCount() }} masalah teridentifikasi
                        </p>
                        <p class="text-sm text-slate-700 leading-relaxed">{{ $rev->comment }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada review tervalidasi yang ditampilkan.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
