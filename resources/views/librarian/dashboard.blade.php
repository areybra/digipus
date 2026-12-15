@extends('layouts.app')

@section('title', 'Dashboard Pustakawan')

@section('content')
    <div class="space-y-6">
        <x-page-header
            title="Dashboard Pustakawan"
            description="Pantau antrean persetujuan dan pinjaman yang perlu ditindaklanjuti.">
            <x-slot:actions>
                <a href="{{ url('/librarian/circulation') }}"
                   class="inline-flex min-h-11 items-center justify-center rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white shadow-sm shadow-emerald-900/10 transition hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
                    Buka Sirkulasi Cepat
                </a>
            </x-slot:actions>
        </x-page-header>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat label="Menunggu Verifikasi" :value="$pendingCount" hint="Pengajuan pinjam baru" tone="amber" icon="clock" />
            <x-stat label="Jatuh Tempo Hari Ini" :value="$dueTodayCount" hint="Harus dikembalikan hari ini" tone="blue" icon="calendar" />
            <x-stat label="Terlambat" :value="$overdueCount" hint="Belum dikembalikan" tone="rose" icon="alert" />
            <x-stat label="Eksemplar Tersedia" :value="$availableCopiesCount" hint="Siap dipinjam" tone="emerald" icon="book" />
        </div>

        <x-card title="Pengajuan Menunggu Persetujuan" description="Setujui untuk mengaktifkan pinjaman, atau tolak dengan alasan.">
            @if ($pendingLoans->isEmpty())
                <x-empty title="Tidak ada pengajuan baru" description="Pengajuan siswa akan muncul di sini." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="text-left text-xs font-semibold uppercase tracking-wide text-slate-600">
                            <tr>
                                <th scope="col" class="py-2 pr-4">Anggota</th>
                                <th scope="col" class="py-2 pr-4">Buku</th>
                                <th scope="col" class="py-2 pr-4">Diajukan</th>
                                <th scope="col" class="py-2">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($pendingLoans as $loan)
                                <tr>
                                    <td class="py-3 pr-4">
                                        <p class="font-medium text-slate-900">{{ $loan->user?->name }}</p>
                                        <p class="text-xs text-slate-500">
                                            {{ $loan->user?->member_code }} &middot; {{ $loan->user?->class_or_department ?? '-' }}
                                        </p>
                                    </td>
                                    <td class="py-3 pr-4">
                                        <p class="text-slate-900">{{ $loan->bookCopy?->book?->title ?? '-' }}</p>
                                        <p class="text-xs text-slate-500">Kode {{ $loan->bookCopy?->copy_code ?? '-' }}</p>
                                    </td>
                                    <td class="py-3 pr-4 text-slate-700">{{ $loan->requested_at?->format('d/m/Y H:i') }}</td>
                                    <td class="py-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <form method="POST" action="{{ url('/librarian/loans/'.$loan->id.'/approve') }}">
                                                @csrf
                                                <x-button variant="primary" type="submit">Setujui</x-button>
                                            </form>
                                            <form method="POST" action="{{ url('/librarian/loans/'.$loan->id.'/reject') }}" class="flex items-center gap-2">
                                                @csrf
                                                <label for="reason-{{ $loan->id }}" class="sr-only">Alasan penolakan untuk {{ $loan->user?->name }}</label>
                                                <input id="reason-{{ $loan->id }}" name="reason" type="text" maxlength="500"
                                                       placeholder="Alasan (opsional)"
                                                       class="w-40 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                                                <x-button variant="secondary" type="submit">Tolak</x-button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        <x-card title="Pinjaman Terlambat" description="Diurutkan dari jatuh tempo paling lama.">
            @if ($overdueLoans->isEmpty())
                <x-empty title="Tidak ada keterlambatan" description="Semua pinjaman aktif masih dalam tenggat." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="text-left text-xs font-semibold uppercase tracking-wide text-slate-600">
                            <tr>
                                <th scope="col" class="py-2 pr-4">Anggota</th>
                                <th scope="col" class="py-2 pr-4">Buku</th>
                                <th scope="col" class="py-2 pr-4">Jatuh Tempo</th>
                                <th scope="col" class="py-2">Terlambat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($overdueLoans as $loan)
                                <tr>
                                    <td class="py-3 pr-4">
                                        <p class="font-medium text-slate-900">{{ $loan->user?->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $loan->user?->class_or_department ?? '-' }}</p>
                                    </td>
                                    <td class="py-3 pr-4">
                                        <p class="text-slate-900">{{ $loan->bookCopy?->book?->title ?? '-' }}</p>
                                        <p class="text-xs text-slate-500">Kode {{ $loan->bookCopy?->copy_code ?? '-' }}</p>
                                    </td>
                                    <td class="py-3 pr-4 text-slate-700">{{ $loan->due_date?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="py-3">
                                        <x-badge color="rose">{{ $loan->daysOverdue() }} hari</x-badge>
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
