<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Librarian\FineController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/reports', [ReportController::class, 'index'])->name('admin.reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('admin.reports.export');
});

Route::middleware(['auth', 'role:librarian,admin'])->prefix('librarian')->group(function () {
    Route::get('/fines', [FineController::class, 'index'])->name('librarian.fines.index');
    Route::post('/fines/{fine}/pay', [FineController::class, 'pay'])->name('librarian.fines.pay');
});
