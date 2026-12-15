<?php

namespace Tests\Feature\Circulation;

use App\Enums\LoanStatus;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckOverdueLoansTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-20 08:00:00');
    }

    private function loanWithDueDate(string $dueDate, LoanStatus $status = LoanStatus::Active): Loan
    {
        return Loan::factory()->active()
            ->for(User::factory()->student())
            ->for(BookCopy::factory()->borrowed())
            ->create([
                'status' => $status,
                'borrowed_at' => now()->subDays(10),
                'due_date' => $dueDate,
            ]);
    }

    public function test_it_marks_past_due_active_loans_as_overdue(): void
    {
        $late = $this->loanWithDueDate('2026-03-19');

        $this->artisan('loans:check-overdue')->assertSuccessful();

        $this->assertSame(LoanStatus::Overdue, $late->fresh()->status);
    }

    public function test_it_leaves_loans_due_today_or_later_active(): void
    {
        $dueToday = $this->loanWithDueDate('2026-03-20');
        $dueLater = $this->loanWithDueDate('2026-03-27');

        $this->artisan('loans:check-overdue')->assertSuccessful();

        $this->assertSame(LoanStatus::Active, $dueToday->fresh()->status);
        $this->assertSame(LoanStatus::Active, $dueLater->fresh()->status);
    }

    public function test_it_does_not_touch_returned_pending_or_rejected_loans(): void
    {
        $returned = $this->loanWithDueDate('2026-03-01', LoanStatus::Returned);
        $pending = $this->loanWithDueDate('2026-03-01', LoanStatus::Pending);
        $rejected = $this->loanWithDueDate('2026-03-01', LoanStatus::Rejected);

        $this->artisan('loans:check-overdue')->assertSuccessful();

        $this->assertSame(LoanStatus::Returned, $returned->fresh()->status);
        $this->assertSame(LoanStatus::Pending, $pending->fresh()->status);
        $this->assertSame(LoanStatus::Rejected, $rejected->fresh()->status);
    }

    public function test_the_command_is_scheduled_daily(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains((string) $event->command, 'loans:check-overdue'));

        $this->assertCount(1, $events);
        $this->assertSame('0 0 * * *', $events->first()->expression);
    }
}
