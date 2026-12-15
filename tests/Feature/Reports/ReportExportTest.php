<?php

namespace Tests\Feature\Reports;

use App\Enums\LoanStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_cannot_export_reports(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get('/admin/reports/export?type=loans')
            ->assertForbidden();
    }

    public function test_librarian_cannot_export_reports(): void
    {
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)
            ->get('/admin/reports/export?type=fines')
            ->assertForbidden();
    }

    public function test_loans_export_streams_csv_with_indonesian_headers(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create([
            'name' => 'Andi Pratama',
            'member_code' => 'NISN000123',
            'class_or_department' => 'XI IPA 2',
        ]);

        $book = Book::factory()->create(['title' => 'Matematika Lanjut']);
        $copy = BookCopy::factory()->for($book)->create(['copy_code' => 'BK-2026-0001']);

        Loan::factory()->for($student)->for($copy)->create([
            'status' => LoanStatus::Active,
            'requested_at' => '2026-01-10 08:00:00',
            'borrowed_at' => '2026-01-10 08:00:00',
            'due_date' => '2026-01-17',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/reports/export?type=loans&from=2026-01-01&to=2026-01-31');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertDownload('laporan-pinjaman-2026-01-01_2026-01-31.csv');

        $csv = $response->streamedContent();

        $this->assertStringContainsString(
            'Anggota,NISN,Kelas,Judul Buku,Kode Eksemplar,Tanggal Pinjam,Jatuh Tempo,Tanggal Kembali,Status',
            $csv,
        );
        $this->assertStringContainsString('Andi Pratama', $csv);
        $this->assertStringContainsString('NISN000123', $csv);
        $this->assertStringContainsString('Matematika Lanjut', $csv);
        $this->assertStringContainsString('BK-2026-0001', $csv);
        $this->assertStringContainsString('Dipinjam', $csv);
    }

    public function test_fines_export_streams_csv_with_indonesian_headers(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create(['name' => 'Bella Safitri']);

        $fine = Fine::factory()->create([
            'user_id' => $student->id,
            'overdue_days' => 4,
            'amount' => 4000,
            'is_paid' => false,
        ]);
        $fine->forceFill(['created_at' => '2026-01-15 09:00:00'])->save();

        $response = $this->actingAs($admin)
            ->get('/admin/reports/export?type=fines&from=2026-01-01&to=2026-01-31');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertDownload('laporan-denda-2026-01-01_2026-01-31.csv');

        $csv = $response->streamedContent();

        $this->assertStringContainsString(
            'Anggota,NISN,Kelas,Judul Buku,Hari Terlambat,Jumlah Denda,Status Pembayaran,Tanggal Bayar',
            $csv,
        );
        $this->assertStringContainsString('Bella Safitri', $csv);
        $this->assertStringContainsString('4000', $csv);
        $this->assertStringContainsString('Belum Lunas', $csv);
    }

    public function test_overdue_export_streams_csv_with_indonesian_headers(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create([
            'name' => 'Citra Dewi',
            'class_or_department' => 'XII IPS 1',
        ]);

        $book = Book::factory()->create(['title' => 'Ekonomi Terapan']);
        $copy = BookCopy::factory()->for($book)->create(['copy_code' => 'BK-2026-0009']);

        Loan::factory()->for($student)->for($copy)->create([
            'status' => LoanStatus::Overdue,
            'requested_at' => '2026-01-05 08:00:00',
            'borrowed_at' => '2026-01-05 08:00:00',
            'due_date' => '2026-01-09',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/reports/export?type=overdue&from=2026-01-01&to=2026-01-31');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertDownload('laporan-keterlambatan-2026-01-01_2026-01-31.csv');

        $csv = $response->streamedContent();

        $this->assertStringContainsString(
            'Anggota,NISN,Kelas,Judul Buku,Kode Eksemplar,Jatuh Tempo,Hari Terlambat',
            $csv,
        );
        $this->assertStringContainsString('Citra Dewi', $csv);
        $this->assertStringContainsString('Ekonomi Terapan', $csv);
    }

    public function test_export_defaults_to_loans_and_last_thirty_days(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/admin/reports/export');

        $response->assertOk();
        $response->assertDownload('laporan-pinjaman-'.now()->subDays(29)->toDateString().'_'.now()->toDateString().'.csv');
        $this->assertStringContainsString('Anggota,NISN,Kelas', $response->streamedContent());
    }

    public function test_export_respects_the_date_range(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $january = Book::factory()->create(['title' => 'Buku Masuk Rentang']);
        $february = Book::factory()->create(['title' => 'Buku Luar Rentang']);

        Loan::factory()->for($student)->for(BookCopy::factory()->for($january))->create([
            'requested_at' => '2026-01-15 08:00:00',
        ]);
        Loan::factory()->for($student)->for(BookCopy::factory()->for($february))->create([
            'requested_at' => '2026-02-15 08:00:00',
        ]);

        $csv = $this->actingAs($admin)
            ->get('/admin/reports/export?type=loans&from=2026-01-01&to=2026-01-31')
            ->streamedContent();

        $this->assertStringContainsString('Buku Masuk Rentang', $csv);
        $this->assertStringNotContainsString('Buku Luar Rentang', $csv);
    }

    public function test_invalid_export_type_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from('/admin/reports')
            ->get('/admin/reports/export?type=users')
            ->assertRedirect('/admin/reports')
            ->assertSessionHasErrors('type');
    }

    public function test_export_escapes_spreadsheet_formula_injection(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $book = Book::factory()->create(['title' => '=HYPERLINK("http://evil.test")']);
        Loan::factory()->for($student)->for(BookCopy::factory()->for($book))->create([
            'requested_at' => '2026-01-15 08:00:00',
        ]);

        $csv = $this->actingAs($admin)
            ->get('/admin/reports/export?type=loans&from=2026-01-01&to=2026-01-31')
            ->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }
}
