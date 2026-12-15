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

class StudentCirculationTest extends TestCase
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

    public function test_dashboard_shows_the_quota_banner_and_active_loans(): void
    {
        $student = $this->student();
        $book = Book::factory()->create(['title' => 'Laskar Pelangi']);
        $copy = BookCopy::factory()->for($book)->borrowed()->create();
        $loan = Loan::factory()->active()->for($student)->for($copy)->create([
            'borrowed_at' => now()->subDays(3),
            'due_date' => now()->addDays(4)->toDateString(),
        ]);

        $response = $this->actingAs($student)->get('/student/dashboard');

        $response->assertOk()
            ->assertSee('Kuota pinjam')
            ->assertSee('1 / 2 buku')
            ->assertSee('Laskar Pelangi')
            ->assertSee('Sisa 4 hari')
            ->assertSee(url('/student/loans/'.$loan->id.'/renew'), false);
    }

    public function test_dashboard_blocks_renewal_when_the_renewal_limit_is_reached(): void
    {
        $student = $this->student();
        $loan = Loan::factory()->active()->for($student)->for(BookCopy::factory()->borrowed())->create([
            'borrowed_at' => now()->subDays(3),
            'due_date' => now()->addDays(4)->toDateString(),
            'renewal_count' => 1,
        ]);

        $response = $this->actingAs($student)->get('/student/dashboard');

        $response->assertOk()
            ->assertSee('Batas perpanjangan')
            ->assertDontSee(url('/student/loans/'.$loan->id.'/renew'), false);
    }

    public function test_dashboard_warns_about_overdue_loans(): void
    {
        $student = $this->student();
        Loan::factory()->overdue(3)->for($student)->for(BookCopy::factory()->borrowed())->create();

        $this->actingAs($student)->get('/student/dashboard')
            ->assertOk()
            ->assertSee('terlambat', false);
    }

    public function test_dashboard_warns_about_unpaid_fines(): void
    {
        $student = $this->student();
        $loan = Loan::factory()->returned()->for($student)->for(BookCopy::factory())->create();
        Fine::factory()->for($loan)->create(['user_id' => $student->id, 'is_paid' => false, 'amount' => 3000]);

        $this->actingAs($student)->get('/student/dashboard')
            ->assertOk()
            ->assertSee('denda', false)
            ->assertSee('3.000');
    }

    public function test_student_loans_page_lists_open_loans(): void
    {
        $student = $this->student();
        $book = Book::factory()->create(['title' => 'Bumi Manusia']);
        Loan::factory()->active()->for($student)->for(BookCopy::factory()->for($book)->borrowed())->create();

        $this->actingAs($student)->get('/student/loans')
            ->assertOk()
            ->assertSee('Bumi Manusia')
            ->assertSee('Dipinjam');
    }

    public function test_student_can_request_a_loan(): void
    {
        $student = $this->student();
        $copy = BookCopy::factory()->create();

        $response = $this->actingAs($student)->post('/student/loans', [
            'book_copy_id' => $copy->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $loan = Loan::sole();
        $this->assertSame(LoanStatus::Pending, $loan->status);
        $this->assertSame($student->id, $loan->user_id);
        $this->assertSame($copy->id, $loan->book_copy_id);
    }

    public function test_student_request_is_rejected_when_the_quota_is_full(): void
    {
        $student = $this->student();
        Loan::factory()->active()->for($student)->for(BookCopy::factory()->borrowed())->create();
        Loan::factory()->active()->for($student)->for(BookCopy::factory()->borrowed())->create();
        $copy = BookCopy::factory()->create();

        $response = $this->actingAs($student)->post('/student/loans', ['book_copy_id' => $copy->id]);

        $response->assertSessionHasErrors('book_copy_id');
        $this->assertStringContainsString('Kuota', $response->getSession()->get('errors')->first('book_copy_id'));
        $this->assertSame(2, Loan::count());
    }

    public function test_student_request_is_rejected_for_an_unavailable_copy(): void
    {
        $student = $this->student();
        $copy = BookCopy::factory()->borrowed()->create();

        $response = $this->actingAs($student)->post('/student/loans', ['book_copy_id' => $copy->id]);

        $response->assertSessionHasErrors('book_copy_id');
    }

    public function test_student_can_renew_an_active_loan(): void
    {
        $student = $this->student();
        $loan = Loan::factory()->active()->for($student)->for(BookCopy::factory()->borrowed())->create([
            'borrowed_at' => now()->subDays(3),
            'due_date' => now()->addDays(4)->toDateString(),
        ]);

        $response = $this->actingAs($student)->post('/student/loans/'.$loan->id.'/renew');

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertSame(1, $loan->fresh()->renewal_count);
        $this->assertSame('2026-03-27', $loan->fresh()->due_date->toDateString());
    }

    public function test_a_student_cannot_renew_another_students_loan(): void
    {
        $loan = Loan::factory()->active()->for($this->student())->for(BookCopy::factory()->borrowed())->create([
            'due_date' => now()->addDays(4)->toDateString(),
        ]);

        $this->actingAs($this->student())
            ->post('/student/loans/'.$loan->id.'/renew')
            ->assertForbidden();

        $this->assertSame(0, $loan->fresh()->renewal_count);
    }

    public function test_history_shows_returned_loans_and_fine_status(): void
    {
        $student = $this->student();
        $book = Book::factory()->create(['title' => 'Pulang']);
        $loan = Loan::factory()->returned()->for($student)
            ->for(BookCopy::factory()->for($book)->create())
            ->create(['returned_at' => now()->subDay()]);
        Fine::factory()->for($loan)->create(['user_id' => $student->id, 'is_paid' => false, 'amount' => 2000]);

        $this->actingAs($student)->get('/student/history')
            ->assertOk()
            ->assertSee('Pulang')
            ->assertSee('Belum Lunas');
    }

    public function test_history_shows_paid_fines_as_lunas(): void
    {
        $student = $this->student();
        $loan = Loan::factory()->returned()->for($student)->for(BookCopy::factory()->create())->create();
        Fine::factory()->for($loan)->paid()->create(['user_id' => $student->id]);

        $this->actingAs($student)->get('/student/history')
            ->assertOk()
            ->assertSee('Lunas');
    }

    public function test_student_cannot_open_librarian_pages(): void
    {
        $this->actingAs($this->student())->get('/librarian/dashboard')->assertForbidden();
        $this->actingAs($this->student())->get('/librarian/circulation')->assertForbidden();
    }
}
