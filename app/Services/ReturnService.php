<?php

namespace App\Services;

use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Closes a loan, frees the copy and records the late fee when one is due.
 */
class ReturnService
{
    public function processReturn(Loan $loan, User $actor, bool $finePaid = false): Loan
    {
        return DB::transaction(function () use ($loan, $actor, $finePaid) {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());
            $copy = BookCopy::query()->lockForUpdate()->findOrFail($lockedLoan->book_copy_id);

            if (! in_array($lockedLoan->status, [LoanStatus::Active, LoanStatus::Overdue], true)) {
                throw ValidationException::withMessages([
                    'loan' => 'Pinjaman ini tidak sedang aktif sehingga tidak dapat dikembalikan.',
                ]);
            }

            $settings = LibrarySetting::current();
            $overdueDays = $lockedLoan->daysOverdue();

            if ($overdueDays > 0) {
                Fine::updateOrCreate(
                    ['loan_id' => $lockedLoan->id],
                    [
                        'user_id' => $lockedLoan->user_id,
                        'overdue_days' => $overdueDays,
                        'amount' => round($overdueDays * (float) $settings->fine_per_day, 2),
                        'is_paid' => $finePaid,
                        'paid_at' => $finePaid ? now() : null,
                    ],
                );
            }

            $lockedLoan->status = LoanStatus::Returned;
            $lockedLoan->returned_at = now();
            $lockedLoan->processed_by = $actor->id;
            $lockedLoan->save();

            $copy->status = CopyStatus::Available;
            $copy->save();

            return $lockedLoan;
        });
    }
}
