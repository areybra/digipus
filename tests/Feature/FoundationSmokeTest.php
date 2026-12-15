<?php

namespace Tests\Feature;

use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_domain_models_and_relationships_work(): void
    {
        $student = User::factory()->student()->create();
        $librarian = User::factory()->librarian()->create();

        $this->assertSame(UserRole::Student, $student->role);
        $this->assertTrue($student->isStudent());
        $this->assertTrue($librarian->isStaff());

        $category = Category::factory()->create(['name' => 'Fiksi']);
        $book = Book::factory()->for($category)->create(['title' => 'Buku Uji']);
        $copy = BookCopy::factory()->for($book)->create(['copy_code' => 'BK-UJI-0001']);

        $this->assertSame('fiksi', $category->slug);
        $this->assertSame(1, $book->totalCopiesCount());
        $this->assertSame(1, $book->availableCopiesCount());
        $this->assertSame(CopyStatus::Available, $copy->status);

        $loan = Loan::factory()->active()->for($student)->for($copy)->create([
            'processed_by' => $librarian->id,
        ]);

        $this->assertSame(LoanStatus::Active, $loan->status);
        $this->assertSame(1, $student->activeLoansCount());

        $fine = Fine::factory()->for($loan)->create(['user_id' => $student->id]);

        $this->assertTrue($fine->isUnpaid());
        $this->assertTrue($student->hasUnpaidFines());
    }

    public function test_library_settings_are_created_with_defaults(): void
    {
        $settings = LibrarySetting::current();

        $this->assertSame(2, $settings->max_active_loans);
        $this->assertSame(7, $settings->loan_duration_days);
        $this->assertSame('1000.00', $settings->fine_per_day);
        $this->assertSame($settings->id, LibrarySetting::current()->id);
    }
}
