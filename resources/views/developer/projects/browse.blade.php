@extends('layouts.app')

@section('title', 'Jelajahi Proyek · Revio')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-[#0F172A]">Jelajahi Proyek</h1>
        <p class="mt-1 text-sm text-slate-600">Lihat seluruh proyek yang dipublikasikan di platform Revio, termasuk proyek dengan Visibilitas Premium.</p>
    </div>

    <form method="GET" action="{{ route('developer.projects.browse') }}" class="flex flex-col sm:flex-row gap-3">
        <input
            name="q"
            value="{{ $search }}"
            placeholder="Cari judul, kategori, atau nama Developer…"
            class="flex-1 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
        >
        <input type="hidden" name="cat" value="{{ $category }}">
        <select name="sort" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#2563EB] focus:outline-none">
            <option value="new" {{ $sort === 'new' ? 'selected' : '' }}>Terbaru</option>
            <option value="bounty" {{ $sort === 'bounty' ? 'selected' : '' }}>Bounty Tertinggi</option>
            <option value="old" {{ $sort === 'old' ? 'selected' : '' }}>Terlama</option>
        </select>
        <button type="submit" class="px-5 py-2 rounded-lg bg-[#0F172A] text-white text-sm font-semibold hover:bg-slate-800">Cari</button>
    </form>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('developer.projects.browse', ['cat' => 'all', 'q' => $search, 'sort' => $sort]) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold border {{ $category === 'all' ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-400' }}">Semua</a>
        @foreach($categories as $cat)
            <a href="{{ route('developer.projects.browse', ['cat' => $cat, 'q' => $search, 'sort' => $sort]) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold border {{ $category === $cat ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-400' }}">{{ $cat }}</a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @forelse($projects as $project)
            <article class="bg-white border {{ $project->isPremiumActive() ? 'border-amber-400' : 'border-slate-200' }} rounded-xl p-4 flex flex-col justify-between transition-colors hover:border-slate-400">
                <div class="space-y-3">
                    <x-project-thumbnail :project="$project" />
                    <div class="flex flex-wrap items-center gap-1.5">
                        <x-status-chip :status="$project->skill_category" tone="info" />
                        <x-status-chip :status="$project->project_status" />
                        @if($project->isPremiumActive())
                            <x-status-chip status="Premium" tone="amber" />
                        @endif
                    </div>
                    <h2 class="font-heading font-bold text-base text-[#0F172A] line-clamp-2">{{ $project->title }}</h2>
                    <p class="text-xs text-slate-500">oleh {{ $project->developer->name }} &middot; {{ $project->created_at->format('d M Y') }}</p>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                    <span class="font-heading font-bold text-base text-[#B45309] tabular-nums">
                        Rp {{ number_format($project->bounty_amount, 0, ',', '.') }}
                    </span>
                    <x-status-chip :status="'Dana '.$project->bounty_status" />
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                Tidak ada proyek ditemukan.
            </div>
        @endforelse
    </div>

    <div>{{ $projects->links() }}</div>
</div>
@endsection
