@php
    $selectedRole = old('role', $user->role?->value);
    $isActiveValue = old('is_active', $user->is_active ?? true);
    $selectClasses = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200';
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <x-input label="Nama lengkap" name="name" :value="$user->name" required />
    <x-input label="NISN / NIP" name="member_code" :value="$user->member_code" required />
    <x-input label="Email" name="email" type="email" :value="$user->email" required />

    <label class="block">
        <span class="mb-1 block text-sm font-medium text-slate-700">Role</span>
        <select name="role" class="{{ $selectClasses }}">
            @foreach ($roles as $role)
                <option value="{{ $role->value }}" @selected($selectedRole === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </select>
        @error('role')
            <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>
        @enderror
    </label>

    <x-input label="Kelas / unit kerja" name="class_or_department" :value="$user->class_or_department" />
</div>

<div>
    <x-input label="{{ $user->exists ? 'Kata sandi baru' : 'Kata sandi' }}" name="password" type="password"
        autocomplete="new-password" :required="! $user->exists" />
    <p class="mt-1 text-xs text-slate-500">
        @if ($user->exists)
            Biarkan kosong bila kata sandi tidak diubah. Minimal 8 karakter bila diisi.
        @else
            Minimal 8 karakter. Sampaikan kata sandi ini kepada pemilik akun.
        @endif
    </p>
</div>

<div>
    <label class="flex items-center gap-2 text-sm text-slate-600">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked((bool) $isActiveValue)
            class="h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-500">
        Akun aktif dan boleh masuk
    </label>
    <p class="mt-1 text-xs text-slate-500">Akun nonaktif tetap tersimpan beserta riwayat pinjamannya.</p>
</div>
