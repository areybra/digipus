@extends('layouts.app')

@section('title', 'Data Anggota')

@section('content')
    <div class="space-y-5">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Data anggota</h1>
            <p class="mt-1 text-sm text-slate-500">Daftar siswa dengan pinjaman aktif, keterlambatan, dan denda yang belum lunas.</p>
        </div>

        <x-card>
            <form method="GET" action="{{ route('librarian.members.index') }}" class="flex flex-wrap items-end gap-3">
                <label class="block min-w-64 flex-1">
                    <span class="mb-1 block text-sm font-medium text-slate-700">Cari anggota</span>
                    <input type="search" name="q" value="{{ $q }}" placeholder="Nama, NISN, email, atau kelas"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                </label>

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary">Cari</x-button>
                    <a href="{{ route('librarian.members.index') }}"
                       class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">Reset</a>
                </div>
            </form>
        </x-card>

        <x-card>
            @if ($members->isEmpty())
                <x-empty title="Belum ada anggota"
                    description="Akun siswa yang dibuat administrator akan muncul di daftar ini." />
            @else
                <div class="-mx-5 -my-5 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3">Anggota</th>
                                <th scope="col" class="px-5 py-3">Kelas</th>
                                <th scope="col" class="px-5 py-3">Pinjaman aktif</th>
                                <th scope="col" class="px-5 py-3">Terlambat</th>
                                <th scope="col" class="px-5 py-3">Denda belum lunas</th>
                                <th scope="col" class="px-5 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($members as $member)
                                <tr>
                                    <td class="px-5 py-3">
                                        <p class="font-medium text-slate-900">{{ $member->name }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $member->member_code }} &middot; {{ $member->email }}</p>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">{{ $member->class_or_department ?: 'Belum diisi' }}</td>
                                    <td class="px-5 py-3">
                                        @if ($member->active_loans_count > 0)
                                            <x-badge color="blue">{{ $member->active_loans_count }} buku</x-badge>
                                        @else
                                            <span class="text-slate-500">Tidak ada</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3">
                                        @if ($member->overdue_loans_count > 0)
                                            <x-badge color="rose">{{ $member->overdue_loans_count }} buku</x-badge>
                                        @else
                                            <span class="text-slate-500">Tidak ada</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 {{ (float) $member->unpaid_fines_total > 0 ? 'font-medium text-rose-700' : 'text-slate-600' }}">
                                        Rp {{ number_format((float) $member->unpaid_fines_total, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-3">
                                        @if ($member->is_active)
                                            <x-badge color="emerald">Aktif</x-badge>
                                        @else
                                            <x-badge color="rose">Nonaktif</x-badge>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        @if ($members->hasPages())
            <div>{{ $members->links() }}</div>
        @endif
    </div>
@endsection
