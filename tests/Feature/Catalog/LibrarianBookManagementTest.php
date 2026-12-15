<?php

namespace Tests\Feature\Catalog;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LibrarianBookManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/librarian/books')->assertRedirect('/login');
    }

    public function test_student_cannot_open_book_management(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/librarian/books')->assertForbidden();
        $this->actingAs($student)->get('/librarian/books/create')->assertForbidden();
        $this->actingAs($student)->post('/librarian/books', [])->assertForbidden();
    }

    public function test_librarian_sees_books_with_copy_counts(): void
    {
        $book = Book::factory()->create(['title' => 'Bumi Manusia']);
        BookCopy::factory()->count(3)->for($book)->create();
        BookCopy::factory()->for($book)->borrowed()->create();

        $librarian = User::factory()->librarian()->create();

        $response = $this->actingAs($librarian)->get('/librarian/books')
            ->assertOk()
            ->assertViewIs('librarian.books.index')
            ->assertSee('Bumi Manusia');

        $row = $response->viewData('books')->first();
        $this->assertSame(4, $row->copies_count);
        $this->assertSame(3, $row->available_copies_count);
    }

    public function test_book_search_matches_title_author_and_isbn(): void
    {
        Book::factory()->create(['title' => 'Bumi Manusia', 'author' => 'Pramoedya', 'isbn' => '9789799731234']);
        Book::factory()->create(['title' => 'Fisika Dasar', 'author' => 'Sunardi', 'isbn' => '9786022987654']);

        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->get('/librarian/books?q=Pramoedya')
            ->assertOk()
            ->assertSee('Bumi Manusia')
            ->assertDontSee('Fisika Dasar');
    }

    public function test_admin_can_open_book_management(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/librarian/books')->assertOk();
    }

    public function test_librarian_can_create_a_book(): void
    {
        $category = Category::factory()->create();
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->post('/librarian/books', [
            'category_id' => $category->id,
            'title' => 'Buku Baru',
            'author' => 'Penulis Baru',
            'publisher' => 'Penerbit Baru',
            'publication_year' => 2024,
            'isbn' => '9781111111111',
            'synopsis' => 'Ringkasan buku baru.',
        ])->assertRedirect('/librarian/books');

        $this->assertDatabaseHas('books', [
            'title' => 'Buku Baru',
            'author' => 'Penulis Baru',
            'isbn' => '9781111111111',
            'category_id' => $category->id,
        ]);
    }

    public function test_title_and_author_are_required(): void
    {
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->post('/librarian/books', [
            'category_id' => Category::factory()->create()->id,
        ])->assertSessionHasErrors(['title', 'author']);

        $this->assertDatabaseCount('books', 0);
    }

    public function test_cover_and_ebook_uploads_are_stored_on_the_right_disks(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $category = Category::factory()->create();
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->post('/librarian/books', [
            'category_id' => $category->id,
            'title' => 'Buku Berkas',
            'author' => 'Penulis Berkas',
            'cover' => UploadedFile::fake()->create('cover.jpg', 120, 'image/jpeg'),
            'ebook' => UploadedFile::fake()->create('buku.pdf', 400, 'application/pdf'),
        ])->assertRedirect('/librarian/books');

        $book = Book::query()->where('title', 'Buku Berkas')->firstOrFail();

        $this->assertNotNull($book->cover_path);
        $this->assertNotNull($book->ebook_path);
        Storage::disk('public')->assertExists($book->cover_path);
        Storage::disk('local')->assertExists($book->ebook_path);
    }

    public function test_librarian_can_update_a_book(): void
    {
        $book = Book::factory()->create(['title' => 'Judul Lama']);
        $librarian = User::factory()->librarian()->create();
        $category = Category::factory()->create();

        $this->actingAs($librarian)->put('/librarian/books/'.$book->id, [
            'category_id' => $category->id,
            'title' => 'Judul Baru',
            'author' => 'Penulis Baru',
            'publication_year' => 2021,
        ])->assertRedirect('/librarian/books');

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => 'Judul Baru',
            'publication_year' => 2021,
        ]);
    }

    public function test_librarian_can_delete_a_book(): void
    {
        $book = Book::factory()->create();
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->delete('/librarian/books/'.$book->id)
            ->assertRedirect('/librarian/books');

        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_book_with_open_loans_cannot_be_deleted(): void
    {
        $book = Book::factory()->create();
        $copy = BookCopy::factory()->for($book)->create();
        \App\Models\Loan::factory()->active()->for($copy)->create();

        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->delete('/librarian/books/'.$book->id)
            ->assertRedirect('/librarian/books');

        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }
}
