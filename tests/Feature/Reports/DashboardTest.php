<?php

namespace Tests\Feature\Reports;

use App\Enums\LoanStatus;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_is_forbidden_from_admin_dashboard(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_librarian_is_forbidden_from_admin_dashboard(): void
    {
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_admin_dashboard_shows_loan_and_fine_statistics(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create(['class_or_department' => 'XI IPA 1']);

        $active = Loan::factory()->active()->for($student)->create();
        Loan::factory()->overdue(4)->for($student)->create();
        $returned = Loan::factory()->returned()->for($student)->create();

        Fine::factory()->for($active)->create([
            'user_id' => $student->id,
            'amount' => 3000,
            'is_paid' => false,
        ]);
        Fine::factory()->for($returned)->create([
            'user_id' => $student->id,
            'amount' => 2000,
            'is_paid' => true,
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk();
        $response->assertViewIs('admin.dashboard');

        $stats = $response->viewData('stats');

        $this->assertSame(3, $stats['total_loans']);
        $this->assertSame(2, $stats['active_loans']);
        $this->assertSame(1, $stats['overdue_loans']);
        $this->assertSame(1, $stats['unpaid_fines_count']);
        $this->assertEquals(3000.0, (float) $stats['unpaid_fines_total']);

        $response->assertSee('Total Pinjaman');
        $response->assertSee('Pinjaman Aktif');
        $response->assertSee('Terlambat');
        $response->assertSee('Denda Belum Lunas');
        $response->assertSee('Rp 3.000');
    }

    public function test_dashboard_lists_recent_loans_newest_first(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create(['name' => 'Rina Wulandari']);

        $older = Loan::factory()->active()->for($student)->create([
            'requested_at' => now()->subDays(2),
        ]);
        $older->bookCopy->book->update(['title' => 'Buku Lama']);

        $newer = Loan::factory()->active()->for($student)->create([
            'requested_at' => now()->subHour(),
        ]);
        $newer->bookCopy->book->update(['title' => 'Buku Baru']);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk();

        $recent = $response->viewData('recentLoans');

        $this->assertSame($newer->id, $recent->first()->id);
        $this->assertSame($older->id, $recent->last()->id);
        $response->assertSee('Buku Baru');
        $response->assertSee('Rina Wulandari');
    }

    public function test_dashboard_counts_active_past_due_loans_as_overdue(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        Loan::factory()->for($student)->create([
            'status' => LoanStatus::Active,
            'borrowed_at' => now()->subDays(10),
            'due_date' => now()->subDays(2)->toDateString(),
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $this->assertSame(1, $response->viewData('stats')['overdue_loans']);
    }
}
