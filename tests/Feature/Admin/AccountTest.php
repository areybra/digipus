<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /**
     * @return array<string, string>
     */
    private function userPayload(array $overrides = []): array
    {
        return array_merge([
            'member_code' => 'NIP-9001',
            'name' => 'Pustakawan Baru',
            'email' => 'pustakawan.baru@example.test',
            'password' => 'rahasia123',
            'role' => UserRole::Librarian->value,
            'class_or_department' => 'Perpustakaan',
            'is_active' => '1',
        ], $overrides);
    }

    public function test_guest_is_redirected_from_user_management(): void
    {
        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_student_is_forbidden_from_user_management(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/admin/users')->assertForbidden();
    }

    public function test_librarian_is_forbidden_from_user_management(): void
    {
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->get('/admin/users')->assertForbidden();
    }

    public function test_admin_can_search_users(): void
    {
        $admin = $this->admin();
        User::factory()->student()->create(['name' => 'Budi Santoso']);
        User::factory()->student()->create(['name' => 'Siti Aminah']);

        $this->actingAs($admin)
            ->get('/admin/users?q=Budi')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Aminah');
    }

    public function test_admin_can_open_the_create_user_form(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/users/create')
            ->assertOk()
            ->assertSee('Tambah pengguna')
            ->assertSee('NISN / NIP');
    }

    public function test_admin_can_open_the_edit_user_form(): void
    {
        $student = User::factory()->student()->create(['name' => 'Budi Santoso']);

        $this->actingAs($this->admin())
            ->get("/admin/users/{$student->id}/edit")
            ->assertOk()
            ->assertSee('Ubah akun')
            ->assertSee('Budi Santoso');
    }

    public function test_admin_can_create_a_user(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/admin/users', $this->userPayload())
            ->assertRedirect('/admin/users');

        $created = User::query()->where('email', 'pustakawan.baru@example.test')->firstOrFail();

        $this->assertSame('NIP-9001', $created->member_code);
        $this->assertSame(UserRole::Librarian, $created->role);
        $this->assertTrue($created->is_active);
        $this->assertTrue(Hash::check('rahasia123', $created->password));
    }

    public function test_admin_can_update_a_user_role(): void
    {
        $admin = $this->admin();
        $student = User::factory()->student()->create([
            'member_code' => 'NISN-4242',
            'email' => 'calon.staf@example.test',
        ]);

        $this->actingAs($admin)
            ->put("/admin/users/{$student->id}", $this->userPayload([
                'member_code' => 'NISN-4242',
                'email' => 'calon.staf@example.test',
                'name' => $student->name,
                'password' => '',
            ]))
            ->assertRedirect('/admin/users');

        $this->assertSame(UserRole::Librarian, $student->fresh()->role);
    }

    public function test_updating_without_a_password_keeps_the_existing_password(): void
    {
        $admin = $this->admin();
        $student = User::factory()->student()->create([
            'email' => 'tetap@example.test',
            'password' => 'rahasia123',
            'member_code' => 'NISN-5151',
        ]);

        $this->actingAs($admin)
            ->put("/admin/users/{$student->id}", $this->userPayload([
                'member_code' => 'NISN-5151',
                'email' => 'tetap@example.test',
                'name' => 'Nama Baru',
                'password' => '',
                'role' => UserRole::Student->value,
            ]))
            ->assertRedirect('/admin/users');

        $student->refresh();

        $this->assertSame('Nama Baru', $student->name);
        $this->assertTrue(Hash::check('rahasia123', $student->password));
    }

    public function test_admin_can_deactivate_a_user_without_deleting_the_account(): void
    {
        $admin = $this->admin();
        $student = User::factory()->student()->create();

        $this->actingAs($admin)
            ->delete("/admin/users/{$student->id}")
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $student->id]);
        $this->assertFalse($student->fresh()->is_active);
    }

    public function test_admin_can_reactivate_a_user(): void
    {
        $admin = $this->admin();
        $inactive = User::factory()->student()->inactive()->create();

        $this->actingAs($admin)
            ->patch("/admin/users/{$inactive->id}/activate")
            ->assertRedirect();

        $this->assertTrue($inactive->fresh()->is_active);
    }

    public function test_admin_cannot_deactivate_self(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->delete("/admin/users/{$admin->id}")
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_admin_cannot_deactivate_self_through_the_update_form(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put("/admin/users/{$admin->id}", $this->userPayload([
                'member_code' => $admin->member_code,
                'email' => $admin->email,
                'name' => $admin->name,
                'role' => UserRole::Admin->value,
                'password' => '',
                'is_active' => '0',
            ]))
            ->assertRedirect('/admin/users');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_member_code_and_email_must_be_unique(): void
    {
        $admin = $this->admin();
        User::factory()->student()->create([
            'member_code' => 'NISN-1212',
            'email' => 'sudah.ada@example.test',
        ]);

        $this->actingAs($admin)
            ->post('/admin/users', $this->userPayload([
                'member_code' => 'NISN-1212',
                'email' => 'sudah.ada@example.test',
            ]))
            ->assertSessionHasErrors(['member_code', 'email']);

        $this->assertDatabaseMissing('users', ['email' => 'sudah.ada@example.test', 'name' => 'Pustakawan Baru']);
    }

    public function test_admin_can_open_the_settings_page(): void
    {
        LibrarySetting::current();

        $this->actingAs($this->admin())
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('Kebijakan perpustakaan')
            ->assertSee('Maksimal buku aktif');
    }

    public function test_admin_can_update_library_settings(): void
    {
        LibrarySetting::current();

        $this->actingAs($this->admin())
            ->put('/admin/settings', [
                'max_active_loans' => 3,
                'loan_duration_days' => 10,
                'renewal_duration_days' => 4,
                'max_renewals' => 2,
                'fine_per_day' => 1500,
            ])
            ->assertRedirect('/admin/settings');

        $this->assertDatabaseHas('library_settings', [
            'max_active_loans' => 3,
            'loan_duration_days' => 10,
            'renewal_duration_days' => 4,
            'max_renewals' => 2,
            'fine_per_day' => 1500,
        ]);
    }

    public function test_library_settings_reject_invalid_values(): void
    {
        LibrarySetting::current();

        $this->actingAs($this->admin())
            ->put('/admin/settings', [
                'max_active_loans' => 0,
                'loan_duration_days' => 0,
                'renewal_duration_days' => -1,
                'max_renewals' => -1,
                'fine_per_day' => -500,
            ])
            ->assertSessionHasErrors([
                'max_active_loans',
                'loan_duration_days',
                'renewal_duration_days',
                'max_renewals',
                'fine_per_day',
            ]);
    }

    public function test_librarian_members_page_lists_students_with_their_loan_counts(): void
    {
        $librarian = User::factory()->librarian()->create();
        $student = User::factory()->student()->create([
            'name' => 'Budi Santoso',
            'class_or_department' => 'XI IPA 2',
        ]);
        User::factory()->student()->create(['name' => 'Siti Aminah']);

        $activeLoan = Loan::factory()->active()
            ->for($student)
            ->for(BookCopy::factory()->create())
            ->create();

        $overdueLoan = Loan::factory()->overdue(4)
            ->for($student)
            ->for(BookCopy::factory()->create())
            ->create();

        Loan::factory()->returned()
            ->for($student)
            ->for(BookCopy::factory()->create())
            ->create();

        Fine::factory()->for($activeLoan)->create([
            'user_id' => $student->id,
            'amount' => 3000,
            'is_paid' => false,
        ]);

        Fine::factory()->for($overdueLoan)->paid()->create([
            'user_id' => $student->id,
            'amount' => 5000,
        ]);

        $response = $this->actingAs($librarian)
            ->get('/librarian/members')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('XI IPA 2');

        $members = $response->viewData('members');
        $row = $members->firstWhere('id', $student->id);

        $this->assertSame(2, $row->active_loans_count);
        $this->assertSame(1, $row->overdue_loans_count);
        $this->assertEquals(3000, $row->unpaid_fines_total);
        $this->assertSame(2, $members->total());
    }

    public function test_librarian_members_search_filters_by_name(): void
    {
        $librarian = User::factory()->librarian()->create();
        User::factory()->student()->create(['name' => 'Budi Santoso']);
        User::factory()->student()->create(['name' => 'Siti Aminah']);

        $this->actingAs($librarian)
            ->get('/librarian/members?q=Budi')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Aminah');
    }

    public function test_student_is_forbidden_from_the_members_page(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/librarian/members')->assertForbidden();
    }
}
