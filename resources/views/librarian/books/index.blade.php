@extends('layouts.app')

@section('title', 'Manajemen Koleksi')

@section('content')
    @php
        $openModal = old('_modal') ?: session('open_modal') ?: (request('open') ? 'book-'.request('open') : null);
        $statuses = \App\Enums\CopyStatus::cases();
        $badgeTones = [
            'available' => 'emerald',
            'borrowed' => 'blue',
            'maintenance' => 'amber',
            'lost' => 'rose',
        ];
        $selectClass = 'block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 shadow-sm transition hover:border-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20';
    @endphp

    <div class="space-y-5">
        <x-page-header
            title="Manajemen Koleksi"
            description="Kelola judul buku, eksemplar, lokasi rak, dan berkas e-book langsung dari halaman ini.">
            <x-slot:actions>
                <x-button type="button" data-modal-open="book-create">
                    <x-icon name="plus" class="h-4 w-4" />
                    Tambah Buku
                </x-button>
            </x-slot:actions>
        </x-page-header>

        <form method="GET" action="{{ url('/librarian/books') }}"
              class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-900/[0.03] sm:p-5">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <x-input label="Cari buku" name="q" type="search" value="{{ request('q') }}" placeholder="Judul, penulis, atau ISBN" />

                <label class="block">
                    <span class="mb-1.5 block text-sm font-medium text-slate-700">Kategori</span>
                    <select name="category" class="{{ $selectClass }}">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>

                <div class="flex items-end gap-2 sm:col-span-2">
                    <x-button>Terapkan</x-button>
                    @if (request()->hasAny(['q', 'category']))
                        <a href="{{ url('/librarian/books') }}"
                           class="inline-flex min-h-11 items-center justify-center rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>

        @if ($books->isEmpty())
            <x-empty title="Belum ada buku"
                     description="Tambahkan judul pertama, lalu daftarkan eksemplar fisik dan lokasi raknya.">
                <x-button type="button" data-modal-open="book-create">Tambah buku</x-button>
            </x-empty>
        @else
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[48rem] text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50/80 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Judul</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Kategori</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Eksemplar</th>
                                <th scope="col" class="px-4 py-3 font-semibold">E-Book</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($books as $book)
                                <tr class="align-top transition hover:bg-slate-50/60">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ $book->title }}</p>
                                        <p class="text-slate-600">{{ $book->author }}</p>
                                        @if ($book->isbn)
                                            <p class="font-mono text-xs text-slate-500">{{ $book->isbn }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ $book->category?->name ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        <x-badge :color="$book->available_copies_count > 0 ? 'emerald' : 'slate'">
                                            {{ $book->available_copies_count }} tersedia
                                        </x-badge>
                                        <p class="mt-1 text-xs text-slate-500">dari {{ $book->copies_count }} eksemplar</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($book->hasEbook())
                                            <x-badge color="blue">Ada</x-badge>
                                        @else
                                            <span class="text-xs text-slate-500">Tidak ada</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            <x-button variant="secondary" type="button" data-modal-open="book-{{ $book->id }}">
                                                Kelola
                                            </x-button>
                                            <form method="POST" action="{{ url('/librarian/books/'.$book->id) }}"
                                                  onsubmit="return confirm('Hapus buku ini beserta seluruh eksemplarnya?')">
                                                @csrf
                                                @method('DELETE')
                                                <x-button variant="danger">Hapus</x-button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-6">
                {{ $books->links() }}
            </div>
        @endif
    </div>

    <x-modal id="book-create" title="Tambah Buku"
             description="Simpan data judul, eksemplar bisa ditambahkan setelahnya."
             size="lg" :auto-open="$openModal === 'book-create'">
        <form method="POST" action="{{ url('/librarian/books') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            <input type="hidden" name="_modal" value="book-create">

            @if ($openModal === 'book-create' && session('status'))
                <div role="status" class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                    <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
                    <p>{{ session('status') }}</p>
                </div>
            @endif

            @include('librarian.books._form', ['book' => new \App\Models\Book, 'categories' => $categories, 'idPrefix' => 'book-create'])

            <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                <x-button type="submit">Simpan Buku</x-button>
                <x-button variant="secondary" type="button" data-modal-close>Batal</x-button>
            </div>
        </form>
    </x-modal>

    @foreach ($books as $book)
        <x-modal id="book-{{ $book->id }}" title="Kelola Buku"
                 :description="$book->title.' · '.$book->author"
                 size="xl" :auto-open="$openModal === 'book-'.$book->id">
            <div class="space-y-6">
                @if ($openModal === 'book-'.$book->id && session('status'))
                    <div role="status" class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                        <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
                        <p>{{ session('status') }}</p>
                    </div>
                @endif

                @if ($openModal === 'book-'.$book->id && session('error'))
                    <div role="alert" class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                        <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" />
                        <p>{{ session('error') }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ url('/librarian/books/'.$book->id) }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="book-{{ $book->id }}">

                    @include('librarian.books._form', ['book' => $book, 'categories' => $categories, 'idPrefix' => 'book-'.$book->id])

                    <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                        <x-button type="submit">Simpan Perubahan</x-button>
                        <x-button variant="secondary" type="button" data-modal-close>Batal</x-button>
                    </div>
                </form>

                <section class="border-t border-slate-100 pt-5" aria-labelledby="copies-title-{{ $book->id }}">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h3 id="copies-title-{{ $book->id }}" class="text-sm font-semibold text-slate-900">Eksemplar &amp; Lokasi Rak</h3>
                        <p class="text-xs text-slate-500">Kode eksemplar dipakai untuk pemindaian barcode.</p>
                    </div>

                    <div class="mt-3 space-y-3">
                        @forelse ($book->copies as $copy)
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="font-mono text-sm font-semibold text-slate-900">{{ $copy->copy_code }}</p>
                                    <x-badge :color="$badgeTones[$copy->status->value] ?? 'slate'">{{ $copy->status->label() }}</x-badge>
                                </div>

                                <div class="mt-2 flex flex-wrap items-end gap-2">
                                    <form method="POST" action="{{ url('/librarian/copies/'.$copy->id) }}" class="flex flex-1 flex-wrap items-end gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="_modal" value="book-{{ $book->id }}">

                                        <div class="min-w-[10rem] flex-1">
                                            <x-input label="Lokasi rak" name="shelf_location" :value="$copy->shelf_location" placeholder="Rak A-01" />
                                        </div>

                                        <label class="block min-w-[9rem]">
                                            <span class="mb-1.5 block text-sm font-medium text-slate-700">Status</span>
                                            <select name="status" class="{{ $selectClass }}">
                                                @foreach ($statuses as $status)
                                                    <option value="{{ $status->value }}" @selected($copy->status === $status)>{{ $status->label() }}</option>
                                                @endforeach
                                            </select>
                                        </label>

                                        <x-button variant="secondary" type="submit">Simpan</x-button>
                                    </form>

                                    <form method="POST" action="{{ url('/librarian/copies/'.$copy->id) }}"
                                          onsubmit="return confirm('Hapus eksemplar ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="_modal" value="book-{{ $book->id }}">
                                        <x-button variant="danger" type="submit">Hapus</x-button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <x-empty title="Belum ada eksemplar" description="Tambahkan eksemplar fisik beserta lokasi raknya di bawah." />
                        @endforelse
                    </div>

                    <form method="POST" action="{{ url('/librarian/books/'.$book->id.'/copies') }}"
                          class="mt-4 grid gap-3 rounded-xl border border-dashed border-slate-300 p-4 sm:grid-cols-2">
                        @csrf
                        <input type="hidden" name="_modal" value="book-{{ $book->id }}">

                        <x-input label="Kode eksemplar" name="copy_code" required placeholder="BK-2026-0001" />
                        <x-input label="Lokasi rak" name="shelf_location" placeholder="Rak A-01" />

                        <label class="block">
                            <span class="mb-1.5 block text-sm font-medium text-slate-700">Status</span>
                            <select name="status" class="{{ $selectClass }}">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status->value }}" @selected($status === \App\Enums\CopyStatus::Available)>{{ $status->label() }}</option>
                                @endforeach
                            </select>
                        </label>

                        <div class="flex items-end">
                            <x-button type="submit">Tambah Eksemplar</x-button>
                        </div>
                    </form>
                </section>
            </div>
        </x-modal>
    @endforeach
@endsection
