<?php

namespace App\Http\Controllers\Librarian;

use App\Http\Controllers\Controller;
use App\Http\Requests\Librarian\BookRequest;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $this->authorize('viewAny', Book::class);

        $books = Book::query()
            ->with(['category', 'copies' => fn ($query) => $query->orderBy('copy_code')])
            ->withCount(['copies', 'availableCopies'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q')->trim().'%';

                $query->where(function ($query) use ($term) {
                    $query->where('title', 'like', $term)
                        ->orWhere('author', 'like', $term)
                        ->orWhere('isbn', 'like', $term);
                });
            })
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->whereHas('category', fn ($category) => $category->where('slug', $request->input('category')));
            })
            ->orderBy('title')
            ->paginate(15)
            ->withQueryString();

        return view('librarian.books.index', [
            'books' => $books,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        $this->authorize('create', Book::class);

        return redirect()->route('librarian.books.index', ['open' => 'create']);
    }

    public function store(BookRequest $request)
    {
        $this->authorize('create', Book::class);

        $data = $request->validated();

        $book = Book::create([
            ...$this->bookAttributes($data),
            'cover_path' => $this->storeCover($request),
            'ebook_path' => $this->storeEbook($request),
        ]);

        return redirect()
            ->route('librarian.books.index')
            ->with('open_modal', 'book-'.$book->id)
            ->with('status', 'Buku "'.$book->title.'" berhasil ditambahkan. Lengkapi eksemplar dan lokasi raknya di bawah ini.');
    }

    public function show(Book $book)
    {
        $this->authorize('view', $book);

        return redirect()->route('librarian.books.index', ['open' => $book->id]);
    }

    public function edit(Book $book)
    {
        $this->authorize('update', $book);

        return redirect()->route('librarian.books.index', ['open' => $book->id]);
    }

    public function update(BookRequest $request, Book $book)
    {
        $this->authorize('update', $book);

        $data = $this->bookAttributes($request->validated());

        if ($request->hasFile('cover')) {
            $this->deleteFile('public', $book->cover_path);
            $data['cover_path'] = $request->file('cover')->store('covers', 'public');
        }

        if ($request->hasFile('ebook')) {
            $this->deleteFile('local', $book->ebook_path);
            $data['ebook_path'] = $request->file('ebook')->store('ebooks', 'local');
        }

        $book->update($data);

        return redirect()
            ->route('librarian.books.index')
            ->with('open_modal', 'book-'.$book->id)
            ->with('status', 'Data buku diperbarui.');
    }

    public function destroy(Book $book)
    {
        $this->authorize('delete', $book);

        $hasOpenLoans = $book->copies()
            ->whereHas('loans', fn ($query) => $query->open())
            ->exists();

        if ($hasOpenLoans) {
            return redirect()
                ->route('librarian.books.index')
                ->with('error', 'Buku tidak dapat dihapus karena masih memiliki pinjaman berjalan.');
        }

        $book->load('copies');

        $this->deleteFile('public', $book->cover_path);
        $this->deleteFile('local', $book->ebook_path);

        $book->delete();

        return redirect()
            ->route('librarian.books.index')
            ->with('status', 'Buku "'.$book->title.'" dihapus.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function bookAttributes(array $data): array
    {
        return [
            'category_id' => $data['category_id'],
            'title' => $data['title'],
            'author' => $data['author'],
            'publisher' => $data['publisher'] ?? null,
            'publication_year' => $data['publication_year'] ?? null,
            'isbn' => $data['isbn'] ?? null,
            'synopsis' => $data['synopsis'] ?? null,
        ];
    }

    private function storeCover(BookRequest $request): ?string
    {
        return $request->hasFile('cover')
            ? $request->file('cover')->store('covers', 'public')
            : null;
    }

    private function storeEbook(BookRequest $request): ?string
    {
        return $request->hasFile('ebook')
            ? $request->file('ebook')->store('ebooks', 'local')
            : null;
    }

    private function deleteFile(string $disk, ?string $path): void
    {
        if ($path) {
            Storage::disk($disk)->delete($path);
        }
    }
}
