<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'isbn' => fake()->unique()->isbn13(),
            'title' => Str::title(fake()->unique()->words(3, true)),
            'author' => fake()->name(),
            'publisher' => fake()->company(),
            'publication_year' => fake()->numberBetween(1990, (int) date('Y')),
            'synopsis' => fake()->paragraph(),
            'cover_path' => null,
            'ebook_path' => null,
        ];
    }

    public function withEbook(): static
    {
        return $this->state(fn () => [
            'ebook_path' => 'ebooks/'.fake()->uuid().'.pdf',
        ]);
    }
}
