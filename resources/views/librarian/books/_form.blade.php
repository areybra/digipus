@php
    $categories = $categories ?? collect();
    $book = $book ?? new \App\Models\Book;
    $prefix = $idPrefix ?? 'book';
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <label class="block sm:col-span-2">
        <span class="mb-1.5 block text-sm font-medium text-slate-700">Kategori</span>
        <select name="category_id"
                class="block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 shadow-sm transition hover:border-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
            <option value="">Pilih kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $book->category_id) === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')
            <span class="mt-1.5 block text-xs font-medium text-rose-600">{{ $message }}</span>
        @enderror
        @if ($categories->isEmpty())
            <p class="mt-1.5 text-xs text-slate-500">
                Belum ada kategori. <a href="{{ url('/librarian/categories') }}" class="font-semibold text-emerald-700 underline-offset-2 hover:underline">Buat kategori</a> terlebih dahulu.
            </p>
        @endif
    </label>

    <x-input label="Judul" name="title" :value="old('title', $book->title)" />
    <x-input label="Penulis" name="author" :value="old('author', $book->author)" />
    <x-input label="Penerbit" name="publisher" :value="old('publisher', $book->publisher)" />
    <x-input label="Tahun terbit" name="publication_year" type="number" :value="old('publication_year', $book->publication_year)" />
    <x-input label="ISBN" name="isbn" :value="old('isbn', $book->isbn)" />

    <div class="sm:col-span-2">
        <label for="{{ $prefix }}-synopsis" class="mb-1.5 block text-sm font-medium text-slate-700">Sinopsis</label>
        <textarea id="{{ $prefix }}-synopsis" name="synopsis" rows="4"
                  class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-500 hover:border-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">{{ old('synopsis', $book->synopsis) }}</textarea>
        @error('synopsis')
            <span class="mt-1.5 block text-xs font-medium text-rose-600">{{ $message }}</span>
        @enderror
    </div>

    <div>
        <label for="{{ $prefix }}-cover" class="mb-1.5 block text-sm font-medium text-slate-700">Sampul (jpg/png/webp, maks 2 MB)</label>
        <input id="{{ $prefix }}-cover" type="file" name="cover" accept=".jpg,.jpeg,.png,.webp"
               class="block w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-600 shadow-sm transition file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-slate-700 hover:border-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
        @if ($book->cover_path)
            <p class="mt-1.5 truncate text-xs text-slate-500">Tersimpan: {{ $book->cover_path }}</p>
        @endif
        @error('cover')
            <span class="mt-1.5 block text-xs font-medium text-rose-600">{{ $message }}</span>
        @enderror
    </div>

    <div>
        <label for="{{ $prefix }}-ebook" class="mb-1.5 block text-sm font-medium text-slate-700">E-Book (pdf/epub, maks 20 MB)</label>
        <input id="{{ $prefix }}-ebook" type="file" name="ebook" accept=".pdf,.epub"
               class="block w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-600 shadow-sm transition file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-slate-700 hover:border-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
        @if ($book->ebook_path)
            <p class="mt-1.5 truncate text-xs text-slate-500">Tersimpan: {{ $book->ebook_path }}</p>
        @endif
        @error('ebook')
            <span class="mt-1.5 block text-xs font-medium text-rose-600">{{ $message }}</span>
        @enderror
    </div>
</div>
