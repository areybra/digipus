<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportRequest;
use App\Models\Book;
use App\Models\Fine;
use App\Models\Loan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(ReportRequest $request): View
    {
        [$from, $to] = $request->dateRange();

        $mostBorrowed = $this->mostBorrowedBooks($from, $to);
        $overdueByClass = $this->overdueRecapByClass($from, $to);
        $finesSummary = $this->finesSummary($from, $to);

        $totals = [
            'loans' => Loan::query()->whereBetween('requested_at', [$from, $to])->count(),
            'overdue' => Loan::query()->whereBetween('requested_at', [$from, $to])
                ->where($this->overdueConstraint())
                ->count(),
        ];

        return view('admin.reports.index', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'mostBorrowed' => $mostBorrowed,
            'overdueByClass' => $overdueByClass,
            'finesSummary' => $finesSummary,
            'totals' => $totals,
        ]);
    }

    public function export(ReportRequest $request): StreamedResponse
    {
        [$from, $to] = $request->dateRange();
        $type = $request->type();

        [$filename, $headings, $rows] = match ($type) {
            'fines' => [
                $this->exportName('denda', $from, $to),
                ['Anggota', 'NISN', 'Kelas', 'Judul Buku', 'Hari Terlambat', 'Jumlah Denda', 'Status Pembayaran', 'Tanggal Bayar'],
                $this->fineRows($from, $to),
            ],
            'overdue' => [
                $this->exportName('keterlambatan', $from, $to),
                ['Anggota', 'NISN', 'Kelas', 'Judul Buku', 'Kode Eksemplar', 'Jatuh Tempo', 'Hari Terlambat'],
                $this->overdueRows($from, $to),
            ],
            default => [
                $this->exportName('pinjaman', $from, $to),
                ['Anggota', 'NISN', 'Kelas', 'Judul Buku', 'Kode Eksemplar', 'Tanggal Pinjam', 'Jatuh Tempo', 'Tanggal Kembali', 'Status'],
                $this->loanRows($from, $to),
            ],
        };

        return response()->streamDownload(function () use ($headings, $rows): void {
            $handle = fopen('php://output', 'w');

            $this->writeCsvRow($handle, $headings);

            foreach ($rows as $row) {
                $this->writeCsvRow($handle, $row);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return Collection<int, Book> */
    private function mostBorrowedBooks(Carbon $from, Carbon $to): Collection
    {
        return Book::query()
            ->select(['books.id', 'books.title'])
            ->selectRaw('COUNT(loans.id) as loans_count')
            ->join('book_copies', 'book_copies.book_id', '=', 'books.id')
            ->join('loans', 'loans.book_copy_id', '=', 'book_copies.id')
            ->whereBetween('loans.requested_at', [$from, $to])
            ->where('loans.status', '!=', LoanStatus::Rejected->value)
            ->groupBy('books.id', 'books.title')
            ->orderByDesc('loans_count')
            ->orderBy('books.title')
            ->limit(10)
            ->get();
    }

    /** @return Collection<int, Loan> */
    private function overdueRecapByClass(Carbon $from, Carbon $to): Collection
    {
        return Loan::query()
            ->join('users', 'users.id', '=', 'loans.user_id')
            ->whereBetween('loans.requested_at', [$from, $to])
            ->where($this->overdueConstraint())
            ->selectRaw("COALESCE(NULLIF(users.class_or_department, ''), 'Tanpa Kelas') as class_name")
            ->selectRaw('COUNT(loans.id) as total')
            ->selectRaw('COUNT(DISTINCT loans.user_id) as students')
            ->groupBy('users.class_or_department')
            ->orderByDesc('total')
            ->orderBy('class_name')
            ->get();
    }

    /**
     * @return array{paid: array{count: int, total: float}, unpaid: array{count: int, total: float}}
     */
    private function finesSummary(Carbon $from, Carbon $to): array
    {
        $rows = Fine::query()
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('is_paid, COUNT(*) as total_count, COALESCE(SUM(amount), 0) as total_amount')
            ->groupBy('is_paid')
            ->get();

        $summary = [
            'paid' => ['count' => 0, 'total' => 0.0],
            'unpaid' => ['count' => 0, 'total' => 0.0],
        ];

        foreach ($rows as $row) {
            $key = $row->is_paid ? 'paid' : 'unpaid';

            $summary[$key] = [
                'count' => (int) $row->total_count,
                'total' => (float) $row->total_amount,
            ];
        }

        return $summary;
    }

    /** @return SupportCollection<int, array<int, mixed>> */
    private function loanRows(Carbon $from, Carbon $to): SupportCollection
    {
        return Loan::query()
            ->with([
                'user:id,name,member_code,class_or_department',
                'bookCopy:id,book_id,copy_code',
                'bookCopy.book:id,title',
            ])
            ->whereBetween('requested_at', [$from, $to])
            ->orderBy('requested_at')
            ->orderBy('id')
            ->get()
            ->map(fn (Loan $loan): array => [
                $loan->user?->name ?? '-',
                $loan->user?->member_code ?? '-',
                $loan->user?->class_or_department ?? '-',
                $loan->bookCopy?->book?->title ?? '-',
                $loan->bookCopy?->copy_code ?? '-',
                $loan->borrowed_at?->format('Y-m-d') ?? '-',
                $loan->due_date?->format('Y-m-d') ?? '-',
                $loan->returned_at?->format('Y-m-d') ?? '-',
                $loan->status->label(),
            ]);
    }

    /** @return SupportCollection<int, array<int, mixed>> */
    private function fineRows(Carbon $from, Carbon $to): SupportCollection
    {
        return Fine::query()
            ->with([
                'user:id,name,member_code,class_or_department',
                'loan:id,book_copy_id',
                'loan.bookCopy:id,book_id',
                'loan.bookCopy.book:id,title',
            ])
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn (Fine $fine): array => [
                $fine->user?->name ?? '-',
                $fine->user?->member_code ?? '-',
                $fine->user?->class_or_department ?? '-',
                $fine->loan?->bookCopy?->book?->title ?? '-',
                $fine->overdue_days,
                $fine->amount,
                $fine->is_paid ? 'Lunas' : 'Belum Lunas',
                $fine->paid_at?->format('Y-m-d H:i') ?? '-',
            ]);
    }

    /** @return SupportCollection<int, array<int, mixed>> */
    private function overdueRows(Carbon $from, Carbon $to): SupportCollection
    {
        return Loan::query()
            ->with([
                'user:id,name,member_code,class_or_department',
                'bookCopy:id,book_id,copy_code',
                'bookCopy.book:id,title',
            ])
            ->whereBetween('requested_at', [$from, $to])
            ->where($this->overdueConstraint())
            ->orderBy('due_date')
            ->orderBy('id')
            ->get()
            ->map(fn (Loan $loan): array => [
                $loan->user?->name ?? '-',
                $loan->user?->member_code ?? '-',
                $loan->user?->class_or_department ?? '-',
                $loan->bookCopy?->book?->title ?? '-',
                $loan->bookCopy?->copy_code ?? '-',
                $loan->due_date?->format('Y-m-d') ?? '-',
                $loan->daysOverdue(),
            ]);
    }

    private function exportName(string $slug, Carbon $from, Carbon $to): string
    {
        return sprintf('laporan-%s-%s_%s.csv', $slug, $from->toDateString(), $to->toDateString());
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

    /** Neutralise spreadsheet formula injection in exported cells. */
    private function csvCell(mixed $value): string
    {
        $value = (string) $value;

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * Write a CSV row with RFC 4180 quoting, leaving plain headings unquoted.
     *
     * @param  resource  $handle
     * @param  array<int, mixed>  $row
     */
    private function writeCsvRow($handle, array $row): void
    {
        $cells = array_map(function (mixed $cell): string {
            $cell = $this->csvCell($cell);

            if (strpbrk($cell, ",\"\n\r") !== false) {
                return '"'.str_replace('"', '""', $cell).'"';
            }

            return $cell;
        }, $row);

        fwrite($handle, implode(',', $cells)."\n");
    }
}
