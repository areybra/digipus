@extends('layouts.app')

@section('title', 'Riwayat Pinjaman')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Riwayat Pinjaman</h1>
                <p class="text-sm text-slate-600">Buku yang sudah dikembalikan atau pengajuan yang ditolak.</p>
            </div>
            @if ($unpaidFineTotal > 0)
                <div class="flex items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-4 py-2">
                    <x-badge color="rose">Belum lunas</x-badge>
                    <span class="text-sm font-semibold text-rose-900">
                        Total denda Rp {{ number_format($unpaidFineTotal, 0, ',', '.') }}
                    </span>
                </div>
            @endif
        </div>

        @if ($loans->isEmpty())
            <x-empty title="Belum ada riwayat" description="Pinjaman yang sudah dikembalikan akan tercatat di sini.">
                <a href="{{ url('/student/catalog') }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                    Buka katalog
                </a>
            </x-empty>
        @else
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3">Buku</th>
                            <th scope="col" class="px-4 py-3">Dipinjam</th>
                            <th scope="col" class="px-4 py-3">Jatuh Tempo</th>
                            <th scope="col" class="px-4 py-3">Dikembalikan</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Denda</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($loans as $loan)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-900">{{ $loan->bookCopy?->book?->title ?? 'Eksemplar dihapus' }}</p>
                                    <p class="text-xs text-slate-500">Kode {{ $loan->bookCopy?->copy_code ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $loan->borrowed_at?->format('d/m/Y') ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $loan->due_date?->format('d/m/Y') ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $loan->returned_at?->format('d/m/Y') ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    <x-badge :color="$loan->status->value === 'returned' ? 'emerald' : 'slate'">
                                        {{ $loan->status->label() }}
                                    </x-badge>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($loan->fine)
                                        <p class="font-medium text-slate-900">
                                            Rp {{ number_format((float) $loan->fine->amount, 0, ',', '.') }}
                                        </p>
                                        <x-badge :color="$loan->fine->is_paid ? 'emerald' : 'rose'">
                                            {{ $loan->fine->is_paid ? 'Lunas' : 'Belum Lunas' }}
                                        </x-badge>
                                    @else
                                        <span class="text-slate-500">Tidak ada denda</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($loans->hasPages())
                <div class="mt-4">{{ $loans->links() }}</div>
            @endif
        @endif
    </div>
@endsection
