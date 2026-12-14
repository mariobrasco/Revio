@props([
    'variant' => 'dark', // 'dark' (#0F172A) or 'light' (#FFFFFF)
    'layout' => 'horizontal', // 'horizontal' or 'stacked'
    'size' => 'md', // 'sm', 'md', 'lg'
])

@php
    $colorClass = $variant === 'light' ? 'text-white' : 'text-[#0F172A]';
    $iconSizes = match ($size) {
        'sm' => 'w-6 h-6',
        'lg' => 'w-11 h-11',
        default => 'w-8 h-8',
    };
    $textSizes = match ($size) {
        'sm' => 'text-lg',
        'lg' => 'text-3xl',
        default => 'text-2xl',
    };
    $layoutClass = $layout === 'stacked'
        ? 'flex-col items-center gap-1.5'
        : 'flex-row items-center gap-2.5';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex {$layoutClass} {$colorClass} select-none"]) }}>
    <svg class="{{ $iconSizes }} shrink-0" viewBox="0 0 36 36" fill="none" aria-hidden="true">
        <circle cx="18" cy="8.5" r="4.2" fill="currentColor" />
        <path d="M9.5 18.2c0-3.2 3.8-5 8.5-5s8.5 1.8 8.5 5" fill="currentColor" />
        <path d="M6.2 19.6a1.2 1.2 0 0 1 1.2-1.2h21.2a1.2 1.2 0 0 1 1.2 1.2l-1.9 9a1 1 0 0 1-1 .8H9.1a1 1 0 0 1-1-.8l-1.9-9Z" fill="currentColor" />
        <rect x="4" y="30.8" width="28" height="2.6" rx="1.3" fill="currentColor" />
    </svg>
    <span class="font-heading font-extrabold tracking-tight leading-none lowercase {{ $textSizes }}">revio</span>
</span>
