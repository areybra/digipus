<?php

namespace Database\Factories;

use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fine>
 */
class FineFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'loan_id' => Loan::factory(),
            'user_id' => User::factory()->student(),
            'overdue_days' => 3,
            'amount' => 3000,
            'is_paid' => false,
            'paid_at' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'is_paid' => true,
            'paid_at' => now(),
        ]);
    }
}
