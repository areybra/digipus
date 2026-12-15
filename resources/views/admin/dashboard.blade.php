@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
    <div class="space-y-6">
        <x-page-header
            title="Dashboard Admin"
            description="Ringkasan sirkulasi dan denda perpustakaan saat ini.">
            <x-slot:actions>
                <a href="{{ url('/admin/reports') }}"
                   class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm shadow-slate-900/[0.03] transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
                    Lihat Laporan
                </a>
                <a href="{{ url('/librarian/fines') }}"
                   class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm shadow-slate-900/[0.03] transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
                    Kelola Denda
                </a>
            </x-slot:actions>
        </x-page-header>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat label="Total Pinjaman" :value="$stats['total_loans']" hint="Seluruh transaksi tercatat" icon="swap" />
            <x-stat label="Pinjaman Aktif" :value="$stats['active_loans']" hint="Menunggu, dipinjam, dan terlambat" tone="blue" icon="book" />
            <x-stat label="Terlambat" :value="$stats['overdue_loans']" hint="Melewati tanggal jatuh tempo" tone="rose" icon="alert" />
            <x-stat
                label="Denda Belum Lunas"
                :value="'Rp '.number_format($stats['unpaid_fines_total'], 0, ',', '.')"
                :hint="$stats['unpaid_fines_count'].' denda belum lunas'"
                tone="amber"
                icon="cash"
            />
        </div>

        <x-card title="Pinjaman Terbaru" description="Delapan transaksi terakhir yang masuk.">
            @if ($recentLoans->isEmpty())
                <x-empty
                    title="Belum ada pinjaman"
                    description="Transaksi baru akan tampil di sini setelah siswa mengajukan pinjaman atau pustakawan memprosesnya."
                />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                                <th scope="col" class="px-3 py-2">Anggota</th>
                                <th scope="col" class="px-3 py-2">Buku</th>
                                <th scope="col" class="px-3 py-2">Status</th>
                                <th scope="col" class="px-3 py-2">Jatuh Tempo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($recentLoans as $loan)
                                @php
                                    $tone = match ($loan->status) {
                                        \App\Enums\LoanStatus::Pending => 'amber',
                                        \App\Enums\LoanStatus::Active => 'blue',
                                        \App\Enums\LoanStatus::Overdue => 'rose',
                                        \App\Enums\LoanStatus::Returned => 'emerald',
                                        \App\Enums\LoanStatus::Rejected => 'slate',
                                    };
                                @endphp
                                <tr>
                                    <td class="px-3 py-3">
                                        <div class="font-medium text-slate-900">{{ $loan->user?->name ?? '-' }}</div>
                                        <div class="text-xs text-slate-500">{{ $loan->user?->member_code ?? '-' }}</div>
                                    </td>
                                    <td class="px-3 py-3 text-slate-700">{{ $loan->bookCopy?->book?->title ?? '-' }}</td>
                                    <td class="px-3 py-3">
                                        <x-badge :color="$tone">{{ $loan->status->label() }}</x-badge>
                                    </td>
                                    <td class="px-3 py-3 text-slate-600">
                                        {{ $loan->due_date?->format('d/m/Y') ?? '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
@endsection
