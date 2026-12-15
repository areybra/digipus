@props(['label', 'value', 'hint' => null, 'tone' => 'slate', 'icon' => null])

@php
    $tones = [
        'emerald' => 'bg-emerald-50 text-emerald-700',
        'amber' => 'bg-amber-50 text-amber-700',
        'rose' => 'bg-rose-50 text-rose-700',
        'blue' => 'bg-sky-50 text-sky-700',
        'slate' => 'bg-slate-100 text-slate-600',
    ];
@endphp

<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.03]">
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-slate-600">{{ $label }}</p>
        @if ($icon)
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $tones[$tone] ?? $tones['slate'] }}">
                <x-icon :name="$icon" class="h-5 w-5" />
            </span>
        @endif
    </div>

    <p class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">{{ $value }}</p>

    @if ($hint)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>
