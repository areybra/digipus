<?php

namespace Tests\Feature\Catalog;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibrarianCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/librarian/categories')->assertRedirect('/login');
    }

    public function test_student_cannot_manage_categories(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/librarian/categories')->assertForbidden();
        $this->actingAs($student)->post('/librarian/categories', ['name' => 'Fiksi'])->assertForbidden();
    }

    public function test_index_lists_categories_inline(): void
    {
        Category::factory()->create(['name' => 'Fiksi']);
        Category::factory()->create(['name' => 'Sains']);
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->get('/librarian/categories')
            ->assertOk()
            ->assertViewIs('librarian.categories.index')
            ->assertSee('Fiksi')
            ->assertSee('Sains')
            ->assertSee('Tambah Kategori');
    }

    public function test_category_is_created_with_a_generated_slug(): void
    {
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->post('/librarian/categories', [
            'name' => 'Sejarah Indonesia',
        ])->assertRedirect('/librarian/categories');

        $this->assertDatabaseHas('categories', [
            'name' => 'Sejarah Indonesia',
            'slug' => 'sejarah-indonesia',
        ]);
    }

    public function test_category_name_is_unique(): void
    {
        Category::factory()->create(['name' => 'Fiksi']);
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->post('/librarian/categories', [
            'name' => 'Fiksi',
        ])->assertSessionHasErrors('name');
    }

    public function test_category_route_binds_by_slug_and_can_be_updated(): void
    {
        $category = Category::factory()->create(['name' => 'Sains']);
        $librarian = User::factory()->librarian()->create();

        $this->assertSame('sains', $category->slug);

        $this->actingAs($librarian)->patch('/librarian/categories/'.$category->slug, [
            'name' => 'Sains Terapan',
            'slug' => 'sains-terapan',
        ])->assertRedirect('/librarian/categories');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Sains Terapan',
            'slug' => 'sains-terapan',
        ]);
    }

    public function test_category_can_be_deleted(): void
    {
        $category = Category::factory()->create();
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->delete('/librarian/categories/'.$category->slug)
            ->assertRedirect('/librarian/categories');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_with_books_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        Book::factory()->for($category)->create();
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->delete('/librarian/categories/'.$category->slug)
            ->assertRedirect('/librarian/categories');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }
}
