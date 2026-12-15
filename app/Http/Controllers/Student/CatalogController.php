<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\LibrarySetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $books = Book::query()
            ->with('category')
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
            ->when($request->input('availability') === 'available', fn ($query) => $query->has('availableCopies'))
            ->when($request->boolean('ebook'), fn ($query) => $query->whereNotNull('ebook_path')->where('ebook_path', '!=', ''))
            ->orderBy('title')
            ->paginate(12)
            ->withQueryString();

        $categories = Category::query()->orderBy('name')->get();

        return view('student.catalog.index', [
            'books' => $books,
            'categories' => $categories,
        ]);
    }

    public function show(Request $request, Book $book)
    {
        $book->load([
            'category',
            'copies' => fn ($query) => $query->orderBy('copy_code'),
        ]);

        $student = $request->user();
        $settings = LibrarySetting::current();
        $firstAvailableCopy = $book->copies->first(fn ($copy) => $copy->isAvailable());

        return view('student.catalog.show', [
            'book' => $book,
            'firstAvailableCopy' => $firstAvailableCopy,
            'activeLoansCount' => $student->activeLoansCount(),
            'maxActiveLoans' => $settings->max_active_loans,
            'borrowBlockReason' => $this->borrowBlockReason($student, $firstAvailableCopy, $settings),
        ]);
    }

    public function ebook(Book $book): StreamedResponse
    {
        $path = $book->ebook_path;

        abort_if(blank($path), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return response()->streamDownload(
            function () use ($disk, $path) {
                echo $disk->get($path);
            },
            basename($path),
            ['Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream'],
        );
    }

    private function borrowBlockReason(User $student, ?BookCopy $firstAvailableCopy, LibrarySetting $settings): ?string
    {
        if ($firstAvailableCopy === null) {
            return 'Tidak ada eksemplar yang tersedia saat ini. Semua eksemplar sedang dipinjam atau dalam perawatan.';
        }

        if ($student->activeLoansCount() >= $settings->max_active_loans) {
            return 'Kuota pinjam Anda sudah penuh ('.$settings->max_active_loans.' dari '.$settings->max_active_loans.' buku). Kembalikan buku terlebih dahulu.';
        }

        if ($student->hasOverdueLoans()) {
            return 'Anda masih memiliki pinjaman yang terlambat dikembalikan. Selesaikan pengembalian sebelum mengajukan pinjaman baru.';
        }

        if ($student->hasUnpaidFines()) {
            return 'Anda memiliki denda yang belum lunas. Lunasi denda di meja perpustakaan sebelum meminjam lagi.';
        }

        return null;
    }
}
