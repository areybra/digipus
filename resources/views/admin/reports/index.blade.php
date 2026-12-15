@extends('layouts.app')

@section('title', 'Laporan & Rekap')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Laporan &amp; Rekap</h1>
            <p class="text-sm text-slate-500">
                Ringkasan sirkulasi, keterlambatan, dan denda untuk rentang tanggal yang dipilih.
            </p>
        </div>

        <x-card title="Filter Rentang Tanggal" description="Bawaan: 30 hari terakhir.">
            <form method="GET" action="{{ url('/admin/reports') }}" class="flex flex-wrap items-end gap-3">
                <div class="w-full sm:w-48">
                    <x-input label="Dari Tanggal" name="from" type="date" :value="$from" />
                </div>
                <div class="w-full sm:w-48">
                    <x-input label="Sampai Tanggal" name="to" type="date" :value="$to" />
                </div>
                <div class="flex gap-2">
                    <x-button type="submit" variant="primary">Terapkan</x-button>
                    <a href="{{ url('/admin/reports') }}"
                       class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Atur Ulang
                    </a>
                </div>
            </form>
            <p class="mt-3 text-xs text-slate-500">
                Menampilkan data {{ \Illuminate\Support\Carbon::parse($from)->format('d/m/Y') }}
                sampai {{ \Illuminate\Support\Carbon::parse($to)->format('d/m/Y') }}.
            </p>
        </x-card>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-stat label="Pinjaman dalam Rentang" :value="$totals['loans']" hint="Semua status pinjaman" />
            <x-stat label="Pinjaman Terlambat" :value="$totals['overdue']" hint="Perlu ditindaklanjuti" tone="rose" />
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-card title="Buku Paling Sering Dipinjam" description="Sepuluh judul teratas pada rentang ini.">
                @if ($mostBorrowed->isEmpty())
                    <x-empty
                        title="Belum ada peminjaman"
                        description="Tidak ada transaksi pinjaman pada rentang tanggal ini."
                    />
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                                    <th scope="col" class="px-3 py-2">Judul Buku</th>
                                    <th scope="col" class="px-3 py-2 text-right">Jumlah Pinjaman</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($mostBorrowed as $book)
                                    <tr>
                                        <td class="px-3 py-3 font-medium text-slate-900">{{ $book->title }}</td>
                                        <td class="px-3 py-3 text-right text-slate-700">{{ $book->loans_count }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>

            <x-card title="Rekap Keterlambatan per Kelas" description="Pinjaman yang melewati jatuh tempo.">
                @if ($overdueByClass->isEmpty())
                    <x-empty
                        title="Tidak ada keterlambatan"
                        description="Tidak ada pinjaman terlambat pada rentang tanggal ini."
                    />
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                                    <th scope="col" class="px-3 py-2">Kelas</th>
                                    <th scope="col" class="px-3 py-2 text-right">Terlambat</th>
                                    <th scope="col" class="px-3 py-2 text-right">Siswa</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($overdueByClass as $row)
                                    <tr>
                                        <td class="px-3 py-3 font-medium text-slate-900">{{ $row->class_name }}</td>
                                        <td class="px-3 py-3 text-right text-slate-700">{{ $row->total }}</td>
                                        <td class="px-3 py-3 text-right text-slate-700">{{ $row->students }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

        <x-card title="Ringkasan Denda" description="Perbandingan denda lunas dan belum lunas pada rentang ini.">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3">
                    <p class="text-xs font-medium uppercase tracking-wide text-rose-700">Belum Lunas</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">
                        Rp {{ number_format($finesSummary['unpaid']['total'], 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-slate-600">{{ $finesSummary['unpaid']['count'] }} denda</p>
                </div>
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3">
                    <p class="text-xs font-medium uppercase tracking-wide text-emerald-700">Lunas</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">
                        Rp {{ number_format($finesSummary['paid']['total'], 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-slate-600">{{ $finesSummary['paid']['count'] }} denda</p>
                </div>
            </div>
        </x-card>

        <x-card title="Ekspor CSV" description="Unduh data sesuai jenis dan rentang tanggal di atas.">
            @php
                $exportBase = url('/admin/reports/export');
                $exportQuery = 'from='.urlencode($from).'&to='.urlencode($to);
            @endphp
            <div class="flex flex-wrap gap-2">
                <a href="{{ $exportBase }}?type=loans&{{ $exportQuery }}"
                   class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Pinjaman
                </a>
                <a href="{{ $exportBase }}?type=fines&{{ $exportQuery }}"
                   class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Denda
                </a>
                <a href="{{ $exportBase }}?type=overdue&{{ $exportQuery }}"
                   class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Keterlambatan
                </a>
            </div>
            <p class="mt-3 text-xs text-slate-500">
                File CSV dapat dibuka di aplikasi spreadsheet. Kolom mengikuti data yang tampil di halaman ini.
            </p>
        </x-card>
    </div>
@endsection
