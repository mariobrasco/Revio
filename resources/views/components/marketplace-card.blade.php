@props([
    'type' => 'bounty', // 'bounty' | 'expert'
    'item',
    'actionUrl' => null,
    'actionLabel' => null,
])

@if($type === 'expert')
    @php
        $validatedCount = $item->validated_reviews_count ?? $item->getValidatedReviews(false)->count();
        $isFeatured = $item->checkSubscription();
        $initials = collect(explode(' ', trim($item->name)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
        $skills = is_array($item->skills) ? $item->skills : [];
        $href = $actionUrl ?? route('marketplace.expert.show', $item);
        $cta = $actionLabel ?? 'Lihat Portofolio';
    @endphp
    <article class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col justify-between transition-colors hover:border-slate-400">
        <div>
            <div class="flex items-start justify-between gap-3 mb-3">
                <div class="w-11 h-11 rounded-full bg-[#0F172A] text-white font-heading font-bold text-sm flex items-center justify-center shrink-0">
                    {{ $initials ?: 'EX' }}
                </div>
                @if($isFeatured)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#FFFBEB] text-[#B45309] border border-amber-200">
                        Premium Expert
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#047857] border border-emerald-200">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.25 6.25 8.5 14l-4.75-4.75" />
                        </svg>
                        Verified Expert
                    </span>
                @endif
            </div>

            <h3 class="font-heading font-semibold text-base text-[#0F172A] line-clamp-2 leading-snug">
                {{ $item->name }}
            </h3>
            <p class="mt-1 text-xs text-slate-600 line-clamp-2 min-h-[2rem]">
                {{ $item->portfolio_headline ?: 'Code Reviewer Terverifikasi di Revio' }}
            </p>

            @if(!empty($skills))
                <div class="mt-3 flex flex-wrap gap-1.5">
                    @foreach(array_slice($skills, 0, 3) as $skill)
                        <span class="text-xs text-slate-600 bg-slate-100 px-2 py-0.5 rounded">{{ $skill }}</span>
                    @endforeach
                </div>
            @endif

            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                <span class="inline-flex items-center gap-1 font-medium text-[#0F172A]">
                    <svg class="w-3.5 h-3.5 text-[#F59E0B]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                    </svg>
                    Reputasi {{ $item->reputation_score }}
                </span>
                <span class="tabular-nums">{{ $validatedCount }} review valid</span>
            </div>
        </div>

        <div class="mt-4">
            <div class="flex items-baseline justify-between mb-3">
                <span class="text-xs text-slate-500">Status</span>
                <span class="font-heading font-bold text-base text-[#0F172A]">Siap Audit</span>
            </div>
            <a href="{{ $href }}" class="block w-full border border-[#0F172A] text-[#0F172A] hover:bg-[#0F172A] hover:text-white rounded-lg py-2 px-3 text-sm font-semibold transition-colors text-center">
                {{ $cta }}
            </a>
        </div>
    </article>
@else
    @php
        $monogram = match ($item->skill_category) {
            'HTML/CSS' => 'UI',
            'JavaScript' => 'JS',
            'Python' => 'PY',
            'Algoritma' => 'AL',
            default => 'RV',
        };
        $claimsCount = $item->pending_claims_count ?? $item->pendingClaims()->count();
        $href = $actionUrl ?? route('marketplace.bounty.show', $item);
        $cta = $actionLabel ?? 'Lihat Detail Bounty';
    @endphp
    <article class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col justify-between transition-colors hover:border-slate-400">
        <div>
            <div class="flex items-start justify-between gap-3 mb-3">
                <div class="w-10 h-10 rounded-lg bg-slate-100 border border-slate-200 text-[#0F172A] font-heading font-bold text-xs flex items-center justify-center shrink-0">
                    {{ $monogram }}
                </div>
                <div class="flex flex-wrap justify-end gap-1">
                    @if($item->isPremiumActive())
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#FFFBEB] text-[#B45309] border border-amber-200">
                            Premium
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#047857] border border-emerald-200">
                            Escrow Secured
                        </span>
                    @endif
                </div>
            </div>

            <h3 class="font-heading font-semibold text-base text-[#0F172A] line-clamp-2 leading-snug">
                {{ $item->title }}
            </h3>

            <div class="mt-2.5 flex flex-wrap gap-1.5">
                <span class="text-xs text-slate-600 bg-slate-100 px-2 py-0.5 rounded">{{ $item->skill_category }}</span>
                <span class="text-xs text-slate-600 bg-slate-100 px-2 py-0.5 rounded">{{ $item->project_status }}</span>
            </div>

            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                <span class="truncate max-w-[60%]">Oleh {{ $item->developer?->name ?? 'Developer' }}</span>
                <span class="tabular-nums">{{ $claimsCount }} klaim masuk</span>
            </div>
        </div>

        <div class="mt-4">
            <div class="flex items-baseline justify-between mb-3">
                <span class="text-xs text-slate-500">Bounty Escrow</span>
                <span class="font-heading font-bold text-lg text-[#B45309] tabular-nums">
                    Rp {{ number_format($item->bounty_amount, 0, ',', '.') }}
                </span>
            </div>
            <a href="{{ $href }}" class="block w-full border border-[#0F172A] text-[#0F172A] hover:bg-[#0F172A] hover:text-white rounded-lg py-2 px-3 text-sm font-semibold transition-colors text-center">
                {{ $cta }}
            </a>
        </div>
    </article>
@endif
