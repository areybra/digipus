<?php

namespace App\Http\Controllers\Librarian;

use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Models\BookCopy;
use App\Models\Loan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today()->toDateString();

        $pendingLoans = Loan::query()
            ->with(['user', 'bookCopy.book'])
            ->where('status', LoanStatus::Pending->value)
            ->orderBy('requested_at')
            ->get();

        $dueTodayCount = Loan::query()
            ->whereIn('status', [LoanStatus::Active->value, LoanStatus::Overdue->value])
            ->whereDate('due_date', $today)
            ->count();

        $overdueCount = $this->lateLoans()->count();

        $availableCopiesCount = BookCopy::query()
            ->where('status', CopyStatus::Available->value)
            ->count();

        $overdueLoans = $this->lateLoans()
            ->with(['user', 'bookCopy.book'])
            ->orderBy('due_date')
            ->take(10)
            ->get();

        return view('librarian.dashboard', [
            'pendingLoans' => $pendingLoans,
            'pendingCount' => $pendingLoans->count(),
            'dueTodayCount' => $dueTodayCount,
            'overdueCount' => $overdueCount,
            'availableCopiesCount' => $availableCopiesCount,
            'overdueLoans' => $overdueLoans,
        ]);
    }

    /** Loans already flagged overdue plus active loans whose date has passed. */
    private function lateLoans(): Builder
    {
        return Loan::query()->where(function (Builder $query) {
            $query->where('status', LoanStatus::Overdue->value)
                ->orWhere(function (Builder $inner) {
                    $inner->where('status', LoanStatus::Active->value)
                        ->whereDate('due_date', '<', Carbon::today()->toDateString());
                });
        });
    }
}
