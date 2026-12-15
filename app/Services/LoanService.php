<?php

namespace App\Services;

use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Models\BookCopy;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Owns the borrowing rules: eligibility, quota, due dates, approvals and renewals.
 */
class LoanService
{
    /** Create a pending request that a librarian still has to approve. */
    public function request(User $student, BookCopy $copy, ?string $notes = null): Loan
    {
        return DB::transaction(function () use ($student, $copy, $notes) {
            [$borrower, $lockedCopy] = $this->lock($student, $copy);

            $this->ensureCanBorrow($borrower, $lockedCopy);

            return Loan::create([
                'user_id' => $borrower->id,
                'book_copy_id' => $lockedCopy->id,
                'status' => LoanStatus::Pending,
                'requested_at' => now(),
                'notes' => $notes,
            ]);
        });
    }

    /** Hand a copy to a student at the desk: the loan is active immediately. */
    public function borrow(User $student, BookCopy $copy, User $staff, ?string $notes = null): Loan
    {
        return DB::transaction(function () use ($student, $copy, $staff, $notes) {
            [$borrower, $lockedCopy] = $this->lock($student, $copy);

            $this->ensureCanBorrow($borrower, $lockedCopy);

            $settings = LibrarySetting::current();

            $loan = Loan::create([
                'user_id' => $borrower->id,
                'book_copy_id' => $lockedCopy->id,
                'processed_by' => $staff->id,
                'status' => LoanStatus::Active,
                'requested_at' => now(),
                'borrowed_at' => now(),
                'due_date' => now()->addDays($settings->loan_duration_days)->toDateString(),
                'notes' => $notes,
            ]);

            $lockedCopy->status = CopyStatus::Borrowed;
            $lockedCopy->save();

            return $loan;
        });
    }

