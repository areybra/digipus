<?php

use App\Http\Controllers\Librarian\CirculationController;
use App\Http\Controllers\Librarian\DashboardController as LibrarianDashboardController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\LoanController;
use Illuminate\Support\Facades\Route;

// Owned by the Circulation agent.
// Student dashboard/loans/renew/history, librarian dashboard + quick circulation.

Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('/student/dashboard', [StudentDashboardController::class, 'index'])
        ->name('student.dashboard');

    Route::get('/student/loans', [LoanController::class, 'index'])
        ->name('student.loans.index');
    Route::post('/student/loans', [LoanController::class, 'store'])
        ->name('student.loans.store');
    Route::post('/student/loans/{loan}/renew', [LoanController::class, 'renew'])
        ->name('student.loans.renew');
    Route::post('/student/loans/{loan}/return', [LoanController::class, 'returnCopy'])
        ->name('student.loans.return');

    Route::get('/student/history', [LoanController::class, 'history'])
        ->name('student.history');
});

Route::middleware(['auth', 'role:librarian,admin'])->prefix('librarian')->name('librarian.')->group(function () {
    Route::get('/dashboard', [LibrarianDashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/circulation', [CirculationController::class, 'index'])
        ->name('circulation.index');
    Route::post('/circulation/lookup-member', [CirculationController::class, 'lookupMember'])
        ->name('circulation.lookupMember');
    Route::post('/circulation/lookup-copy', [CirculationController::class, 'lookupCopy'])
        ->name('circulation.lookupCopy');
    Route::post('/circulation/borrow', [CirculationController::class, 'borrow'])
        ->name('circulation.borrow');
    Route::post('/circulation/return', [CirculationController::class, 'returnCopy'])
        ->name('circulation.return');

    Route::post('/loans/{loan}/approve', [CirculationController::class, 'approve'])
        ->name('loans.approve');
    Route::post('/loans/{loan}/reject', [CirculationController::class, 'reject'])
        ->name('loans.reject');
});
