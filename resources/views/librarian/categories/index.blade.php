@extends('layouts.app')

@section('title', 'Kategori Buku')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Kategori Buku</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola kategori koleksi perpustakaan.</p>
            </div>
            <a href="{{ url('/librarian/books') }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">
                Kembali ke koleksi
            </a>
        </div>

        <x-card title="Tambah Kategori" description="Slug dibuat otomatis dari nama bila dikosongkan.">
            <form method="POST" action="{{ url('/librarian/categories') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div class="min-w-[12rem] flex-1">
                    <x-input label="Nama kategori" name="name" required placeholder="Contoh: Sains" />
                </div>
                <div class="min-w-[12rem] flex-1">
                    <x-input label="Slug (opsional)" name="slug" placeholder="sains" />
                </div>
                <x-button type="submit">Tambah Kategori</x-button>
            </form>
        </x-card>

        <x-card title="Daftar Kategori">
            @if ($categories->isEmpty())
                <x-empty title="Belum ada kategori" description="Tambahkan kategori pertama melalui formulir di atas." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[40rem] text-left text-sm">
                        <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-3 py-2 font-semibold">Nama</th>
                                <th class="px-3 py-2 font-semibold">Slug</th>
                                <th class="px-3 py-2 font-semibold">Jumlah Buku</th>
                                <th class="px-3 py-2 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($categories as $category)
                                @php($formId = 'category-form-'.$category->id)
                                <tr>
                                    <td class="px-3 py-3">
                                        <input form="{{ $formId }}" type="text" name="name" value="{{ $category->name }}"
                                               class="w-40 rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                                    </td>
                                    <td class="px-3 py-3">
                                        <input form="{{ $formId }}" type="text" name="slug" value="{{ $category->slug }}"
                                               class="w-40 rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                                    </td>
                                    <td class="px-3 py-3">
                                        <x-badge color="slate">{{ $category->books_count }} buku</x-badge>
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="flex flex-wrap justify-end gap-2">
                                            <form id="{{ $formId }}" method="POST" action="{{ url('/librarian/categories/'.$category->slug) }}">
                                                @csrf
                                                @method('PATCH')
                                            </form>
                                            <x-button variant="secondary" type="submit" form="{{ $formId }}">Simpan</x-button>

                                            <form method="POST" action="{{ url('/librarian/categories/'.$category->slug) }}"
                                                  onsubmit="return confirm('Hapus kategori ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <x-button variant="danger" type="submit">Hapus</x-button>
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
    </div>
@endsection
