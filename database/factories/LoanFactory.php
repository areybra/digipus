<?php

namespace Database\Factories;

use App\Enums\LoanStatus;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->student(),
            'book_copy_id' => BookCopy::factory(),
            'processed_by' => null,
            'status' => LoanStatus::Pending,
            'requested_at' => now(),
            'borrowed_at' => null,
            'due_date' => null,
            'returned_at' => null,
            'renewal_count' => 0,
            'notes' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => [
            'status' => LoanStatus::Active,
            'borrowed_at' => now(),
            'due_date' => now()->addDays(7)->toDateString(),
        ]);
    }

    public function overdue(int $days = 3): static
    {
        return $this->state(fn () => [
            'status' => LoanStatus::Overdue,
            'borrowed_at' => now()->subDays(10),
            'due_date' => now()->subDays($days)->toDateString(),
        ]);
    }

    public function returned(): static
    {
        return $this->state(fn () => [
            'status' => LoanStatus::Returned,
            'borrowed_at' => now()->subDays(10),
            'due_date' => now()->subDays(3)->toDateString(),
            'returned_at' => now(),
        ]);
    }
}
