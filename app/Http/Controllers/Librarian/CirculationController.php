<?php

namespace App\Http\Controllers\Librarian;

use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Circulation\BorrowRequest;
use App\Http\Requests\Circulation\LookupCopyRequest;
use App\Http\Requests\Circulation\LookupMemberRequest;
use App\Http\Requests\Circulation\RejectLoanRequest;
use App\Http\Requests\Circulation\ReturnRequest;
use App\Models\BookCopy;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\User;
use App\Services\LoanService;
use App\Services\ReturnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CirculationController extends Controller
{
    public function __construct(
        private readonly LoanService $loans,
        private readonly ReturnService $returns,
    ) {}

    public function index(): View
    {
        $recentLoans = Loan::query()
            ->with(['user', 'bookCopy.book'])
            ->whereIn('status', [LoanStatus::Active->value, LoanStatus::Overdue->value])
            ->latest('borrowed_at')
            ->take(5)
            ->get();

        return view('librarian.circulation.index', [
            'settings' => LibrarySetting::current(),
            'recentLoans' => $recentLoans,
        ]);
    }

    public function lookupMember(LookupMemberRequest $request): JsonResponse
    {
        $memberCode = trim((string) $request->string('member_code'));

        $student = User::query()->where('member_code', $memberCode)->first();

        if (! $student) {
            return response()->json([
                'found' => false,
                'message' => 'Anggota dengan kode '.$memberCode.' tidak ditemukan.',
            ]);
        }

        $settings = LibrarySetting::current();
        $quotaUsed = $student->activeLoansCount();
        $hasOverdue = $student->hasOverdueLoans();
        $hasUnpaidFines = $student->hasUnpaidFines();
        $unpaidTotal = (float) $student->unpaidFines()->sum('amount');

        $reasons = [];

        if (! $student->is_active) {
            $reasons[] = 'Akun siswa tidak aktif.';
        }

        if ($quotaUsed >= $settings->max_active_loans) {
            $reasons[] = "Kuota pinjam penuh ({$quotaUsed}/{$settings->max_active_loans}).";
        }

        if ($hasOverdue) {
            $reasons[] = 'Masih memiliki buku yang terlambat dikembalikan.';
        }

        if ($hasUnpaidFines) {
            $reasons[] = 'Masih memiliki denda yang belum lunas.';
        }

        $overdueLoans = $student->overdueLoans()
            ->with('bookCopy.book')
            ->get()
            ->map(fn (Loan $loan) => [
                'title' => $loan->bookCopy?->book?->title,
                'copy_code' => $loan->bookCopy?->copy_code,
                'due_date' => $loan->due_date?->toDateString(),
                'days_overdue' => $loan->daysOverdue(),
            ])
            ->all();

        return response()->json([
            'found' => true,
            'name' => $student->name,
            'member_code' => $student->member_code,
            'class_or_department' => $student->class_or_department,
            'is_active' => $student->is_active,
            'quota_used' => $quotaUsed,
            'quota_max' => $settings->max_active_loans,
            'quota_remaining' => max(0, $settings->max_active_loans - $quotaUsed),
            'eligible' => $reasons === [],
            'reasons' => $reasons,
            'has_overdue' => $hasOverdue,
            'has_unpaid_fines' => $hasUnpaidFines,
            'unpaid_fine_total' => $unpaidTotal,
            'overdue_loans' => $overdueLoans,
        ]);
    }

    public function lookupCopy(LookupCopyRequest $request): JsonResponse
    {
        $copyCode = trim((string) $request->string('copy_code'));

        $copy = BookCopy::query()->with('book')->where('copy_code', $copyCode)->first();

        if (! $copy) {
            return response()->json([
                'found' => false,
                'message' => 'Eksemplar dengan kode '.$copyCode.' tidak ditemukan.',
            ]);
        }

        $settings = LibrarySetting::current();

        $loan = $copy->loans()
            ->with('user')
            ->whereIn('status', [LoanStatus::Active->value, LoanStatus::Overdue->value])
            ->latest('borrowed_at')
            ->first();

        $loanData = null;

        if ($loan) {
            $daysOverdue = $loan->daysOverdue();

            $loanData = [
                'borrower' => $loan->user?->name,
                'member_code' => $loan->user?->member_code,
                'borrowed_at' => $loan->borrowed_at?->format('d/m/Y'),
                'due_date' => $loan->due_date?->toDateString(),
                'status' => $loan->status->value,
                'status_label' => $loan->status->label(),
                'days_overdue' => $daysOverdue,
                'overdue_days' => $daysOverdue,
                'fine_estimate' => (int) round($daysOverdue * (float) $settings->fine_per_day),
                'fine_per_day' => (float) $settings->fine_per_day,
            ];
        }

        // A copy with an open loan is never "available" to borrow, even if its
        // stored status has not been synced yet.
        $available = $copy->isAvailable() && $loan === null;

        return response()->json([
            'found' => true,
            'copy_code' => $copy->copy_code,
            'shelf_location' => $copy->shelf_location,
            'title' => $copy->book?->title,
            'author' => $copy->book?->author,
            'status' => $copy->status->value,
            'status_label' => $copy->status->label(),
            'available' => $available,
            'due_date_estimate' => now()->addDays($settings->loan_duration_days)->toDateString(),
            'loan' => $loanData,
        ]);
    }

    public function borrow(BorrowRequest $request): RedirectResponse
    {
        $memberCode = trim((string) $request->string('member_code'));
        $copyCode = trim((string) $request->string('copy_code'));

        $student = User::query()->where('member_code', $memberCode)->first();

        if (! $student) {
            throw ValidationException::withMessages([
                'member_code' => 'Anggota dengan kode '.$memberCode.' tidak ditemukan.',
            ]);
        }

        $copy = BookCopy::query()->with('book')->where('copy_code', $copyCode)->first();

        if (! $copy) {
            throw ValidationException::withMessages([
                'copy_code' => 'Eksemplar dengan kode '.$copyCode.' tidak ditemukan.',
            ]);
        }

        try {
            $loan = $this->loans->borrow($student, $copy, $request->user());
        } catch (ValidationException $exception) {
            $this->rethrowForFields($exception);
        }

        return $this->backToDesk()
            ->with('status', 'Peminjaman tercatat: '.($copy->book?->title ?? $copyCode).' untuk '.$student->name.'. Jatuh tempo '.$loan->due_date->format('d/m/Y').'.');
    }

    public function returnCopy(ReturnRequest $request): RedirectResponse
    {
        $copyCode = trim((string) $request->string('copy_code'));

        $copy = BookCopy::query()->with('book')->where('copy_code', $copyCode)->first();

        if (! $copy) {
            throw ValidationException::withMessages([
                'copy_code' => 'Eksemplar dengan kode '.$copyCode.' tidak ditemukan.',
            ]);
        }

        $loan = $copy->loans()
            ->whereIn('status', [LoanStatus::Active->value, LoanStatus::Overdue->value])
            ->latest('borrowed_at')
            ->first();

        if (! $loan) {
            throw ValidationException::withMessages([
                'copy_code' => 'Tidak ada pinjaman aktif untuk eksemplar '.$copyCode.'.',
            ]);
        }

        try {
            $returned = $this->returns->processReturn($loan, $request->user(), $request->boolean('fine_paid'));
        } catch (ValidationException $exception) {
            $this->rethrowForFields($exception, 'copy_code');
        }

        $message = 'Pengembalian tercatat: '.($copy->book?->title ?? $copyCode).'.';
        $fine = $returned->fine;

        if ($fine) {
            $message .= ' Denda Rp '.number_format((float) $fine->amount, 0, ',', '.')
                .' untuk '.$fine->overdue_days.' hari terlambat'
                .($fine->is_paid ? ' (lunas).' : ' (belum lunas).');
        } else {
            $message .= ' Tidak ada denda.';
        }

        return $this->backToDesk()->with('status', $message);
    }

    public function approve(Request $request, Loan $loan): RedirectResponse
    {
        Gate::authorize('process', $loan);

        $this->loans->approve($loan, $request->user());

        return back()->with('status', 'Peminjaman '.$loan->bookCopy?->book?->title.' disetujui untuk '.$loan->user?->name.'.');
    }

    public function reject(RejectLoanRequest $request, Loan $loan): RedirectResponse
    {
        Gate::authorize('process', $loan);

        $this->loans->reject($loan, $request->user(), $request->validated('reason'));

        return back()->with('status', 'Pengajuan pinjam '.$loan->user?->name.' ditolak.');
    }

    /**
     * Point service-level errors at the field the librarian actually typed in.
     */
    private function rethrowForFields(ValidationException $exception, ?string $copyFallback = null): never
    {
        $errors = $exception->errors();

        if (isset($errors['book_copy_id'])) {
            throw ValidationException::withMessages(['copy_code' => $errors['book_copy_id'][0]]);
        }

        if (isset($errors['user_id'])) {
            throw ValidationException::withMessages(['member_code' => $errors['user_id'][0]]);
        }

        if ($copyFallback !== null) {
            throw ValidationException::withMessages([$copyFallback => collect($errors)->flatten()->first()]);
        }

        throw $exception;
    }

    private function backToDesk(): RedirectResponse
    {
        return redirect()->to(url('/librarian/circulation'));
    }
}
