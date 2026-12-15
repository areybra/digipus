@extends('layouts.app')

@section('title', 'Katalog Buku')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900 sm:text-2xl">Katalog Buku</h1>
            <p class="mt-1 text-sm text-slate-600">Cari koleksi perpustakaan berdasarkan judul, penulis, ISBN, atau kategori.</p>
        </div>
        <p class="text-sm text-slate-500">{{ $books->total() }} judul ditemukan</p>
    </div>

    <form method="GET" action="{{ url('/student/catalog') }}" class="mt-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <x-input label="Kata kunci" name="q" type="search" value="{{ request('q') }}" placeholder="Judul, penulis, atau ISBN" />

            <label class="block">
                <span class="mb-1 block text-sm font-medium text-slate-700">Kategori</span>
                <select name="category" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </label>

            <label class="block">
                <span class="mb-1 block text-sm font-medium text-slate-700">Ketersediaan</span>
                <select name="availability" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                    <option value="">Semua status</option>
                    <option value="available" @selected(request('availability') === 'available')>Tersedia sekarang</option>
                </select>
            </label>

            <div class="flex flex-col justify-end gap-2 sm:flex-row sm:items-center">
                <label class="flex min-h-11 items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="ebook" value="1" @checked(request()->boolean('ebook'))
                           class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    Hanya e-book
                </label>
                <x-button>Terapkan</x-button>
                @if (request()->hasAny(['q', 'category', 'availability', 'ebook']))
                    <a href="{{ url('/student/catalog') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    @if ($books->isEmpty())
        <div class="mt-5">
            <x-empty title="Tidak ada buku yang cocok"
                     description="Ubah kata kunci atau hapus filter untuk melihat koleksi lain.">
                <a href="{{ url('/student/catalog') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Tampilkan semua buku
                </a>
            </x-empty>
        </div>
    @else
        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
            @foreach ($books as $book)
                @php
                    $available = $book->available_copies_count;
                @endphp
                <article class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="aspect-[3/4] w-full overflow-hidden bg-slate-100">
                        @if ($book->cover_path)
                            <img src="{{ Storage::disk('public')->url($book->cover_path) }}"
                                 alt="Sampul {{ $book->title }}"
                                 width="480" height="640" loading="lazy"
                                 class="h-full w-full object-cover">
                        @else
                            <div class="flex h-full w-full flex-col items-center justify-center gap-2 px-4 text-center">
                                <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tanpa sampul</span>
                                <span class="text-sm font-medium text-slate-600">{{ $book->title }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-1 flex-col gap-2 p-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-badge :color="$available > 0 ? 'emerald' : 'slate'">
                                {{ $available > 0 ? 'Tersedia: '.$available.' eksemplar' : 'Stok habis' }}
                            </x-badge>
                            @if ($book->hasEbook())
                                <x-badge color="blue">E-Book</x-badge>
                            @endif
                        </div>

                        <h2 class="text-base font-semibold leading-snug text-slate-900">{{ $book->title }}</h2>
                        <p class="text-sm text-slate-600">{{ $book->author }}</p>
                        @if ($book->category)
                            <p class="text-xs text-slate-500">{{ $book->category->name }}</p>
                        @endif

                        <a href="{{ url('/student/catalog/'.$book->id) }}"
                           class="mt-auto inline-flex min-h-11 items-center justify-center rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700">
                            Lihat detail
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $books->links() }}
        </div>
    @endif
@endsection
