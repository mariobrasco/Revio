@props(['status', 'tone' => null])

@php
    $toneMap = [
        'Completed' => 'emerald',
        'Released' => 'emerald',
        'Success' => 'emerald',
        'Approved' => 'emerald',
        'Validated' => 'emerald',
        'Active' => 'emerald',
        'Open' => 'emerald',
        'Escrow Secured' => 'emerald',
        'Dana Locked' => 'emerald',
        'Dana Released' => 'emerald',
        'Verified Expert' => 'emerald',
        'Audit Passed' => 'emerald',

        'Pending' => 'amber',
        'Pending Validation' => 'amber',
        'In Review' => 'amber',
        'Klaim Pending' => 'amber',
        'Premium' => 'amber',
        'Premium Expert' => 'amber',
        'Premium Aktif' => 'amber',

        'Disputed' => 'rose',
        'Dana Disputed' => 'rose',
        'Failed' => 'rose',
        'Rejected' => 'rose',
        'Klaim Rejected' => 'rose',
        'Inactive' => 'rose',
        'Deleted' => 'rose',
        'Refunded' => 'rose',
        'Dana Refunded' => 'rose',
    ];

    $resolved = $tone ?? ($toneMap[$status] ?? 'slate');

    $classes = match ($resolved) {
        'ok', 'emerald' => 'bg-[#ECFDF5] text-[#047857] border-emerald-200',
        'pr', 'amber', 'warn' => 'bg-[#FFFBEB] text-[#B45309] border-amber-200',
        'er', 'rose', 'danger' => 'bg-rose-50 text-rose-700 border-rose-200',
        'inn', 'info', 'blue' => 'bg-blue-50 text-[#2563EB] border-blue-200',
        default => 'bg-slate-100 text-slate-700 border-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border whitespace-nowrap {$classes}"]) }}>
    {{ $status }}
</span>
