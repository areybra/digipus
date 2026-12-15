<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Renders every primary page for each role so a missing/broken Blade view fails
 * the suite instead of surfacing only at runtime.
 */
class PageRenderSmokeTest extends TestCase
{
    use RefreshDatabase;

    private function student(): User
    {
        return User::factory()->student()->create();
    }

    private function librarian(): User
    {
        return User::factory()->librarian()->create();
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk');
    }

    public function test_student_pages_render(): void
    {
        $student = $this->student();
        $book = Book::factory()->create();
        BookCopy::factory()->for($book)->create();

        $this->actingAs($student)->get('/student/dashboard')->assertOk();
        $this->actingAs($student)->get('/student/catalog')->assertOk();
        $this->actingAs($student)->get('/student/catalog/'.$book->id)->assertOk();
        $this->actingAs($student)->get('/student/loans')->assertOk();
        $this->actingAs($student)->get('/student/history')->assertOk();
    }

    public function test_librarian_pages_render(): void
    {
        $librarian = $this->librarian();
        $book = Book::factory()->create();
        BookCopy::factory()->for($book)->create();
        Category::factory()->create();

        $this->actingAs($librarian)->get('/librarian/dashboard')->assertOk();
        $this->actingAs($librarian)->get('/librarian/circulation')->assertOk();
        $this->actingAs($librarian)->get('/librarian/books')->assertOk();
        // Book and copy management lives in dialogs on the collection page.
        $this->actingAs($librarian)->get('/librarian/books/create')->assertRedirect('/librarian/books?open=create');
        $this->actingAs($librarian)->get('/librarian/books/'.$book->id.'/edit')->assertRedirect('/librarian/books?open='.$book->id);
        $this->actingAs($librarian)->get('/librarian/categories')->assertOk();
        $this->actingAs($librarian)->get('/librarian/members')->assertOk();
        $this->actingAs($librarian)->get('/librarian/fines')->assertOk();
    }

    public function test_admin_pages_render(): void
    {
        $admin = $this->admin();
        $target = $this->student();

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/users/create')->assertOk();
        $this->actingAs($admin)->get('/admin/users/'.$target->id.'/edit')->assertOk();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
        $this->actingAs($admin)->get('/admin/reports')->assertOk();
        $this->actingAs($admin)->get('/admin/reports/export?type=loans')->assertOk();
    }

    public function test_role_dashboards_redirect_by_role(): void
    {
        $this->actingAs($this->student())->get('/')->assertRedirect('/student/dashboard');
        $this->actingAs($this->librarian())->get('/')->assertRedirect('/librarian/dashboard');
        $this->actingAs($this->admin())->get('/')->assertRedirect('/admin/dashboard');
    }
}
