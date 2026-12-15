@extends('layouts.app')

@section('title', 'Pinjaman Saya')

@section('content')
    @php
        use App\Enums\LoanStatus;
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Pinjaman Saya</h1>
                <p class="text-sm text-slate-600">
                    Kuota terpakai {{ $quotaUsed }} dari {{ $quotaMax }} buku. Perpanjangan menambah
                    {{ $settings->renewal_duration_days }} hari dan maksimal {{ $settings->max_renewals }} kali.
                </p>
            </div>
            <a href="{{ url('/student/catalog') }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">
                Cari buku di katalog
            </a>
        </div>

        @if ($blockers !== [])
            <div class="space-y-2" aria-label="Peringatan peminjaman">
                @foreach ($blockers as $blocker)
                    <div class="flex flex-wrap items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3">
                        <x-badge color="rose">{{ $blocker['label'] }}</x-badge>
                        <p class="text-sm text-rose-900">{{ $blocker['message'] }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        <section>
            <h2 class="mb-3 text-base font-semibold text-slate-900">Sedang Dipinjam</h2>

            @if ($currentLoans->isEmpty())
                <x-empty title="Tidak ada pinjaman aktif" description="Ajukan peminjaman dari daftar eksemplar tersedia di bawah." />
            @else
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($currentLoans as $loan)
                        @include('student.loans._loan-card', ['loan' => $loan, 'settings' => $settings])
                    @endforeach
                </div>
            @endif
        </section>

        @if ($pendingLoans->isNotEmpty())
            <section>
                <h2 class="mb-3 text-base font-semibold text-slate-900">Menunggu Persetujuan</h2>
                <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
                    @foreach ($pendingLoans as $loan)
                        <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                            <div>
                                <p class="text-sm font-medium text-slate-900">
                                    {{ $loan->bookCopy?->book?->title ?? $loan->bookCopy?->copy_code }}
                                </p>
                                <p class="text-xs text-slate-500">
                                    Kode {{ $loan->bookCopy?->copy_code }} &middot; diajukan {{ $loan->requested_at?->format('d/m/Y H:i') }}
                                </p>
                            </div>
                            <x-badge color="amber">Menunggu Konfirmasi</x-badge>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section>
            <h2 class="mb-1 text-base font-semibold text-slate-900">Ajukan Pinjam</h2>
            <p class="mb-3 text-sm text-slate-600">
                Pilih eksemplar yang tersedia. Pengajuan akan diverifikasi pustakawan sebelum buku diserahkan.
            </p>

            @if ($blockedReason)
                <div class="mb-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    Anda belum dapat mengajukan pinjaman: {{ $blockedReason }}
                </div>
            @endif

            @if ($availableCopies->isEmpty())
                <x-empty title="Belum ada eksemplar tersedia" description="Semua eksemplar sedang dipinjam atau dalam perawatan." />
            @else
                <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
                    @foreach ($availableCopies as $copy)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                            <div>
                                <p class="text-sm font-medium text-slate-900">{{ $copy->book?->title }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ $copy->book?->author }} &middot; Kode {{ $copy->copy_code }}@if ($copy->shelf_location) &middot; {{ $copy->shelf_location }}@endif
                                </p>
                            </div>
                            @if ($blockedReason)
                                <div class="flex items-center gap-2">
                                    <x-button variant="secondary" type="button" disabled>Ajukan Pinjam</x-button>
                                    <span class="text-xs text-slate-500">Tidak tersedia</span>
                                </div>
                            @else
                                <form method="POST" action="{{ url('/student/loans') }}">
                                    @csrf
                                    <input type="hidden" name="book_copy_id" value="{{ $copy->id }}">
                                    <x-button variant="primary" type="submit">Ajukan Pinjam</x-button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
