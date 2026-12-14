@props(['project'])

@php
    $step = $project->pipelineStep();
    $stages = [
        ['key' => 'I', 'label' => 'Input'],
        ['key' => 'R', 'label' => 'Review'],
        ['key' => 'O', 'label' => 'Output'],
    ];
@endphp

<div class="space-y-1.5">
    <div class="flex items-center gap-1.5" aria-label="Status pipeline: {{ $project->pipelineLabel() }}">
        @foreach($stages as $idx => $stage)
            @php
                $isDone = $step > $idx || ($step === 2 && $idx === 2);
                $isCurrent = $step === $idx && $step < 2;
            @endphp
            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-[11px] font-bold shrink-0 {{ $isDone ? 'bg-[#0F172A] text-white' : ($isCurrent ? 'bg-[#2563EB] text-white' : 'bg-slate-200 text-slate-500') }}">
                {{ $stage['key'] }}
            </span>
            @if($idx < 2)
                <span class="h-0.5 flex-1 rounded-full {{ $step > $idx ? 'bg-[#0F172A]' : ($isCurrent ? 'bg-[#2563EB]/40' : 'bg-slate-200') }}"></span>
            @endif
        @endforeach
    </div>
    <p class="text-xs text-slate-600">{{ $project->pipelineLabel() }}</p>
</div>