    /** Approve a pending request and start the loan clock. */
    public function approve(Loan $loan, User $staff): Loan
    {
        return DB::transaction(function () use ($loan, $staff) {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());
            $copy = BookCopy::query()->lockForUpdate()->findOrFail($lockedLoan->book_copy_id);

            if ($lockedLoan->status !== LoanStatus::Pending) {
                throw ValidationException::withMessages([
                    'loan' => 'Hanya pengajuan yang menunggu konfirmasi yang dapat disetujui.',
                ]);
            }

            if (! $copy->isAvailable()) {
                throw ValidationException::withMessages([
                    'book_copy_id' => 'Eksemplar buku tidak tersedia untuk dipinjam.',
                ]);
            }

            $settings = LibrarySetting::current();

            $lockedLoan->status = LoanStatus::Active;
            $lockedLoan->processed_by = $staff->id;
            $lockedLoan->borrowed_at = now();
            $lockedLoan->due_date = now()->addDays($settings->loan_duration_days)->toDateString();
            $lockedLoan->save();

            $copy->status = CopyStatus::Borrowed;
            $copy->save();

            return $lockedLoan;
        });
    }

    public function reject(Loan $loan, User $staff, ?string $reason = null): Loan
    {
        return DB::transaction(function () use ($loan, $staff, $reason) {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());

            if ($lockedLoan->status !== LoanStatus::Pending) {
                throw ValidationException::withMessages([
                    'loan' => 'Hanya pengajuan yang menunggu konfirmasi yang dapat ditolak.',
                ]);
            }

            $lockedLoan->status = LoanStatus::Rejected;
            $lockedLoan->processed_by = $staff->id;

            if ($reason !== null) {
                $lockedLoan->notes = $reason;
            }

            $lockedLoan->save();

            return $lockedLoan;
        });
    }

    /** Extend a loan that is still active, on time and below the renewal limit. */
    public function renew(Loan $loan): Loan
    {
        return DB::transaction(function () use ($loan) {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());
            $settings = LibrarySetting::current();

            if ($lockedLoan->status === LoanStatus::Overdue || $lockedLoan->isOverdue()) {
                throw ValidationException::withMessages([
                    'loan' => 'Pinjaman sudah melewati jatuh tempo sehingga tidak dapat diperpanjang.',
                ]);
            }

            if ($lockedLoan->status !== LoanStatus::Active) {
                throw ValidationException::withMessages([
                    'loan' => 'Hanya pinjaman aktif yang dapat diperpanjang.',
                ]);
            }

            if ($lockedLoan->renewal_count >= $settings->max_renewals) {
                throw ValidationException::withMessages([
                    'loan' => 'Batas perpanjangan sudah tercapai.',
                ]);
            }

            $queuedElsewhere = Loan::query()
                ->where('book_copy_id', $lockedLoan->book_copy_id)
                ->where('status', LoanStatus::Pending->value)
                ->whereKeyNot($lockedLoan->getKey())
                ->exists();

            if ($queuedElsewhere) {
                throw ValidationException::withMessages([
                    'loan' => 'Ada permintaan pinjam lain untuk buku ini sehingga perpanjangan ditolak.',
                ]);
            }

            $lockedLoan->due_date = $lockedLoan->due_date->copy()->addDays($settings->renewal_duration_days);
            $lockedLoan->renewal_count++;
            $lockedLoan->save();

            return $lockedLoan;
        });
    }

    /**
     * Reasons a student cannot start a new loan, worded for the UI.
     *
     * @return array<int, array{label: string, message: string}>
     */
    public function blockers(User $student): array
    {
        $blockers = [];

        if (! $student->is_active) {
            $blockers[] = [
                'label' => 'Akun nonaktif',
                'message' => 'Akun Anda dinonaktifkan sehingga peminjaman diblokir. Hubungi pustakawan.',
            ];
        }

        if ($student->hasOverdueLoans()) {
            $blockers[] = [
                'label' => 'Terlambat',
                'message' => 'Ada buku yang terlambat dikembalikan. Kembalikan segera agar dapat meminjam lagi.',
            ];
        }

        if ($student->hasUnpaidFines()) {
            $total = (float) $student->unpaidFines()->sum('amount');

            $blockers[] = [
                'label' => 'Denda belum lunas',
                'message' => 'Anda memiliki denda belum lunas sebesar Rp '.number_format($total, 0, ',', '.').'.',
            ];
        }

        return $blockers;
    }

    /**
     * @return array{0: User, 1: BookCopy}
     */
    private function lock(User $student, BookCopy $copy): array
    {
        $borrower = User::query()->lockForUpdate()->findOrFail($student->getKey());
        $lockedCopy = BookCopy::query()->lockForUpdate()->findOrFail($copy->getKey());

        return [$borrower, $lockedCopy];
    }

    private function ensureCanBorrow(User $borrower, BookCopy $copy): void
    {
        if (! $borrower->is_active) {
            throw ValidationException::withMessages([
                'user_id' => 'Akun siswa tidak aktif sehingga peminjaman tidak dapat diproses.',
            ]);
        }

        $maxLoans = LibrarySetting::current()->max_active_loans;

        if ($borrower->activeLoansCount() >= $maxLoans) {
            throw ValidationException::withMessages([
                'user_id' => "Kuota pinjam siswa sudah penuh (maksimal {$maxLoans} buku).",
            ]);
        }

        if ($borrower->hasOverdueLoans()) {
            throw ValidationException::withMessages([
                'user_id' => 'Siswa masih memiliki buku yang terlambat dikembalikan.',
            ]);
        }

        if ($borrower->hasUnpaidFines()) {
            throw ValidationException::withMessages([
                'user_id' => 'Siswa masih memiliki denda yang belum lunas.',
            ]);
        }

        if (! $copy->isAvailable()) {
            throw ValidationException::withMessages([
                'book_copy_id' => 'Eksemplar buku tidak tersedia untuk dipinjam.',
            ]);
        }
    }
}
