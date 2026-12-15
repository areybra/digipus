<?php

namespace Tests\Feature\Circulation;

use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibrarianCirculationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-20 09:00:00');
    }

    private function staff(): User
    {
        return User::factory()->librarian()->create();
    }

    private function student(array $attributes = []): User
    {
        return User::factory()->student()->create($attributes);
    }

    public function test_dashboard_shows_the_four_metrics_and_the_pending_queue(): void
    {
        $student = $this->student(['name' => 'Rina Wulandari']);
        $pending = Loan::factory()->for($student)->for(BookCopy::factory())->create();

        $this->actingAs($this->staff())->get('/librarian/dashboard')
            ->assertOk()
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Jatuh Tempo Hari Ini')
            ->assertSee('Terlambat')
            ->assertSee('Eksemplar Tersedia')
            ->assertSee('Rina Wulandari')
            ->assertSee('Setujui')
            ->assertSee('Tolak')
            ->assertSee(url('/librarian/loans/'.$pending->id.'/approve'), false);
    }

    public function test_staff_can_approve_a_pending_request(): void
    {
        $staff = $this->staff();
        $loan = Loan::factory()->for($this->student())->for(BookCopy::factory())->create();

        $response = $this->actingAs($staff)->post('/librarian/loans/'.$loan->id.'/approve');

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $loan = $loan->fresh();
        $this->assertSame(LoanStatus::Active, $loan->status);
        $this->assertSame('2026-03-27', $loan->due_date->toDateString());
        $this->assertSame($staff->id, $loan->processed_by);
        $this->assertSame(CopyStatus::Borrowed, $loan->bookCopy->fresh()->status);
    }

    public function test_staff_can_reject_a_pending_request_with_a_reason(): void
    {
        $loan = Loan::factory()->for($this->student())->for(BookCopy::factory())->create();

        $this->actingAs($this->staff())
            ->post('/librarian/loans/'.$loan->id.'/reject', ['reason' => 'Eksemplar rusak'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(LoanStatus::Rejected, $loan->fresh()->status);
        $this->assertSame('Eksemplar rusak', $loan->fresh()->notes);
    }

    public function test_approving_an_already_active_loan_fails_with_a_validation_error(): void
    {
        $loan = Loan::factory()->active()->for($this->student())->for(BookCopy::factory()->borrowed())->create();

        $this->actingAs($this->staff())
            ->post('/librarian/loans/'.$loan->id.'/approve')
            ->assertSessionHasErrors('loan');
    }

    public function test_circulation_screen_renders_both_quick_action_forms(): void
    {
        $this->actingAs($this->staff())->get('/librarian/circulation')
            ->assertOk()
            ->assertSee('Peminjaman Langsung')
            ->assertSee('Pengembalian Cepat')
            ->assertSee('name="member_code"', false)
            ->assertSee('autofocus', false);
    }

    public function test_staff_can_borrow_on_behalf_of_a_student_in_one_request(): void
    {
        $student = $this->student(['member_code' => 'NISN123456']);
        $copy = BookCopy::factory()->create(['copy_code' => 'BK-2026-0001']);

        $response = $this->actingAs($this->staff())->post('/librarian/circulation/borrow', [
            'member_code' => 'NISN123456',
            'copy_code' => 'BK-2026-0001',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $loan = Loan::sole();
        $this->assertSame(LoanStatus::Active, $loan->status);
        $this->assertSame($student->id, $loan->user_id);
        $this->assertSame($copy->id, $loan->book_copy_id);
        $this->assertSame('2026-03-27', $loan->due_date->toDateString());
        $this->assertSame(CopyStatus::Borrowed, $copy->fresh()->status);
    }

    public function test_quick_borrow_is_blocked_for_an_ineligible_student(): void
    {
        $student = $this->student(['member_code' => 'NISN999999', 'is_active' => false]);
        BookCopy::factory()->create(['copy_code' => 'BK-2026-0002']);

        $response = $this->actingAs($this->staff())->post('/librarian/circulation/borrow', [
            'member_code' => $student->member_code,
            'copy_code' => 'BK-2026-0002',
        ]);

        $response->assertSessionHasErrors('member_code');
        $this->assertSame(0, Loan::count());
    }

    public function test_quick_borrow_reports_an_unknown_member_code(): void
    {
        BookCopy::factory()->create(['copy_code' => 'BK-2026-0003']);

        $this->actingAs($this->staff())->post('/librarian/circulation/borrow', [
            'member_code' => 'TIDAK-ADA',
            'copy_code' => 'BK-2026-0003',
        ])->assertSessionHasErrors('member_code');
    }

    public function test_quick_return_closes_the_loan_and_frees_the_copy(): void
    {
        $student = $this->student();
        $copy = BookCopy::factory()->create(['copy_code' => 'BK-2026-0004']);
        $loan = Loan::factory()->active()->for($student)->for($copy)->create([
            'borrowed_at' => now()->subDays(7),
            'due_date' => now()->addDays(2)->toDateString(),
        ]);

        $this->actingAs($this->staff())
            ->post('/librarian/circulation/return', ['copy_code' => 'BK-2026-0004'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(LoanStatus::Returned, $loan->fresh()->status);
        $this->assertSame(CopyStatus::Available, $copy->fresh()->status);
        $this->assertSame(0, Fine::count());
    }

    public function test_quick_return_records_and_settles_a_late_fine(): void
    {
        $copy = BookCopy::factory()->create(['copy_code' => 'BK-2026-0005']);
        $loan = Loan::factory()->active()->for($this->student())->for($copy)->create([
            'borrowed_at' => now()->subDays(14),
            'due_date' => now()->subDays(3)->toDateString(),
        ]);

        $this->actingAs($this->staff())
            ->post('/librarian/circulation/return', ['copy_code' => 'BK-2026-0005', 'fine_paid' => '1'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $fine = Fine::sole();
        $this->assertSame(3, $fine->overdue_days);
        $this->assertSame('3000.00', $fine->amount);
        $this->assertTrue($fine->is_paid);
    }

    public function test_quick_return_reports_a_copy_without_an_active_loan(): void
    {
        BookCopy::factory()->create(['copy_code' => 'BK-2026-0006']);

        $this->actingAs($this->staff())
            ->post('/librarian/circulation/return', ['copy_code' => 'BK-2026-0006'])
            ->assertSessionHasErrors('copy_code');
    }

    public function test_lookup_member_returns_quota_and_eligibility(): void
    {
        $student = $this->student([
            'member_code' => 'NISN654321',
            'name' => 'Bagas Pratama',
            'class_or_department' => 'XI IPA 2',
        ]);
        Loan::factory()->active()->for($student)->for(BookCopy::factory()->borrowed())->create([
            'due_date' => now()->addDays(4)->toDateString(),
        ]);

        $this->actingAs($this->staff())
            ->postJson('/librarian/circulation/lookup-member', ['member_code' => 'NISN654321'])
            ->assertOk()
            ->assertJson([
                'found' => true,
                'name' => 'Bagas Pratama',
                'member_code' => 'NISN654321',
                'class_or_department' => 'XI IPA 2',
                'is_active' => true,
                'quota_used' => 1,
                'quota_max' => 2,
                'quota_remaining' => 1,
                'eligible' => true,
                'has_overdue' => false,
                'has_unpaid_fines' => false,
            ]);
    }

    public function test_lookup_member_explains_why_a_student_is_blocked(): void
    {
        $student = $this->student(['member_code' => 'NISN777777']);
        Loan::factory()->overdue(5)->for($student)->for(BookCopy::factory()->borrowed())->create();

        $response = $this->actingAs($this->staff())
            ->postJson('/librarian/circulation/lookup-member', ['member_code' => 'NISN777777'])
            ->assertOk()
            ->assertJson(['found' => true, 'eligible' => false, 'has_overdue' => true]);

        $this->assertNotEmpty($response->json('reasons'));
    }

    public function test_lookup_member_reports_an_unknown_code(): void
    {
        $this->actingAs($this->staff())
            ->postJson('/librarian/circulation/lookup-member', ['member_code' => 'NOPE'])
            ->assertOk()
            ->assertJson(['found' => false]);
    }

    public function test_lookup_copy_describes_an_available_copy_and_due_date_estimate(): void
    {
        $book = Book::factory()->create(['title' => 'Sapiens']);
        BookCopy::factory()->for($book)->create([
            'copy_code' => 'BK-2026-0010',
            'shelf_location' => 'Rak B-02',
        ]);

        $this->actingAs($this->staff())
            ->postJson('/librarian/circulation/lookup-copy', ['copy_code' => 'BK-2026-0010'])
            ->assertOk()
            ->assertJson([
                'found' => true,
                'available' => true,
                'title' => 'Sapiens',
                'copy_code' => 'BK-2026-0010',
                'shelf_location' => 'Rak B-02',
                'due_date_estimate' => '2026-03-27',
                'loan' => null,
            ]);
    }

    public function test_lookup_copy_describes_the_current_borrower_and_fine_estimate(): void
    {
        $student = $this->student(['name' => 'Dewi Lestari', 'member_code' => 'NISN111222']);
        $copy = BookCopy::factory()->create(['copy_code' => 'BK-2026-0011']);
        Loan::factory()->active()->for($student)->for($copy)->create([
            'borrowed_at' => now()->subDays(10),
            'due_date' => now()->subDays(3)->toDateString(),
        ]);

        $this->actingAs($this->staff())
            ->postJson('/librarian/circulation/lookup-copy', ['copy_code' => 'BK-2026-0011'])
            ->assertOk()
            ->assertJson([
                'found' => true,
                'available' => false,
                'loan' => [
                    'borrower' => 'Dewi Lestari',
                    'member_code' => 'NISN111222',
                    'overdue_days' => 3,
                    'fine_estimate' => 3000,
                ],
            ]);
    }

    public function test_lookup_copy_reports_an_unknown_code(): void
    {
        $this->actingAs($this->staff())
            ->postJson('/librarian/circulation/lookup-copy', ['copy_code' => 'NOPE'])
            ->assertOk()
            ->assertJson(['found' => false]);
    }

    public function test_lookup_endpoints_validate_their_input(): void
    {
        $this->actingAs($this->staff())
            ->postJson('/librarian/circulation/lookup-member', [])
            ->assertStatus(422);

        $this->actingAs($this->staff())
            ->postJson('/librarian/circulation/lookup-copy', [])
            ->assertStatus(422);
    }
}
