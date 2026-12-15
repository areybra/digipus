@extends('layouts.app')

@section('title', 'Manajemen Denda')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Manajemen Denda</h1>
            <p class="text-sm text-slate-500">
                Denda tercatat otomatis saat buku dikembalikan melewati jatuh tempo. Tandai lunas setelah pembayaran diterima.
            </p>
        </div>

        <x-card title="Daftar Denda" description="Gunakan pencarian atau filter status untuk mempersempit daftar.">
            <form method="GET" action="{{ url('/librarian/fines') }}" class="mb-4 flex flex-wrap items-end gap-3">
                <div class="w-full sm:w-64">
                    <x-input label="Cari Anggota" name="q" :value="$search" placeholder="NISN atau nama" />
                </div>
                <label class="block">
                    <span class="mb-1 block text-sm font-medium text-slate-700">Status</span>
                    <select name="status"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                        <option value="">Semua</option>
                        <option value="unpaid" @selected($status === 'unpaid')>Belum Lunas</option>
                        <option value="paid" @selected($status === 'paid')>Lunas</option>
                    </select>
                </label>
                <div class="flex gap-2">
                    <x-button type="submit" variant="secondary">Terapkan</x-button>
                    <a href="{{ url('/librarian/fines') }}"
                       class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Atur Ulang
                    </a>
                </div>
            </form>

            @if ($fines->isEmpty())
                <x-empty
                    title="Belum ada denda"
                    description="Denda muncul di sini setelah pengembalian buku melewati tanggal jatuh tempo, atau filter Anda tidak cocok dengan data."
                />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                                <th scope="col" class="px-3 py-2">Anggota</th>
                                <th scope="col" class="px-3 py-2">Buku</th>
                                <th scope="col" class="px-3 py-2 text-right">Hari Terlambat</th>
                                <th scope="col" class="px-3 py-2 text-right">Denda</th>
                                <th scope="col" class="px-3 py-2">Status</th>
                                <th scope="col" class="px-3 py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($fines as $fine)
                                <tr>
                                    <td class="px-3 py-3">
                                        <div class="font-medium text-slate-900">{{ $fine->user?->name ?? '-' }}</div>
                                        <div class="text-xs text-slate-500">
                                            {{ $fine->user?->member_code ?? '-' }}
                                            @if ($fine->user?->class_or_department)
                                                &middot; {{ $fine->user->class_or_department }}
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 text-slate-700">
                                        {{ $fine->loan?->bookCopy?->book?->title ?? '-' }}
                                        <div class="text-xs text-slate-500">
                                            {{ $fine->loan?->bookCopy?->copy_code ?? '-' }}
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 text-right text-slate-700">{{ $fine->overdue_days }} hari</td>
                                    <td class="px-3 py-3 text-right font-medium text-slate-900">
                                        Rp {{ number_format((float) $fine->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-3 py-3">
                                        @if ($fine->is_paid)
                                            <x-badge color="emerald">Lunas</x-badge>
                                            <div class="mt-1 text-xs text-slate-500">
                                                {{ $fine->paid_at?->format('d/m/Y H:i') ?? '-' }}
                                            </div>
                                        @else
                                            <x-badge color="rose">Belum Lunas</x-badge>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-right">
                                        @unless ($fine->is_paid)
                                            <form method="POST" action="{{ route('librarian.fines.pay', $fine) }}">
                                                @csrf
                                                <x-button type="submit" variant="primary">Tandai Lunas</x-button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-400">Selesai</span>
                                        @endunless
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $fines->links() }}
                </div>
            @endif
        </x-card>
    </div>
@endsection
