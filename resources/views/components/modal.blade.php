@props(['id', 'title', 'description' => null, 'size' => 'lg', 'autoOpen' => false])

@php
    $sizes = [
        'md' => 'sm:max-w-lg',
        'lg' => 'sm:max-w-2xl',
        'xl' => 'sm:max-w-4xl',
    ];
@endphp

<dialog id="{{ $id }}" data-modal @if ($autoOpen) data-modal-auto-open @endif
        aria-labelledby="{{ $id }}-title"
        class="w-[calc(100vw-1.5rem)] {{ $sizes[$size] ?? $sizes['lg'] }} max-h-[calc(100dvh-2rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl shadow-slate-900/20 backdrop:bg-slate-950/50 backdrop:backdrop-blur-sm">
    <div class="flex max-h-[calc(100dvh-2rem)] flex-col">
        <div class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
            <div class="min-w-0">
                <h2 id="{{ $id }}-title" class="text-base font-semibold tracking-tight text-slate-900">{{ $title }}</h2>
                @if ($description)
                    <p class="mt-0.5 text-sm text-slate-500">{{ $description }}</p>
                @endif
            </div>

            <button type="button" data-modal-close
                    class="-mr-1 grid h-11 w-11 shrink-0 place-items-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2"
                    aria-label="Tutup dialog">
                <x-icon name="close" class="h-5 w-5" />
            </button>
        </div>

        <div class="th-scroll flex-1 overflow-y-auto px-5 py-5 sm:px-6">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="flex shrink-0 flex-wrap items-center justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-3 sm:px-6">
                {{ $footer }}
            </div>
        @endisset
    </div>
</dialog>
