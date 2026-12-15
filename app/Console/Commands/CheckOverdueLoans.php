<?php

namespace App\Console\Commands;

use App\Enums\LoanStatus;
use App\Models\Loan;
use Illuminate\Console\Command;

class CheckOverdueLoans extends Command
{
    protected $signature = 'loans:check-overdue';

    protected $description = 'Tandai pinjaman aktif yang melewati jatuh tempo menjadi status terlambat.';

    public function handle(): int
    {
        $updated = Loan::query()
            ->where('status', LoanStatus::Active->value)
            ->whereDate('due_date', '<', now()->toDateString())
            ->update(['status' => LoanStatus::Overdue->value]);

        $this->info("{$updated} pinjaman ditandai sebagai terlambat.");

        return self::SUCCESS;
    }
}
