<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            'Fiction',
            'Reference',
            'Filipiniana',
            'Romance',
            'Teen Fiction',
            'Fantasy',
            'Horror',
            'Mystery',
            'Sci-Fi',
            'Action',
            'Paranormal',
            'Thriller',
            'Slice of Life',
        ] as $name) {
            Category::updateOrCreate(['name' => $name]);
        }
    }
}
