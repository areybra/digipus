@props(['title' => 'Belum ada data', 'description' => null, 'icon' => 'inbox'])

<div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-6 py-10 text-center">
    @if ($icon)
        <span class="mx-auto mb-3 grid h-11 w-11 place-items-center rounded-full bg-white text-slate-400 ring-1 ring-inset ring-slate-200">
            <x-icon :name="$icon" class="h-5 w-5" />
        </span>
    @endif
    <p class="text-sm font-semibold text-slate-800">{{ $title }}</p>
    @if ($description)
        <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">{{ $description }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
