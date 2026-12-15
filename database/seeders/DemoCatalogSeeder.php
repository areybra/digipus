<?php

namespace Database\Seeders;

use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use Illuminate\Database\Seeder;

class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            [
                'category' => 'Fiksi',
                'title' => 'Laskar Pelangi',
                'author' => 'Andrea Hirata',
                'publisher' => 'Bentang Pustaka',
                'year' => 2005,
                'isbn' => '9789793062797',
                'synopsis' => 'Kisah sepuluh anak Belitung yang berjuang mengejar pendidikan.',
                'copies' => 3,
            ],
            [
                'category' => 'Fiksi',
                'title' => 'Bumi Manusia',
                'author' => 'Pramoedya Ananta Toer',
                'publisher' => 'Hasta Mitra',
                'year' => 1980,
                'isbn' => '9789799731234',
                'synopsis' => 'Perjalanan Minke di masa kolonial dan pergolakan identitas.',
                'copies' => 2,
            ],
            [
                'category' => 'Sains',
                'title' => 'Fisika Dasar untuk SMA',
                'author' => 'Sunardi',
                'publisher' => 'Erlangga',
                'year' => 2018,
                'isbn' => '9786022987654',
                'synopsis' => 'Ringkasan konsep fisika dasar disertai contoh soal.',
                'copies' => 4,
            ],
            [
                'category' => 'Sejarah',
                'title' => 'Sejarah Indonesia Modern',
                'author' => 'M. C. Ricklefs',
                'publisher' => 'Serambi',
                'year' => 2008,
                'isbn' => '9789791115555',
                'synopsis' => 'Uraian sejarah Indonesia dari masa kolonial hingga reformasi.',
                'copies' => 2,
            ],
            [
                'category' => 'Teknologi',
                'title' => 'Dasar Pemrograman Web',
                'author' => 'Rizky Pratama',
                'publisher' => 'Informatika',
                'year' => 2022,
                'isbn' => '9786234567890',
                'synopsis' => 'Pengantar HTML, CSS, JavaScript, dan dasar pengembangan web.',
                'copies' => 3,
            ],
            [
                'category' => 'Sastra',
                'title' => 'Kumpulan Puisi Chairil Anwar',
                'author' => 'Chairil Anwar',
                'publisher' => 'Pustaka Jaya',
                'year' => 1990,
                'isbn' => '9789794193001',
                'synopsis' => 'Antologi puisi yang menandai angkatan 45.',
                'copies' => 1,
            ],
        ];

        foreach ($catalog as $item) {
            $category = Category::query()->firstOrCreate(['name' => $item['category']]);

            $book = Book::query()->updateOrCreate(
                ['title' => $item['title']],
                [
                    'category_id' => $category->id,
                    'author' => $item['author'],
                    'publisher' => $item['publisher'],
                    'publication_year' => $item['year'],
                    'isbn' => $item['isbn'],
                    'synopsis' => $item['synopsis'],
                ],
            );

            for ($i = 1; $i <= $item['copies']; $i++) {
                BookCopy::query()->updateOrCreate(
                    ['copy_code' => sprintf('BK-%s-%03d', strtoupper(substr($category->slug, 0, 3)), $book->id * 100 + $i)],
                    [
                        'book_id' => $book->id,
                        'shelf_location' => 'Rak '.strtoupper(substr($category->name, 0, 1)).'-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                        'status' => CopyStatus::Available,
                    ],
                );
            }
        }
    }
}
