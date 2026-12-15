<?php

namespace App\Http\Controllers\Student;

use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Circulation\StoreLoanRequest;
use App\Models\BookCopy;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Services\LoanService;
use App\Services\ReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function __construct(private readonly LoanService $loans) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $settings = LibrarySetting::current();

        $currentLoans = $user->loans()
            ->with(['bookCopy.book', 'fine'])
            ->whereIn('status', [LoanStatus::Active->value, LoanStatus::Overdue->value])
            ->orderBy('due_date')
            ->get();

        $pendingLoans = $user->loans()
            ->with('bookCopy.book')
            ->where('status', LoanStatus::Pending->value)
            ->latest('requested_at')
            ->get();

        $availableCopies = BookCopy::query()
            ->with('book')
            ->where('status', CopyStatus::Available->value)
            ->whereHas('book')
            ->orderBy('copy_code')
            ->take(12)
            ->get();

        $quotaUsed = $user->activeLoansCount();
        $quotaMax = $settings->max_active_loans;
        $blockers = $this->loans->blockers($user);

        $blockedReason = $blockers[0]['message']
            ?? ($quotaUsed >= $quotaMax
                ? "Kuota pinjam Anda sudah penuh (maksimal {$quotaMax} buku)."
                : null);

        return view('student.loans.index', [
            'settings' => $settings,
            'currentLoans' => $currentLoans,
            'pendingLoans' => $pendingLoans,
            'availableCopies' => $availableCopies,
            'quotaUsed' => $quotaUsed,
            'quotaMax' => $quotaMax,
            'blockers' => $blockers,
            'blockedReason' => $blockedReason,
        ]);
    }

    public function store(StoreLoanRequest $request): RedirectResponse
    {
        $copy = BookCopy::query()->with('book')->findOrFail($request->integer('book_copy_id'));

        try {
            $this->loans->request($request->user(), $copy);
        } catch (ValidationException $exception) {
            // The student form only exposes the copy field, so surface every
            // business-rule rejection against it.
            $message = collect($exception->errors())->flatten()->first()
                ?? 'Peminjaman tidak dapat diproses.';

            throw ValidationException::withMessages(['book_copy_id' => $message]);
        }

        return redirect()
            ->route('student.loans.index')
            ->with('status', 'Pengajuan peminjaman "'.($copy->book?->title ?? $copy->copy_code).'" dikirim. Menunggu verifikasi pustakawan.');
    }

    public function renew(Request $request, Loan $loan): RedirectResponse
    {
        Gate::authorize('renew', $loan);

        $this->loans->renew($loan);

        return back()->with('status', 'Perpanjangan berhasil. Jatuh tempo baru: '.$loan->refresh()->due_date->format('d/m/Y').'.');
    }

    /**
     * Students may return a book early; the loan is closed and the copy freed
     * without waiting for the due date. Late returns create the regular fine.
     */
    public function returnCopy(Request $request, Loan $loan, ReturnService $returns): RedirectResponse
    {
        Gate::authorize('return', $loan);

        try {
            $returned = $returns->processReturn($loan, $request->user());
        } catch (ValidationException $exception) {
            return back()->with('error', collect($exception->errors())->flatten()->first());
        }

        $label = $loan->bookCopy?->book?->title ?? $loan->bookCopy?->copy_code ?? 'Buku';
        $message = 'Pengembalian "'.$label.'" tercatat.';
        $fine = $returned->fine;

        if ($fine) {
            $message .= ' Denda Rp '.number_format((float) $fine->amount, 0, ',', '.')
                .' untuk '.$fine->overdue_days.' hari terlambat (belum lunas).';
        } else {
            $message .= ' Tidak ada denda.';
        }

        return back()->with('status', $message);
    }

    public function history(Request $request): View
    {
        $user = $request->user();

        $loans = $user->loans()
            ->with(['bookCopy.book', 'fine'])
            ->whereIn('status', [LoanStatus::Returned->value, LoanStatus::Rejected->value])
            ->orderByDesc('requested_at')
            ->simplePaginate(20);

        return view('student.history', [
            'loans' => $loans,
            'unpaidFineTotal' => (float) $user->unpaidFines()->sum('amount'),
        ]);
    }
}
