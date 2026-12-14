@extends('layouts.app')

@section('title', 'Dokumen Portofolio · '.$expert->name)

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 noprint">
        <div>
            <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-[#0F172A]">Dokumen Portofolio Talenta</h1>
            <p class="mt-1 text-sm text-slate-600">Rekam jejak resmi code review tervalidasi di platform Revio.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            @if(auth()->user()->role === 'Perusahaan')
                <a href="mailto:{{ $expert->contact_email ?: $expert->email }}" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white text-sm font-semibold hover:bg-slate-800">
                    Hubungi Talenta
                </a>
            @endif
            @if($expert->portfolio_file)
                <a href="{{ asset('storage/'.$expert->portfolio_file) }}" target="_blank" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-[#0F172A] hover:border-[#0F172A]">
                    Lampiran PDF
                </a>
            @endif
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-[#0F172A] hover:border-[#0F172A]">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <div class="paper">
        <div class="ph">
            <h1>{{ mb_strtoupper($expert->name) }}</h1>
            <div>{{ $expert->portfolio_headline ?: 'Code Reviewer Terverifikasi · Revio' }}</div>
            <div class="pc">
                Email: {{ $expert->contact_email ?: $expert->email }}
                @if($expert->contact_phone) &middot; Telepon: {{ $expert->contact_phone }} @endif
                @if($expert->portfolio_link) &middot; {{ $expert->portfolio_link }} @endif
            </div>
        </div>

        <h4>Profil Singkat</h4>
        <p>{{ $expert->portfolio_bio ?: 'Reviewer kode terverifikasi yang aktif memberikan audit kualitas perangkat lunak di platform Revio.' }}</p>

        <h4>Keahlian Teknis</h4>
        <p>{{ implode(' · ', $expert->skills ?? []) }}</p>

        <h4>Ringkasan Kinerja</h4>
        <table>
            <tr><td>Skor reputasi</td><td><b>{{ $expert->reputation_score }}</b></td></tr>
            <tr><td>Review tervalidasi</td><td><b>{{ $reviews->count() }}</b></td></tr>
            <tr><td>Rata-rata kedalaman review</td><td><b>{{ $expert->getAverageDepthScore() }}/100</b></td></tr>
            <tr><td>Total masalah teridentifikasi</td><td><b>{{ $expert->getTotalProblemsIdentified() }}</b></td></tr>
        </table>

        <h4>Riwayat Review Tervalidasi</h4>
        @forelse($reviews as $idx => $rev)
            @php $score = $rev->depthScore(); @endphp
            <div class="pi">
                <b>{{ $idx + 1 }}. {{ $rev->project->title }}</b> — {{ $rev->project->skill_category }}, {{ $rev->validated_date?->format('d M Y') }}<br>
                <i>Kualitas review: {{ $rev->depthLabel() }} ({{ $score }}/100) · {{ $rev->problemCount() }} masalah teridentifikasi</i>
                @if($rev->comment)
                    <p><u>Komentar:</u> {{ $rev->comment }}</p>
                @endif
                @if($rev->improvement_suggestion)
                    <p><u>Saran perbaikan:</u> {{ $rev->improvement_suggestion }}</p>
                @endif
            </div>
        @empty
            <p>Belum ada review tervalidasi.</p>
        @endforelse

        <div class="pf">Dokumen portofolio dihasilkan melalui platform Revio · {{ now()->format('d M Y') }}</div>
    </div>
</div>
@endsection
