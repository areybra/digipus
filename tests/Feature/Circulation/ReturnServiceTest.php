<?php

namespace Tests\Feature\Circulation;

use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\User;
use App\Services\ReturnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReturnServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReturnService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-20 10:00:00');
        $this->service = app(ReturnService::class);
    }

    private function staff(): User
    {
        return User::factory()->librarian()->create();
    }

    private function activeLoan(string $dueDate, array $attributes = []): Loan
    {
        return Loan::factory()->active()
            ->for(User::factory()->student())
            ->for(BookCopy::factory()->borrowed())
            ->create(array_merge([
                'borrowed_at' => now()->subDays(5),
                'due_date' => $dueDate,
            ], $attributes));
    }

    public function test_an_on_time_return_creates_no_fine(): void
    {
        $loan = $this->activeLoan('2026-03-22');
        $copy = $loan->bookCopy;

        $returned = $this->service->processReturn($loan, $this->staff());

        $this->assertSame(LoanStatus::Returned, $returned->status);
        $this->assertSame('2026-03-20', $returned->returned_at->toDateString());
        $this->assertSame(CopyStatus::Available, $copy->fresh()->status);
        $this->assertSame(0, Fine::count());
    }

    public function test_a_return_on_the_due_date_creates_no_fine(): void
    {
        $loan = $this->activeLoan('2026-03-20');

        $this->service->processReturn($loan, $this->staff());

        $this->assertSame(0, Fine::count());
    }

    public function test_a_late_return_creates_exactly_one_fine_of_days_times_rate(): void
    {
        LibrarySetting::current()->update(['fine_per_day' => 1000]);
        $loan = $this->activeLoan('2026-03-17');
        $staff = $this->staff();

        $this->service->processReturn($loan, $staff);

        $fine = Fine::sole();
        $this->assertSame($loan->id, $fine->loan_id);
        $this->assertSame($loan->user_id, $fine->user_id);
        $this->assertSame(3, $fine->overdue_days);
        $this->assertSame('3000.00', $fine->amount);
        $this->assertFalse($fine->is_paid);
        $this->assertNull($fine->paid_at);
    }

    public function test_a_late_return_honours_an_already_paid_fine(): void
    {
        $loan = $this->activeLoan('2026-03-15');
        $staff = $this->staff();

        $this->service->processReturn($loan, $staff, finePaid: true);

        $fine = Fine::sole();
        $this->assertSame(5, $fine->overdue_days);
        $this->assertSame('5000.00', $fine->amount);
        $this->assertTrue($fine->is_paid);
        $this->assertNotNull($fine->paid_at);
    }

    public function test_a_loan_cannot_be_returned_twice(): void
    {
        $loan = $this->activeLoan('2026-03-17');
        $staff = $this->staff();

        $this->service->processReturn($loan, $staff);

        try {
            $this->service->processReturn($loan->fresh(), $staff);
            $this->fail('Expected a second return of the same loan to fail.');
        } catch (ValidationException) {
            // expected
        }

        $this->assertSame(1, Fine::count());
    }

    public function test_a_pending_request_cannot_be_returned(): void
    {
        $loan = Loan::factory()->for(User::factory()->student())->for(BookCopy::factory())->create();

        $this->expectException(ValidationException::class);

        $this->service->processReturn($loan, $this->staff());
    }
}
