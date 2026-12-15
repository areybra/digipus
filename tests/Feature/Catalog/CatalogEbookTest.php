<?php

namespace Tests\Feature\Catalog;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogEbookTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $book = Book::factory()->withEbook()->create();

        $this->get('/student/catalog/'.$book->id.'/ebook')->assertRedirect('/login');
    }

    public function test_missing_file_returns_not_found(): void
    {
        Storage::fake('local');
        $book = Book::factory()->withEbook()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get('/student/catalog/'.$book->id.'/ebook')
            ->assertNotFound();
    }

    public function test_book_without_ebook_path_returns_not_found(): void
    {
        Storage::fake('local');
        $book = Book::factory()->create(['ebook_path' => null]);
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get('/student/catalog/'.$book->id.'/ebook')
            ->assertNotFound();
    }

    public function test_existing_file_is_streamed(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ebooks/bumi.pdf', 'isi ebook');

        $book = Book::factory()->create(['ebook_path' => 'ebooks/bumi.pdf']);
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)
            ->get('/student/catalog/'.$book->id.'/ebook')
            ->assertOk();

        $this->assertSame('isi ebook', $response->streamedContent());
    }

    public function test_staff_can_read_the_ebook(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ebooks/bumi.pdf', 'isi ebook');

        $book = Book::factory()->create(['ebook_path' => 'ebooks/bumi.pdf']);
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)
            ->get('/student/catalog/'.$book->id.'/ebook')
            ->assertOk();
    }
}
