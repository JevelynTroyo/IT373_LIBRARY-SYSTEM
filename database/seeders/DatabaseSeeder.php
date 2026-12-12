<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'user@example.com',
        ]);

        $this->call([CategorySeeder::class, BookSeeder::class]);
        Book::factory()->count(50)->create()->each(function (Book $book): void {
            BookCopy::create([
                'book_id' => $book->id,
                'barcode' => 'LIB'.Str::upper(Str::random(10)),
            ]);
        });
    }
}
