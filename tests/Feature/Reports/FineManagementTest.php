<?php

namespace Tests\Feature\Reports;

use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FineManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_is_forbidden_from_fines_index(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/librarian/fines')->assertForbidden();
    }

    public function test_librarian_sees_unpaid_fines_with_student_and_book(): void
    {
        $librarian = User::factory()->librarian()->create();
        $this->createFine('Budi Santoso', 'NISN000111', 'Biologi Sel', 4, 4000, false);

        $response = $this->actingAs($librarian)->get('/librarian/fines');

        $response->assertOk();
        $response->assertViewIs('librarian.fines.index');
        $response->assertSee('Budi Santoso');
        $response->assertSee('NISN000111');
        $response->assertSee('Biologi Sel');
        $response->assertSee('Belum Lunas');
        $response->assertSee('4 hari');
        $response->assertSee('Rp 4.000');
        $response->assertSee('Tandai Lunas');
    }

    public function test_admin_can_access_fines_index(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/librarian/fines')->assertOk();
    }

    public function test_pay_action_marks_a_fine_as_paid(): void
    {
        $librarian = User::factory()->librarian()->create();
        $fine = $this->createFine('Dewi Lestari', 'NISN000222', 'Kimia Organik', 2, 2000, false);

        $this->actingAs($librarian)
            ->post("/librarian/fines/{$fine->id}/pay")
            ->assertRedirect()
            ->assertSessionHas('status');

        $fine->refresh();

        $this->assertTrue($fine->is_paid);
        $this->assertNotNull($fine->paid_at);
    }

    public function test_pay_action_is_idempotent(): void
    {
        $librarian = User::factory()->librarian()->create();
        $fine = $this->createFine('Eko Nugroho', 'NISN000333', 'Geografi Dunia', 1, 1000, false);

        $this->actingAs($librarian)->post("/librarian/fines/{$fine->id}/pay")->assertRedirect();

        $fine->refresh();
        $firstPaidAt = $fine->paid_at;

        $this->actingAs($librarian)
            ->post("/librarian/fines/{$fine->id}/pay")
            ->assertRedirect()
            ->assertSessionHas('status');

        $fine->refresh();

        $this->assertTrue($fine->is_paid);
        $this->assertTrue($firstPaidAt->equalTo($fine->paid_at));
    }

    public function test_paid_filter_only_shows_paid_fines(): void
    {
        $librarian = User::factory()->librarian()->create();
        $this->createFine('Fajar Ramadhan', 'NISN000444', 'Seni Budaya', 3, 3000, true);
        $this->createFine('Gita Permata', 'NISN000555', 'PJOK Terpadu', 5, 5000, false);

        $response = $this->actingAs($librarian)->get('/librarian/fines?status=paid');

        $response->assertOk();
        $response->assertSee('Fajar Ramadhan');
        $response->assertDontSee('Gita Permata');
        $response->assertSee('Lunas');
    }

    public function test_unpaid_filter_hides_paid_fines(): void
    {
        $librarian = User::factory()->librarian()->create();
        $this->createFine('Hana Maharani', 'NISN000666', 'Bahasa Inggris', 2, 2000, true);
        $this->createFine('Indra Kusuma', 'NISN000777', 'Bahasa Indonesia', 6, 6000, false);

        $response = $this->actingAs($librarian)->get('/librarian/fines?status=unpaid');

        $response->assertOk();
        $response->assertSee('Indra Kusuma');
        $response->assertDontSee('Hana Maharani');
    }

    public function test_search_filters_by_member_code_and_name(): void
    {
        $librarian = User::factory()->librarian()->create();
        $this->createFine('Joko Widodo', 'NISN000888', 'Sejarah Indonesia', 2, 2000, false);
        $this->createFine('Kartika Sari', 'NISN000999', 'Fisika Modern', 3, 3000, false);

        $byCode = $this->actingAs($librarian)->get('/librarian/fines?q=NISN000888');
        $byCode->assertSee('Joko Widodo');
        $byCode->assertDontSee('Kartika Sari');

        $byName = $this->actingAs($librarian)->get('/librarian/fines?q=Kartika');
        $byName->assertSee('Kartika Sari');
        $byName->assertDontSee('Joko Widodo');
    }

    public function test_fines_index_shows_empty_state_when_no_fines_match(): void
    {
        $librarian = User::factory()->librarian()->create();

        $response = $this->actingAs($librarian)->get('/librarian/fines?status=paid');

        $response->assertOk();
        $response->assertSee('Belum ada denda');
    }

    private function createFine(
        string $name,
        string $memberCode,
        string $bookTitle,
        int $overdueDays,
        float $amount,
        bool $paid,
    ): Fine {
        $student = User::factory()->student()->create([
            'name' => $name,
            'member_code' => $memberCode,
            'class_or_department' => 'XI IPA 1',
        ]);

        $loan = Loan::factory()->returned()->for($student)->create();
        $loan->bookCopy->book->update(['title' => $bookTitle]);

        return Fine::factory()->create([
            'loan_id' => $loan->id,
            'user_id' => $student->id,
            'overdue_days' => $overdueDays,
            'amount' => $amount,
            'is_paid' => $paid,
            'paid_at' => $paid ? now() : null,
        ]);
    }
}
