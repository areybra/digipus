<?php

use App\Http\Controllers\Librarian\BookController;
use App\Http\Controllers\Librarian\BookCopyController;
use App\Http\Controllers\Librarian\CategoryController;
use App\Http\Controllers\Student\CatalogController;
use Illuminate\Support\Facades\Route;

// Student catalog. The e-book stream is also open to staff (e.g. front-desk
// help), so it sits outside the student-only group.
Route::middleware(['auth', 'role:student,librarian,admin'])->group(function () {
    Route::get('/student/catalog/{book}/ebook', [CatalogController::class, 'ebook'])
        ->name('student.catalog.ebook');
});

Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('/student/catalog', [CatalogController::class, 'index'])
        ->name('student.catalog.index');
    Route::get('/student/catalog/{book}', [CatalogController::class, 'show'])
        ->name('student.catalog.show');
});

Route::middleware(['auth', 'role:librarian,admin'])
    ->prefix('librarian')
    ->name('librarian.')
    ->group(function () {
        Route::resource('books', BookController::class);
        Route::post('/books/{book}/copies', [BookCopyController::class, 'store'])
            ->name('books.copies.store');
        Route::patch('/copies/{copy}', [BookCopyController::class, 'update'])
            ->name('copies.update');
        Route::delete('/copies/{copy}', [BookCopyController::class, 'destroy'])
            ->name('copies.destroy');
        Route::resource('categories', CategoryController::class)->except('show');
    });
