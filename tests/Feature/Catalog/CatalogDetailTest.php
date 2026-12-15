<?php

namespace Tests\Feature\Catalog;

use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $book = Book::factory()->create();

        $this->get('/student/catalog/'.$book->id)->assertRedirect('/login');
    }

    public function test_detail_page_shows_metadata_and_copies(): void
    {
        $category = Category::factory()->create(['name' => 'Fiksi']);
        $book = Book::factory()->for($category)->create([
            'title' => 'Bumi Manusia',
            'author' => 'Pramoedya Ananta Toer',
            'publisher' => 'Hasta Mitra',
            'publication_year' => 1980,
            'isbn' => '9789799731234',
            'synopsis' => 'Perjalanan Minke di masa kolonial.',
        ]);
        BookCopy::factory()->for($book)->create([
            'copy_code' => 'BK-2026-0001',
            'shelf_location' => 'Rak A-02',
        ]);

        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/student/catalog/'.$book->id)
            ->assertOk()
            ->assertViewIs('student.catalog.show')
            ->assertSee('Bumi Manusia')
            ->assertSee('Pramoedya Ananta Toer')
            ->assertSee('Hasta Mitra')
            ->assertSee('9789799731234')
            ->assertSee('Perjalanan Minke di masa kolonial.')
            ->assertSee('BK-2026-0001')
            ->assertSee('Rak A-02');
    }

    public function test_ebook_button_appears_only_when_an_ebook_exists(): void
    {
        $withEbook = Book::factory()->withEbook()->create(['title' => 'Buku Digital']);
        $withoutEbook = Book::factory()->create(['title' => 'Buku Cetak']);
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/student/catalog/'.$withEbook->id)
            ->assertOk()
            ->assertSee('Baca E-Book')
            ->assertSee('/student/catalog/'.$withEbook->id.'/ebook', false);

        $this->actingAs($student)->get('/student/catalog/'.$withoutEbook->id)
            ->assertOk()
            ->assertDontSee('Baca E-Book');
    }

    public function test_borrow_form_targets_the_first_available_copy(): void
    {
        $book = Book::factory()->create();
        $borrowed = BookCopy::factory()->for($book)->borrowed()->create(['copy_code' => 'BK-A']);
        $available = BookCopy::factory()->for($book)->create(['copy_code' => 'BK-B']);

        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/student/catalog/'.$book->id)
            ->assertOk()
            ->assertSee('Ajukan Pinjam')
            ->assertSee('name="book_copy_id"', false)
            ->assertSee('value="'.$available->id.'"', false)
            ->assertDontSee('value="'.$borrowed->id.'"', false)
            ->assertSee('/student/loans', false);
    }

    public function test_borrow_is_disabled_when_no_copy_is_available(): void
    {
        $book = Book::factory()->create();
        BookCopy::factory()->for($book)->borrowed()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/student/catalog/'.$book->id)
            ->assertOk()
            ->assertSee('Tidak ada eksemplar yang tersedia')
            ->assertSee('disabled', false);
    }

    public function test_borrow_is_disabled_when_the_quota_is_full(): void
    {
        $settings = LibrarySetting::current();
        $book = Book::factory()->create();
        BookCopy::factory()->for($book)->create();

        $student = User::factory()->student()->create();

        Loan::factory()->active()->count($settings->max_active_loans)->for($student)->create();

        $this->actingAs($student)->get('/student/catalog/'.$book->id)
            ->assertOk()
            ->assertSee('Kuota pinjam Anda sudah penuh')
            ->assertSee('disabled', false);
    }

    public function test_borrow_is_disabled_when_the_student_has_overdue_loans(): void
    {
        $book = Book::factory()->create();
        BookCopy::factory()->for($book)->create();

        $student = User::factory()->student()->create();
        Loan::factory()->overdue()->for($student)->create();

        $this->actingAs($student)->get('/student/catalog/'.$book->id)
            ->assertOk()
            ->assertSee('terlambat dikembalikan')
            ->assertSee('disabled', false);
    }

    public function test_borrow_is_disabled_when_the_student_has_unpaid_fines(): void
    {
        $book = Book::factory()->create();
        BookCopy::factory()->for($book)->create();

        $student = User::factory()->student()->create();
        $loan = Loan::factory()->returned()->for($student)->create();
        Fine::factory()->for($loan)->create(['user_id' => $student->id, 'is_paid' => false]);

        $this->actingAs($student)->get('/student/catalog/'.$book->id)
            ->assertOk()
            ->assertSee('denda yang belum lunas')
            ->assertSee('disabled', false);
    }

    public function test_copy_status_badges_are_rendered(): void
    {
        $book = Book::factory()->create();
        $copy = BookCopy::factory()->for($book)->create([
            'copy_code' => 'BK-RUSAK',
            'status' => CopyStatus::Maintenance,
        ]);

        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/student/catalog/'.$book->id)
            ->assertOk()
            ->assertSee('BK-RUSAK')
            ->assertSee($copy->status->label());
    }
}
