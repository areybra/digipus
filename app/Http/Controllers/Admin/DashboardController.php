<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Models\Fine;
use App\Models\Loan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $overdue = Loan::query()->where($this->overdueConstraint());

        $stats = [
            'total_loans' => Loan::query()->count(),
            'active_loans' => Loan::query()->open()->count(),
            'overdue_loans' => $overdue->count(),
            'unpaid_fines_count' => Fine::query()->where('is_paid', false)->count(),
            'unpaid_fines_total' => (float) Fine::query()->where('is_paid', false)->sum('amount'),
        ];

        $recentLoans = Loan::query()
            ->with([
                'user:id,name,member_code',
                'bookCopy:id,book_id,copy_code',
                'bookCopy.book:id,title',
            ])
            ->latest('requested_at')
            ->latest('id')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentLoans'));
    }

    /** Loans flagged overdue, including open loans already past their due date. */
    private function overdueConstraint(): \Closure
    {
        return function (Builder $query): void {
            $query->where('status', LoanStatus::Overdue->value)
                ->orWhere(function (Builder $open): void {
                    $open->whereIn('status', LoanStatus::openValues())
                        ->whereNotNull('due_date')
                        ->whereDate('due_date', '<', now()->toDateString());
                });
        };
    }
}
