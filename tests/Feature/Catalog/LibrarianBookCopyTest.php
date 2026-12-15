<?php

namespace Tests\Feature\Catalog;

use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibrarianBookCopyTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_create_a_copy(): void
    {
        $book = Book::factory()->create();
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->post('/librarian/books/'.$book->id.'/copies', [
            'copy_code' => 'BK-2026-0099',
            'shelf_location' => 'Rak C-03',
            'status' => CopyStatus::Available->value,
        ])->assertRedirect();

        $this->assertDatabaseHas('book_copies', [
            'book_id' => $book->id,
            'copy_code' => 'BK-2026-0099',
            'shelf_location' => 'Rak C-03',
            'status' => CopyStatus::Available->value,
        ]);
    }

    public function test_duplicate_copy_code_is_rejected(): void
    {
        $book = Book::factory()->create();
        BookCopy::factory()->for($book)->create(['copy_code' => 'BK-DUP-0001']);
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->post('/librarian/books/'.$book->id.'/copies', [
            'copy_code' => 'BK-DUP-0001',
            'status' => CopyStatus::Available->value,
        ])->assertSessionHasErrors('copy_code');

        $this->assertSame(1, $book->totalCopiesCount());
    }

    public function test_status_and_shelf_location_can_be_updated(): void
    {
        $copy = BookCopy::factory()->create(['shelf_location' => 'Rak A-01']);
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->patch('/librarian/copies/'.$copy->id, [
            'shelf_location' => 'Rak B-04',
            'status' => CopyStatus::Maintenance->value,
        ])->assertRedirect();

        $copy->refresh();
        $this->assertSame('Rak B-04', $copy->shelf_location);
        $this->assertSame(CopyStatus::Maintenance, $copy->status);
    }

    public function test_borrowed_copy_status_cannot_be_changed_while_on_loan(): void
    {
        $copy = BookCopy::factory()->borrowed()->create();
        Loan::factory()->active()->for($copy)->create();

        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->patch('/librarian/copies/'.$copy->id, [
            'shelf_location' => 'Rak B-04',
            'status' => CopyStatus::Available->value,
        ])->assertRedirect();

        $copy->refresh();
        $this->assertSame(CopyStatus::Borrowed, $copy->status);
        $this->assertSame('Rak B-04', $copy->shelf_location);
    }

    public function test_staff_can_delete_a_copy(): void
    {
        $copy = BookCopy::factory()->create();
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->delete('/librarian/copies/'.$copy->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('book_copies', ['id' => $copy->id]);
    }

    public function test_student_cannot_manage_copies(): void
    {
        $book = Book::factory()->create();
        $copy = BookCopy::factory()->for($book)->create();
        $student = User::factory()->student()->create();

        $this->actingAs($student)->post('/librarian/books/'.$book->id.'/copies', [
            'copy_code' => 'BK-STUDENT-1',
            'status' => CopyStatus::Available->value,
        ])->assertForbidden();

        $this->actingAs($student)->patch('/librarian/copies/'.$copy->id, [
            'status' => CopyStatus::Lost->value,
        ])->assertForbidden();

        $this->actingAs($student)->delete('/librarian/copies/'.$copy->id)->assertForbidden();
    }
}
