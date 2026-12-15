@extends('layouts.app')

@section('title', $book->title)

@section('content')
    <a href="{{ url('/student/catalog') }}" class="inline-flex min-h-11 items-center gap-1 text-sm font-medium text-emerald-700 hover:text-emerald-800">
        <span aria-hidden="true">&larr;</span> Kembali ke katalog
    </a>

    <div class="mt-3 grid gap-5 lg:grid-cols-3">
        <div class="lg:col-span-1">
            <div class="aspect-[3/4] w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100">
                @if ($book->cover_path)
                    <img src="{{ Storage::disk('public')->url($book->cover_path) }}"
                         alt="Sampul {{ $book->title }}"
                         width="480" height="640"
                         class="h-full w-full object-cover">
                @else
                    <div class="flex h-full w-full flex-col items-center justify-center gap-2 px-4 text-center">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tanpa sampul</span>
                        <span class="text-sm font-medium text-slate-600">{{ $book->title }}</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="lg:col-span-2">
            <div class="flex flex-wrap items-center gap-2">
                @if ($book->category)
                    <x-badge color="slate">{{ $book->category->name }}</x-badge>
                @endif
                @if ($book->hasEbook())
                    <x-badge color="blue">E-Book tersedia</x-badge>
                @endif
            </div>

            <h1 class="mt-2 text-2xl font-semibold leading-tight text-slate-900 sm:text-3xl">{{ $book->title }}</h1>
            <p class="mt-1 text-base text-slate-600">{{ $book->author }}</p>

            <dl class="mt-4 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 sm:block sm:border-0 sm:py-0">
                    <dt class="text-slate-500">Penerbit</dt>
                    <dd class="font-medium text-slate-900">{{ $book->publisher ?: '-' }}</dd>
                </div>
                <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 sm:block sm:border-0 sm:py-0">
                    <dt class="text-slate-500">Tahun terbit</dt>
                    <dd class="font-medium text-slate-900">{{ $book->publication_year ?: '-' }}</dd>
                </div>
                <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 sm:block sm:border-0 sm:py-0">
                    <dt class="text-slate-500">ISBN</dt>
                    <dd class="font-medium text-slate-900">{{ $book->isbn ?: '-' }}</dd>
                </div>
                <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 sm:block sm:border-0 sm:py-0">
                    <dt class="text-slate-500">Eksemplar tersedia</dt>
                    <dd class="font-medium text-slate-900">{{ $book->availableCopiesCount() }} dari {{ $book->totalCopiesCount() }}</dd>
                </div>
            </dl>

            <div class="mt-5 flex flex-col gap-2 sm:flex-row sm:items-center">
                @if ($book->hasEbook())
                    <a href="{{ url('/student/catalog/'.$book->id.'/ebook') }}"
                       class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Baca E-Book
                    </a>
                @endif
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <x-card title="Sinopsis">
                <p class="whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $book->synopsis ?: 'Sinopsis belum tersedia untuk buku ini.' }}</p>
            </x-card>

            <x-card title="Daftar eksemplar" description="Periksa lokasi rak sebelum mengambil buku.">
                @if ($book->copies->isEmpty())
                    <x-empty title="Belum ada eksemplar"
                             description="Pustakawan belum menambahkan eksemplar fisik untuk judul ini." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[32rem] text-left text-sm">
                            <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-2 py-2 font-semibold">Kode eksemplar</th>
                                    <th class="px-2 py-2 font-semibold">Lokasi rak</th>
                                    <th class="px-2 py-2 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($book->copies as $copy)
                                    @php
                                        $statusColor = match ($copy->status) {
                                            \App\Enums\CopyStatus::Available => 'emerald',
                                            \App\Enums\CopyStatus::Borrowed => 'blue',
                                            \App\Enums\CopyStatus::Maintenance => 'amber',
                                            \App\Enums\CopyStatus::Lost => 'rose',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="px-2 py-2 font-mono text-xs text-slate-800">{{ $copy->copy_code }}</td>
                                        <td class="px-2 py-2 text-slate-600">{{ $copy->shelf_location ?: '-' }}</td>
                                        <td class="px-2 py-2">
                                            <x-badge :color="$statusColor">{{ $copy->status->label() }}</x-badge>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

        <div class="lg:col-span-1">
            <x-card title="Pinjam buku ini">
                <p class="text-sm text-slate-600">
                    Kuota pinjam: <span class="font-semibold text-slate-900">{{ $activeLoansCount }} / {{ $maxActiveLoans }}</span> buku.
                </p>

                <form method="POST" action="{{ url('/student/loans') }}" class="mt-3 space-y-3">
                    @csrf
                    @if ($firstAvailableCopy)
                        <input type="hidden" name="book_copy_id" value="{{ $firstAvailableCopy->id }}">
                        <p class="text-sm text-slate-600">
                            Eksemplar yang diajukan: <span class="font-mono text-xs text-slate-900">{{ $firstAvailableCopy->copy_code }}</span>
                        </p>
                    @endif

                    @if ($borrowBlockReason)
                        <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
                            {{ $borrowBlockReason }}
                        </p>
                    @endif

                    <x-button :disabled="$borrowBlockReason !== null" class="w-full">
                        Ajukan Pinjam
                    </x-button>
                </form>

                @if ($borrowBlockReason)
                    <p class="mt-2 text-xs text-slate-500">
                        Ajukan pinjam dinonaktifkan sampai kendala di atas selesai.
                    </p>
                @else
                    <p class="mt-2 text-xs text-slate-500">
                        Pengajuan akan diverifikasi pustakawan sebelum buku diserahkan.
                    </p>
                @endif
            </x-card>
        </div>
    </div>
@endsection
