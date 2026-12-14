@props(['project'])

@php
    $monogram = match ($project->skill_category) {
        'HTML/CSS' => 'UI',
        'JavaScript' => 'JS',
        'Python' => 'PY',
        'Algoritma' => 'AL',
        default => 'RV',
    };
@endphp

@if(!empty($project->preview_images))
    <div class="aspect-[16/9] w-full overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
        <img
            src="{{ asset('storage/'.$project->preview_images[0]) }}"
            alt="{{ $project->title }}"
            width="640"
            height="360"
            loading="lazy"
            class="w-full h-full object-cover"
        >
    </div>
@else
    <div class="aspect-[16/9] w-full rounded-lg border border-slate-200 bg-slate-50 p-4 flex flex-col justify-between">
        <div class="flex items-center justify-between gap-2">
            <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-[#0F172A] text-white font-heading font-bold text-xs tracking-wider">
                {{ $monogram }}
            </span>
            <span class="text-xs font-medium text-slate-500 font-mono">{{ $project->skill_category }}</span>
        </div>
        <div class="space-y-1.5" aria-hidden="true">
            <div class="h-1.5 w-3/4 rounded bg-slate-200"></div>
            <div class="h-1.5 w-1/2 rounded bg-slate-200"></div>
            <div class="h-1.5 w-2/3 rounded bg-slate-200/70"></div>
        </div>
    </div>
@endif
