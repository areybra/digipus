<?php

namespace Tests\Feature\Circulation;

use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LoanServiceTest extends TestCase
{
    use RefreshDatabase;

    private LoanService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 09:00:00');
        $this->service = app(LoanService::class);
    }

    private function student(): User
    {
        return User::factory()->student()->create();
    }

    private function staff(): User
    {
        return User::factory()->librarian()->create();
    }

    private function availableCopy(): BookCopy
    {
        return BookCopy::factory()->create();
    }

    private function activeLoanFor(User $student): Loan
    {
        return Loan::factory()->active()->for($student)->for(BookCopy::factory()->borrowed())->create();
    }

    public function test_request_creates_a_pending_loan_and_leaves_the_copy_available(): void
    {
        $student = $this->student();
        $copy = $this->availableCopy();

        $loan = $this->service->request($student, $copy, 'Antar ke kelas');

        $this->assertSame(LoanStatus::Pending, $loan->status);
        $this->assertSame($student->id, $loan->user_id);
        $this->assertSame($copy->id, $loan->book_copy_id);
        $this->assertNotNull($loan->requested_at);
        $this->assertNull($loan->borrowed_at);
        $this->assertNull($loan->due_date);
        $this->assertSame('Antar ke kelas', $loan->notes);
        $this->assertSame(CopyStatus::Available, $copy->fresh()->status);
    }

    public function test_borrow_creates_an_active_loan_with_computed_due_date(): void
    {
        $student = $this->student();
        $staff = $this->staff();
        $copy = $this->availableCopy();

        $loan = $this->service->borrow($student, $copy, $staff);

        $this->assertSame(LoanStatus::Active, $loan->status);
        $this->assertSame('2026-03-10', $loan->borrowed_at->toDateString());
        $this->assertSame('2026-03-17', $loan->due_date->toDateString());
        $this->assertSame($staff->id, $loan->processed_by);
        $this->assertSame(CopyStatus::Borrowed, $copy->fresh()->status);
    }

    public function test_borrow_uses_the_configured_loan_duration(): void
    {
        LibrarySetting::current()->update(['loan_duration_days' => 14]);

        $loan = $this->service->borrow($this->student(), $this->availableCopy(), $this->staff());

        $this->assertSame('2026-03-24', $loan->due_date->toDateString());
    }

    public function test_it_rejects_borrowing_for_an_inactive_student(): void
    {
        $student = User::factory()->student()->inactive()->create();
        $copy = $this->availableCopy();

        try {
            $this->service->borrow($student, $copy, $this->staff());
            $this->fail('Expected a ValidationException for an inactive student.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('tidak aktif', $e->errors()['user_id'][0]);
        }

        $this->assertSame(0, Loan::count());
        $this->assertSame(CopyStatus::Available, $copy->fresh()->status);
    }

    public function test_it_blocks_borrowing_when_the_quota_is_full(): void
    {
        $student = $this->student();
        $this->activeLoanFor($student);
        $this->activeLoanFor($student);

        try {
            $this->service->borrow($student, $this->availableCopy(), $this->staff());
            $this->fail('Expected a ValidationException for a full quota.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Kuota', $e->errors()['user_id'][0]);
        }

        $this->assertSame(2, Loan::count());
    }

    public function test_pending_requests_count_against_the_quota(): void
    {
        $student = $this->student();
        $this->activeLoanFor($student);
        $this->service->request($student, $this->availableCopy());

        $this->expectException(ValidationException::class);

        $this->service->request($student, $this->availableCopy());
    }

    public function test_it_blocks_borrowing_when_the_student_has_an_overdue_loan(): void
    {
        $student = $this->student();
        Loan::factory()->overdue(4)->for($student)->for(BookCopy::factory()->borrowed())->create();

        try {
            $this->service->borrow($student, $this->availableCopy(), $this->staff());
            $this->fail('Expected a ValidationException for an overdue loan.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('terlambat', $e->errors()['user_id'][0]);
        }
    }

    public function test_it_blocks_borrowing_when_the_student_has_an_unpaid_fine(): void
    {
        $student = $this->student();
        $loan = Loan::factory()->returned()->for($student)->for(BookCopy::factory())->create();
        Fine::factory()->for($loan)->create(['user_id' => $student->id, 'is_paid' => false]);

        try {
            $this->service->borrow($student, $this->availableCopy(), $this->staff());
            $this->fail('Expected a ValidationException for an unpaid fine.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('denda', $e->errors()['user_id'][0]);
        }
    }

    public function test_it_blocks_borrowing_an_unavailable_copy(): void
    {
        $student = $this->student();
        $copy = BookCopy::factory()->borrowed()->create();

        try {
            $this->service->borrow($student, $copy, $this->staff());
            $this->fail('Expected a ValidationException for an unavailable copy.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('tidak tersedia', $e->errors()['book_copy_id'][0]);
        }

        $this->assertSame(0, Loan::count());
    }

    public function test_double_borrow_of_the_same_copy_is_rejected_without_a_second_loan(): void
    {
        $copy = $this->availableCopy();

        $this->service->borrow($this->student(), $copy, $this->staff());

        try {
            $this->service->borrow($this->student(), $copy->fresh(), $this->staff());
            $this->fail('Expected the second borrow of the same copy to fail.');
        } catch (ValidationException) {
            // expected
        }

        $this->assertSame(1, Loan::count());
        $this->assertSame(CopyStatus::Borrowed, $copy->fresh()->status);
    }

    public function test_approve_activates_a_pending_loan(): void
    {
        $student = $this->student();
        $staff = $this->staff();
        $copy = $this->availableCopy();
        $loan = $this->service->request($student, $copy);

        $approved = $this->service->approve($loan, $staff);

        $this->assertSame(LoanStatus::Active, $approved->status);
        $this->assertSame('2026-03-10', $approved->borrowed_at->toDateString());
        $this->assertSame('2026-03-17', $approved->due_date->toDateString());
        $this->assertSame($staff->id, $approved->processed_by);
        $this->assertSame(CopyStatus::Borrowed, $copy->fresh()->status);
    }

    public function test_approve_fails_when_the_copy_was_taken_by_another_loan(): void
    {
        $copy = $this->availableCopy();
        $loan = $this->service->request($this->student(), $copy);
        $this->service->borrow($this->student(), $copy->fresh(), $this->staff());

        $this->expectException(ValidationException::class);

        $this->service->approve($loan, $this->staff());
    }

    public function test_reject_marks_the_loan_rejected_and_stores_the_reason(): void
    {
        $staff = $this->staff();
        $loan = $this->service->request($this->student(), $this->availableCopy());

        $rejected = $this->service->reject($loan, $staff, 'Buku sedang diperbaiki');

        $this->assertSame(LoanStatus::Rejected, $rejected->status);
        $this->assertSame('Buku sedang diperbaiki', $rejected->notes);
        $this->assertSame($staff->id, $rejected->processed_by);
        $this->assertSame(CopyStatus::Available, $rejected->bookCopy->fresh()->status);
    }

    public function test_reject_fails_for_a_loan_that_is_not_pending(): void
    {
        $loan = $this->activeLoanFor($this->student());

        $this->expectException(ValidationException::class);

        $this->service->reject($loan, $this->staff());
    }

    public function test_renew_extends_the_due_date_and_counts_the_renewal(): void
    {
        $loan = Loan::factory()->active()->for($this->student())->for(BookCopy::factory()->borrowed())->create([
            'borrowed_at' => now()->subDays(3),
            'due_date' => '2026-03-17',
        ]);

        $renewed = $this->service->renew($loan);

        $this->assertSame(1, $renewed->renewal_count);
        $this->assertSame('2026-03-20', $renewed->due_date->toDateString());
    }

    public function test_renew_is_blocked_once_max_renewals_is_reached(): void
    {
        LibrarySetting::current()->update(['max_renewals' => 1]);
        $loan = Loan::factory()->active()->for($this->student())->for(BookCopy::factory()->borrowed())->create([
            'borrowed_at' => now()->subDays(3),
            'due_date' => '2026-03-17',
            'renewal_count' => 1,
        ]);

        try {
            $this->service->renew($loan);
            $this->fail('Expected renewal to be blocked at max renewals.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('perpanjangan', $e->errors()['loan'][0]);
        }

        $this->assertSame(1, $loan->fresh()->renewal_count);
        $this->assertSame('2026-03-17', $loan->fresh()->due_date->toDateString());
    }

    public function test_renew_is_blocked_for_an_overdue_loan(): void
    {
        $loan = Loan::factory()->active()->for($this->student())->for(BookCopy::factory()->borrowed())->create([
            'borrowed_at' => now()->subDays(10),
            'due_date' => '2026-03-08',
        ]);

        try {
            $this->service->renew($loan);
            $this->fail('Expected renewal to be blocked for an overdue loan.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('jatuh tempo', $e->errors()['loan'][0]);
        }
    }

    public function test_renew_is_blocked_when_another_pending_loan_exists_for_the_copy(): void
    {
        $copy = BookCopy::factory()->borrowed()->create();
        $loan = Loan::factory()->active()->for($this->student())->for($copy)->create([
            'borrowed_at' => now()->subDays(3),
            'due_date' => '2026-03-17',
        ]);
        Loan::factory()->for($this->student())->for($copy)->create();

        $this->expectException(ValidationException::class);

        $this->service->renew($loan);
    }

    public function test_renew_is_blocked_for_a_loan_that_is_not_active(): void
    {
        $loan = Loan::factory()->for($this->student())->for(BookCopy::factory())->create();

        $this->expectException(ValidationException::class);

        $this->service->renew($loan);
    }
}
