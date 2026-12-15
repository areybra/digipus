@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
    @php
        $selectClasses = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200';
    @endphp

    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Manajemen pengguna</h1>
                <p class="mt-1 text-sm text-slate-500">Kelola akun staf dan siswa, ubah role, atau nonaktifkan akses masuk.</p>
            </div>
            <a href="{{ route('admin.users.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-emerald-700 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800">
                Tambah pengguna
            </a>
        </div>

        <x-card>
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-end gap-3">
                <label class="block min-w-56 flex-1">
                    <span class="mb-1 block text-sm font-medium text-slate-700">Cari pengguna</span>
                    <input type="search" name="q" value="{{ $q }}" placeholder="Nama, NISN/NIP, atau email"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                </label>

                <label class="block">
                    <span class="mb-1 block text-sm font-medium text-slate-700">Role</span>
                    <select name="role" class="{{ $selectClasses }}">
                        <option value="">Semua role</option>
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption->value }}" @selected($role === $roleOption->value)>{{ $roleOption->label() }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="block">
                    <span class="mb-1 block text-sm font-medium text-slate-700">Status</span>
                    <select name="status" class="{{ $selectClasses }}">
                        <option value="">Semua status</option>
                        <option value="active" @selected($status === 'active')>Aktif</option>
                        <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                    </select>
                </label>

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary">Terapkan</x-button>
                    <a href="{{ route('admin.users.index') }}"
                       class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">Reset</a>
                </div>
            </form>
        </x-card>

        <x-card>
            @if ($users->isEmpty())
                <x-empty title="Tidak ada pengguna yang cocok"
                    description="Ubah kata kunci atau filter, atau tambahkan akun baru lewat tombol Tambah pengguna." />
            @else
                <div class="-mx-5 -my-5 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3">Pengguna</th>
                                <th scope="col" class="px-5 py-3">Role</th>
                                <th scope="col" class="px-5 py-3">Kelas / unit</th>
                                <th scope="col" class="px-5 py-3">Status</th>
                                <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($users as $user)
                                <tr class="align-top">
                                    <td class="px-5 py-3">
                                        <p class="font-medium text-slate-900">{{ $user->name }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $user->member_code }} &middot; {{ $user->email }}</p>
                                    </td>
                                    <td class="px-5 py-3">
                                        <x-badge :color="$user->isAdmin() ? 'emerald' : ($user->isLibrarian() ? 'blue' : 'slate')">
                                            {{ $user->role->label() }}
                                        </x-badge>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">{{ $user->class_or_department ?: 'Belum diisi' }}</td>
                                    <td class="px-5 py-3">
                                        @if ($user->is_active)
                                            <x-badge color="emerald">Aktif</x-badge>
                                        @else
                                            <x-badge color="rose">Nonaktif</x-badge>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            <a href="{{ route('admin.users.edit', $user) }}"
                                               class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                                Ubah
                                            </a>

                                            @if ($user->is(auth()->user()))
                                                <span class="text-xs font-medium text-slate-500">Akun Anda</span>
                                            @elseif ($user->is_active)
                                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                                      onsubmit="return confirm('Nonaktifkan akses masuk akun ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100">
                                                        Nonaktifkan
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('admin.users.activate', $user) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                        class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100">
                                                        Aktifkan
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        @if ($users->hasPages())
            <div>{{ $users->links() }}</div>
        @endif
    </div>
@endsection
