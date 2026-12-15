<?php

namespace Tests\Feature\Catalog;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogBrowseTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/student/catalog')->assertRedirect('/login');
    }

    public function test_staff_cannot_open_the_student_catalog(): void
    {
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->get('/student/catalog')->assertForbidden();
    }

    public function test_student_sees_the_catalog_page(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/student/catalog')
            ->assertOk()
            ->assertViewIs('student.catalog.index');
    }

    public function test_search_matches_title(): void
    {
        Book::factory()->create(['title' => 'Bumi Manusia']);
        Book::factory()->create(['title' => 'Laskar Pelangi']);
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/student/catalog?q=Bumi')
            ->assertOk()
            ->assertSee('Bumi Manusia')
            ->assertDontSee('Laskar Pelangi');
    }

    public function test_search_matches_author(): void
    {
        Book::factory()->create(['title' => 'Buku A', 'author' => 'Andrea Hirata']);
        Book::factory()->create(['title' => 'Buku B', 'author' => 'Pramoedya Ananta Toer']);
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/student/catalog?q=Andrea')
            ->assertOk()
            ->assertSee('Buku A')
            ->assertDontSee('Buku B');
    }

    public function test_search_matches_isbn(): void
    {
        Book::factory()->create(['title' => 'Buku ISBN Unik', 'isbn' => '9789793062797']);
        Book::factory()->create(['title' => 'Buku Lain', 'isbn' => '9781234567890']);
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/student/catalog?q=9789793062797')
            ->assertOk()
            ->assertSee('Buku ISBN Unik')
            ->assertDontSee('Buku Lain');
    }

    public function test_availability_filter_only_returns_books_with_an_available_copy(): void
    {
        $available = Book::factory()->create(['title' => 'Buku Tersedia']);
        BookCopy::factory()->for($available)->create();

        $empty = Book::factory()->create(['title' => 'Buku Habis']);
        BookCopy::factory()->for($empty)->borrowed()->create();

        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/student/catalog?availability=available')
            ->assertOk()
            ->assertSee('Buku Tersedia')
            ->assertDontSee('Buku Habis');
    }

    public function test_ebook_filter_returns_only_books_with_an_ebook(): void
    {
        Book::factory()->withEbook()->create(['title' => 'Buku Digital']);
        Book::factory()->create(['title' => 'Buku Cetak']);
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/student/catalog?ebook=1')
            ->assertOk()
            ->assertSee('Buku Digital')
            ->assertDontSee('Buku Cetak');
    }

    public function test_category_filter_uses_the_category_slug(): void
    {
        $fiction = Category::factory()->create(['name' => 'Fiksi']);
        $science = Category::factory()->create(['name' => 'Sains']);

        Book::factory()->for($fiction)->create(['title' => 'Novel Fiksi']);
        Book::factory()->for($science)->create(['title' => 'Buku Sains']);
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/student/catalog?category=fiksi')
            ->assertOk()
            ->assertSee('Novel Fiksi')
            ->assertDontSee('Buku Sains');
    }

    public function test_catalog_is_paginated_twelve_per_page(): void
    {
        Book::factory()->count(14)->create();
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)->get('/student/catalog')->assertOk();

        $books = $response->viewData('books');
        $this->assertCount(12, $books->items());
        $this->assertSame(14, $books->total());
    }

    public function test_card_shows_the_available_copy_count_badge(): void
    {
        $book = Book::factory()->create(['title' => 'Buku Dua Eksemplar']);
        BookCopy::factory()->count(2)->for($book)->create();
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/student/catalog')
            ->assertOk()
            ->assertSee('Tersedia: 2 eksemplar');
    }

    public function test_card_marks_books_without_stock(): void
    {
        $book = Book::factory()->create(['title' => 'Buku Tanpa Stok']);
        BookCopy::factory()->for($book)->borrowed()->create();

        $other = Book::factory()->create(['title' => 'Buku Ada Stok']);
        BookCopy::factory()->for($other)->create();

        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/student/catalog')
            ->assertOk()
            ->assertSee('Stok habis');
    }

    public function test_catalog_links_to_the_detail_page(): void
    {
        $book = Book::factory()->create(['title' => 'Buku Berdetail']);
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/student/catalog')
            ->assertOk()
            ->assertSee('/student/catalog/'.$book->id, false);
    }
}
