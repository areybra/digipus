@extends('layouts.app')

@section('title', 'Dashboard Siswa')

@section('content')
    @php
        $tileTones = [
            'emerald' => 'bg-emerald-50 text-emerald-700',
            'amber' => 'bg-amber-50 text-amber-700',
            'rose' => 'bg-rose-50 text-rose-700',
        ];
        $barTones = [
            'emerald' => 'bg-emerald-500',
            'amber' => 'bg-amber-500',
            'rose' => 'bg-rose-500',
        ];
        $quotaPercent = $quotaMax > 0 ? min(100, (int) round($quotaUsed / $quotaMax * 100)) : 0;
        $quotaFull = $quotaUsed >= $quotaMax;
    @endphp

    <div class="space-y-6">
        <x-page-header
            title="Halo, {{ $user->name }}"
            description="{{ $user->class_or_department ?? 'Siswa' }} · {{ $user->member_code }}" />

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.03] sm:p-6" aria-label="Status kuota pinjam">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl {{ $tileTones[$quotaTone] }}">
                        <x-icon name="book" class="h-5 w-5" />
                    </span>
                    <div>
                        <p class="text-sm font-medium text-slate-600">Kuota pinjam</p>
                        <p class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                            {{ $quotaUsed }} / {{ $quotaMax }} buku
                        </p>
                    </div>
                </div>

                <p class="max-w-xs text-sm {{ $quotaFull ? 'font-medium text-rose-700' : 'text-slate-600' }}">
                    @if ($quotaFull)
                        Kuota penuh. Kembalikan buku untuk meminjam lagi.
                    @else
                        Sisa {{ $quotaMax - $quotaUsed }} buku yang dapat dipinjam.
                    @endif
                </p>
            </div>

            <div class="mt-4 h-2 w-full overflow-hidden rounded-full bg-slate-100"
                 role="progressbar"
                 aria-label="Kuota pinjam terpakai"
                 aria-valuemin="0"
                 aria-valuemax="{{ $quotaMax }}"
                 aria-valuenow="{{ $quotaUsed }}">
                <div class="h-full rounded-full {{ $barTones[$quotaTone] }}" style="width: {{ $quotaPercent }}%"></div>
            </div>
        </section>

        @if ($blockers !== [])
            <section class="space-y-2" aria-label="Peringatan peminjaman">
                @foreach ($blockers as $blocker)
                    <div class="flex flex-wrap items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3">
                        <x-badge color="rose">{{ $blocker['label'] }}</x-badge>
                        <p class="text-sm text-rose-900">{{ $blocker['message'] }}</p>
                    </div>
                @endforeach
            </section>
        @endif

        @if ($dueSoonLoans->isNotEmpty())
            <section class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3" aria-label="Pengingat jatuh tempo">
                <p class="text-sm font-semibold text-amber-900">Segera jatuh tempo</p>
                <ul class="mt-1 space-y-1 text-sm text-amber-900">
                    @foreach ($dueSoonLoans as $loan)
                        <li>
                            {{ $loan->bookCopy?->book?->title ?? $loan->bookCopy?->copy_code }} &mdash;
                            {{ $loan->daysUntilDue() === 0 ? 'jatuh tempo hari ini' : 'sisa '.$loan->daysUntilDue().' hari' }}
                            ({{ $loan->due_date?->format('d/m/Y') }})
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section>
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-semibold text-slate-900">Pinjaman Aktif</h2>
                <a href="{{ url('/student/loans') }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">
                    Kelola pinjaman
                </a>
            </div>

            @if ($activeLoans->isEmpty())
                <x-empty
                    title="Belum ada buku yang sedang dipinjam"
                    description="Cari koleksi di katalog lalu ajukan peminjaman.">
                    <a href="{{ url('/student/catalog') }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                        Buka katalog
                    </a>
                </x-empty>
            @else
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($activeLoans as $loan)
                        @include('student.loans._loan-card', ['loan' => $loan, 'settings' => $settings])
                    @endforeach
                </div>
            @endif
        </section>

        @if ($pendingLoans->isNotEmpty())
            <section>
                <h2 class="mb-3 text-base font-semibold text-slate-900">Menunggu Persetujuan</h2>
                <ul class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]">
                    @foreach ($pendingLoans as $loan)
                        <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                            <div>
                                <p class="text-sm font-medium text-slate-900">
                                    {{ $loan->bookCopy?->book?->title ?? $loan->bookCopy?->copy_code }}
                                </p>
                                <p class="text-xs text-slate-500">
                                    Diajukan {{ $loan->requested_at?->format('d/m/Y H:i') }}
                                </p>
                            </div>
                            <x-badge color="amber">Menunggu Konfirmasi</x-badge>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section>
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-semibold text-slate-900">Koleksi Terbaru</h2>
                <a href="{{ url('/student/catalog') }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">
                    Lihat semua koleksi
                </a>
            </div>

            @if ($latestBooks->isEmpty())
                <x-empty title="Katalog masih kosong" description="Pustakawan belum menambahkan buku." />
            @else
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($latestBooks as $book)
                        <a href="{{ url('/student/catalog/'.$book->id) }}"
                           class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-900/[0.03] transition hover:border-emerald-300 hover:bg-emerald-50/40">
                            <p class="text-sm font-semibold text-slate-900">{{ $book->title }}</p>
                            <p class="mt-1 text-xs text-slate-600">{{ $book->author }}</p>
                            @if ($book->category)
                                <p class="mt-2 text-xs text-slate-500">{{ $book->category->name }}</p>
                            @endif
                            <p class="mt-2 text-xs font-medium {{ $book->available_copies_count > 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $book->available_copies_count > 0 ? 'Tersedia '.$book->available_copies_count.' eksemplar' : 'Sedang tidak tersedia' }}
                            </p>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($recommendedBooks->isNotEmpty())
            <section>
                <h2 class="mb-3 text-base font-semibold text-slate-900">Banyak Tersedia</h2>
                <ul class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]">
                    @foreach ($recommendedBooks as $book)
                        <li>
                            <a href="{{ url('/student/catalog/'.$book->id) }}"
                               class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 hover:bg-slate-50">
                                <span>
                                    <span class="block text-sm font-medium text-slate-900">{{ $book->title }}</span>
                                    <span class="block text-xs text-slate-500">{{ $book->author }}</span>
                                </span>
                                <x-badge color="emerald">{{ $book->available_copies_count }} eksemplar</x-badge>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection
