<?php

namespace Database\Factories;

use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookCopy>
 */
class BookCopyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'copy_code' => 'BK-'.fake()->unique()->numerify('####-####'),
            'shelf_location' => 'Rak '.fake()->randomLetter().'-'.fake()->numberBetween(1, 20),
            'status' => CopyStatus::Available,
        ];
    }

    public function borrowed(): static
    {
        return $this->state(fn () => ['status' => CopyStatus::Borrowed]);
    }

    public function maintenance(): static
    {
        return $this->state(fn () => ['status' => CopyStatus::Maintenance]);
    }

    public function lost(): static
    {
        return $this->state(fn () => ['status' => CopyStatus::Lost]);
    }
}
