<?php

namespace App\Http\Controllers\Librarian;

use App\Enums\CopyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Librarian\StoreBookCopyRequest;
use App\Http\Requests\Librarian\UpdateBookCopyRequest;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class BookCopyController extends Controller
{
    use AuthorizesRequests;

    public function store(StoreBookCopyRequest $request, Book $book)
    {
        $this->authorize('update', $book);

        $copy = $book->copies()->create($request->validated());

        return $this->backToBook($book, 'status', 'Eksemplar '.$copy->copy_code.' ditambahkan.');
    }

    public function update(UpdateBookCopyRequest $request, BookCopy $copy)
    {
        $this->authorize('update', $copy->book);

        $data = $request->validated();
        $status = $request->enum('status', CopyStatus::class);
        $hasOpenLoan = $copy->loans()->open()->exists();

        if ($hasOpenLoan && $status !== CopyStatus::Borrowed) {
            // Keep the copy out of circulation while it is still on loan, but
            // still let the librarian correct its shelf location.
            $data['status'] = CopyStatus::Borrowed->value;
            $copy->update($data);

            return $this->backToBook(
                $copy->book,
                'error',
                'Status eksemplar '.$copy->copy_code.' tidak dapat diubah selama masih dipinjam; lokasi rak tetap diperbarui.'
            );
        }

        $copy->update($data);

        return $this->backToBook($copy->book, 'status', 'Eksemplar '.$copy->copy_code.' diperbarui.');
    }

    public function destroy(BookCopy $copy)
    {
        $this->authorize('update', $copy->book);

        if ($copy->loans()->open()->exists()) {
            return $this->backToBook(
                $copy->book,
                'error',
                'Eksemplar '.$copy->copy_code.' tidak dapat dihapus karena masih dipinjam.'
            );
        }

        $book = $copy->book;
        $code = $copy->copy_code;
        $copy->delete();

        return $this->backToBook($book, 'status', 'Eksemplar '.$code.' dihapus.');
    }

    /**
     * Copies are managed inside the book modal, so keep the librarian on the
     * collection page and reopen that book's dialog.
     */
    private function backToBook(Book $book, string $flashKey, string $message)
    {
        return redirect()
            ->route('librarian.books.index')
            ->with('open_modal', 'book-'.$book->id)
            ->with($flashKey, $message);
    }
}
