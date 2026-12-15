@props(['label' => null, 'name', 'type' => 'text', 'value' => null])

<label class="block">
    @if ($label)
        <span class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}</span>
    @endif
    <input type="{{ $type }}" name="{{ $name }}" value="{{ $value ?? old($name) }}"
        {{ $attributes->merge(['class' => 'block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-500 hover:border-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500']) }} />
    @error($name)
        <span class="mt-1.5 block text-xs font-medium text-rose-600">{{ $message }}</span>
    @enderror
</label>
