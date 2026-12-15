<?php

namespace Tests\Feature\Reports;

use App\Enums\LoanStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_is_forbidden_from_reports(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/admin/reports')->assertForbidden();
    }

    public function test_librarian_is_forbidden_from_reports(): void
    {
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->get('/admin/reports')->assertForbidden();
    }

    public function test_admin_sees_all_report_sections(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/admin/reports');

        $response->assertOk();
        $response->assertViewIs('admin.reports.index');
        $response->assertSee('Buku Paling Sering Dipinjam');
        $response->assertSee('Rekap Keterlambatan per Kelas');
        $response->assertSee('Ringkasan Denda');
        $response->assertSee('Ekspor CSV');
    }

    public function test_reports_default_to_the_last_thirty_days(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/admin/reports');

        $this->assertSame(now()->subDays(29)->toDateString(), $response->viewData('from'));
        $this->assertSame(now()->toDateString(), $response->viewData('to'));
    }

    public function test_most_borrowed_books_are_aggregated_by_count(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $popular = Book::factory()->create(['title' => 'Fisika Dasar']);
        $rare = Book::factory()->create(['title' => 'Sejarah Nusantara']);
        $rejected = Book::factory()->create(['title' => 'Buku Ditolak']);

        $this->loanFor($popular, $student, '2026-01-05 09:00:00');
        $this->loanFor($popular, $student, '2026-01-06 09:00:00');
        $this->loanFor($popular, $student, '2026-01-07 09:00:00');
        $this->loanFor($rare, $student, '2026-01-08 09:00:00');
        $this->loanFor($rejected, $student, '2026-01-09 09:00:00', LoanStatus::Rejected);

        $response = $this->actingAs($admin)
            ->get('/admin/reports?from=2026-01-01&to=2026-01-31');

        $response->assertOk();

        $mostBorrowed = $response->viewData('mostBorrowed');

        $this->assertSame('Fisika Dasar', $mostBorrowed->first()->title);
        $this->assertEquals(3, $mostBorrowed->first()->loans_count);
        $this->assertSame('Sejarah Nusantara', $mostBorrowed->get(1)->title);
        $this->assertEquals(1, $mostBorrowed->get(1)->loans_count);
        $this->assertNull($mostBorrowed->firstWhere('title', 'Buku Ditolak'));
    }

    public function test_date_filter_narrows_reported_loans(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $january = Book::factory()->create(['title' => 'Buku Januari']);
        $february = Book::factory()->create(['title' => 'Buku Februari']);

        $this->loanFor($january, $student, '2026-01-15 10:00:00');
        $this->loanFor($february, $student, '2026-02-15 10:00:00');

        $response = $this->actingAs($admin)
            ->get('/admin/reports?from=2026-01-01&to=2026-01-31');

        $titles = $response->viewData('mostBorrowed')->pluck('title');

        $this->assertTrue($titles->contains('Buku Januari'));
        $this->assertFalse($titles->contains('Buku Februari'));
        $this->assertSame(1, $response->viewData('totals')['loans']);
    }

    public function test_overdue_recap_groups_loans_by_class(): void
    {
        $admin = User::factory()->admin()->create();

        $x1a = User::factory()->student()->create(['class_or_department' => 'X-1']);
        $x1b = User::factory()->student()->create(['class_or_department' => 'X-1']);
        $x2 = User::factory()->student()->create(['class_or_department' => 'X-2']);

        $this->loanFor(Book::factory()->create(), $x1a, '2026-01-05 08:00:00', LoanStatus::Overdue, '2026-01-02');
        $this->loanFor(Book::factory()->create(), $x1b, '2026-01-06 08:00:00', LoanStatus::Overdue, '2026-01-03');
        $this->loanFor(Book::factory()->create(), $x2, '2026-01-07 08:00:00', LoanStatus::Overdue, '2026-01-04');
        $this->loanFor(Book::factory()->create(), $x1a, '2026-01-08 08:00:00', LoanStatus::Active, '2030-01-01');

        $response = $this->actingAs($admin)
            ->get('/admin/reports?from=2026-01-01&to=2026-01-31');

        $rows = $response->viewData('overdueByClass');

        $this->assertEquals(2, $rows->firstWhere('class_name', 'X-1')->total);
        $this->assertEquals(2, $rows->firstWhere('class_name', 'X-1')->students);
        $this->assertEquals(1, $rows->firstWhere('class_name', 'X-2')->total);
    }

    public function test_fines_summary_separates_paid_and_unpaid_totals(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $this->fineAt($student, 3000, false, '2026-01-10 09:00:00');
        $this->fineAt($student, 2000, false, '2026-01-11 09:00:00');
        $this->fineAt($student, 5000, true, '2026-01-12 09:00:00');

        $response = $this->actingAs($admin)
            ->get('/admin/reports?from=2026-01-01&to=2026-01-31');

        $summary = $response->viewData('finesSummary');

        $this->assertSame(2, $summary['unpaid']['count']);
        $this->assertEquals(5000.0, $summary['unpaid']['total']);
        $this->assertSame(1, $summary['paid']['count']);
        $this->assertEquals(5000.0, $summary['paid']['total']);
    }

    public function test_fines_summary_respects_the_date_filter(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $this->fineAt($student, 3000, false, '2026-01-10 09:00:00');
        $this->fineAt($student, 7000, false, '2026-03-10 09:00:00');

        $response = $this->actingAs($admin)
            ->get('/admin/reports?from=2026-01-01&to=2026-01-31');

        $summary = $response->viewData('finesSummary');

        $this->assertSame(1, $summary['unpaid']['count']);
        $this->assertEquals(3000.0, $summary['unpaid']['total']);
    }

    public function test_invalid_date_range_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from('/admin/reports')
            ->get('/admin/reports?from=2026-02-01&to=2026-01-01')
            ->assertRedirect('/admin/reports')
            ->assertSessionHasErrors('to');
    }

    private function loanFor(
        Book $book,
        User $student,
        string $requestedAt,
        LoanStatus $status = LoanStatus::Active,
        ?string $dueDate = null,
    ): Loan {
        $copy = BookCopy::factory()->for($book)->create();

        return Loan::factory()->for($student)->for($copy)->create([
            'status' => $status,
            'requested_at' => $requestedAt,
            'borrowed_at' => $status === LoanStatus::Rejected ? null : $requestedAt,
            'due_date' => $dueDate,
        ]);
    }

    private function fineAt(User $student, float $amount, bool $paid, string $createdAt): Fine
    {
        $fine = Fine::factory()->create([
            'user_id' => $student->id,
            'amount' => $amount,
            'is_paid' => $paid,
            'paid_at' => $paid ? $createdAt : null,
        ]);

        $fine->forceFill(['created_at' => $createdAt])->save();

        return $fine;
    }
}
