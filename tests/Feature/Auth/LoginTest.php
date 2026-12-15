<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_accessible(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke perpustakaan')
            ->assertSee('Kata sandi');
    }

    public function test_student_can_login_with_email(): void
    {
        $student = User::factory()->student()->create([
            'email' => 'siswa@example.test',
            'password' => 'rahasia123',
        ]);

        $this->post('/login', [
            'login' => 'siswa@example.test',
            'password' => 'rahasia123',
        ])->assertRedirect('/student/dashboard');

        $this->assertAuthenticatedAs($student);
    }

    public function test_librarian_can_login_with_member_code(): void
    {
        $librarian = User::factory()->librarian()->create([
            'member_code' => 'NIP-7788',
            'password' => 'rahasia123',
        ]);

        $this->post('/login', [
            'login' => 'NIP-7788',
            'password' => 'rahasia123',
        ])->assertRedirect('/librarian/dashboard');

        $this->assertAuthenticatedAs($librarian);
    }

    public function test_admin_is_redirected_to_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'kepala@example.test',
            'password' => 'rahasia123',
        ]);

        $this->post('/login', [
            'login' => 'kepala@example.test',
            'password' => 'rahasia123',
        ])->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_wrong_password_is_rejected_with_an_error(): void
    {
        User::factory()->student()->create([
            'email' => 'siswa@example.test',
            'password' => 'rahasia123',
        ]);

        $this->from('/login')
            ->post('/login', [
                'login' => 'siswa@example.test',
                'password' => 'salah-total',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_inactive_user_is_rejected(): void
    {
        $inactive = User::factory()->student()->inactive()->create([
            'email' => 'nonaktif@example.test',
            'password' => 'rahasia123',
        ]);

        $this->from('/login')
            ->post('/login', [
                'login' => 'nonaktif@example.test',
                'password' => 'rahasia123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('login');

        $this->assertGuest();
        $this->assertFalse($inactive->is_active);
    }

    public function test_unknown_account_is_rejected_with_an_error(): void
    {
        $this->from('/login')
            ->post('/login', [
                'login' => 'tidak-ada@example.test',
                'password' => 'rahasia123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}
