<?php

namespace App\Http\Controllers\Student;

use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly LoanService $loans) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $settings = LibrarySetting::current();

        $activeLoans = $user->loans()
            ->with(['bookCopy.book', 'fine'])
            ->whereIn('status', [LoanStatus::Active->value, LoanStatus::Overdue->value])
            ->orderBy('due_date')
            ->get();

        $pendingLoans = $user->loans()
            ->with('bookCopy.book')
            ->where('status', LoanStatus::Pending->value)
            ->latest('requested_at')
            ->get();

        $quotaUsed = $user->activeLoansCount();
        $quotaMax = $settings->max_active_loans;

        $blockers = $this->loans->blockers($user);

        $quotaTone = match (true) {
            $blockers !== [] => 'rose',
            $quotaUsed >= $quotaMax => 'amber',
            default => 'emerald',
        };

        $dueSoonLoans = $activeLoans->filter(
            fn (Loan $loan) => $loan->status === LoanStatus::Active
                && ! $loan->isOverdue()
                && $loan->daysUntilDue() <= 1
        );

        $availableCount = ['copies as available_copies_count' => fn ($query) => $query->where('status', CopyStatus::Available->value)];

        $latestBooks = Book::query()
            ->with('category')
            ->withCount($availableCount)
            ->latest()
            ->take(4)
            ->get();

        $recommendedBooks = Book::query()
            ->with('category')
            ->withCount($availableCount)
            ->whereHas('availableCopies')
            ->whereNotIn('id', $latestBooks->pluck('id'))
            ->orderByDesc('available_copies_count')
            ->take(4)
            ->get();

        return view('student.dashboard', [
            'user' => $user,
            'settings' => $settings,
            'activeLoans' => $activeLoans,
            'pendingLoans' => $pendingLoans,
            'quotaUsed' => $quotaUsed,
            'quotaMax' => $quotaMax,
            'quotaTone' => $quotaTone,
            'blockers' => $blockers,
            'dueSoonLoans' => $dueSoonLoans,
            'latestBooks' => $latestBooks,
            'recommendedBooks' => $recommendedBooks,
        ]);
    }
}
