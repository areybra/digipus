<?php

namespace Tests\Feature\Circulation;

use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentReturnTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-20 09:00:00');
    }

    private function student(): User
    {
        return User::factory()->student()->create();
    }

    /** An active loan whose due date is still in the future. */
    private function activeLoan(User $student, string $dueDate = '2026-03-27'): Loan
    {
        return Loan::factory()->active()
            ->for($student)
            ->for(BookCopy::factory()->borrowed())
            ->create([
                'borrowed_at' => now()->subDays(2),
                'due_date' => $dueDate,
            ]);
    }

    public function test_student_can_return_a_loan_before_its_due_date(): void
    {
        $student = $this->student();
        $loan = $this->activeLoan($student);
        $copy = $loan->bookCopy;

        $this->actingAs($student)
            ->post('/student/loans/'.$loan->id.'/return')
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $loan->refresh();

        $this->assertSame(LoanStatus::Returned, $loan->status);
        $this->assertNotNull($loan->returned_at);
        $this->assertSame('2026-03-20', $loan->returned_at->toDateString());
        $this->assertSame(CopyStatus::Available, $copy->fresh()->status);
        $this->assertSame(0, Fine::count());
        $this->assertSame(0, $student->activeLoansCount());
    }

    public function test_student_sees_a_return_action_before_the_due_date(): void
    {
        $student = $this->student();
        $loan = $this->activeLoan($student);

        $this->actingAs($student)->get('/student/loans')
            ->assertOk()
            ->assertSee('Kembalikan')
            ->assertSee(url('/student/loans/'.$loan->id.'/return'), false);

        $this->actingAs($student)->get('/student/dashboard')
            ->assertOk()
            ->assertSee(url('/student/loans/'.$loan->id.'/return'), false);
    }

    public function test_student_cannot_return_another_students_loan(): void
    {
        $loan = $this->activeLoan($this->student());

        $this->actingAs($this->student())
            ->post('/student/loans/'.$loan->id.'/return')
            ->assertForbidden();

        $this->assertSame(LoanStatus::Active, $loan->fresh()->status);
    }

    public function test_a_pending_request_cannot_be_returned(): void
    {
        $student = $this->student();
        $loan = Loan::factory()->for($student)->for(BookCopy::factory())->create();

        $this->actingAs($student)
            ->post('/student/loans/'.$loan->id.'/return')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(LoanStatus::Pending, $loan->fresh()->status);
    }

    public function test_a_late_student_return_creates_the_same_fine_as_the_desk(): void
    {
        $student = $this->student();
        $loan = $this->activeLoan($student, '2026-03-17');

        $this->actingAs($student)
            ->post('/student/loans/'.$loan->id.'/return')
            ->assertRedirect()
            ->assertSessionHas('status');

        $fine = Fine::sole();

        $this->assertSame(3, $fine->overdue_days);
        $this->assertSame('3000.00', $fine->amount);
        $this->assertFalse($fine->is_paid);
    }
}
