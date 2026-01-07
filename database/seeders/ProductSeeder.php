<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;
use App\Models\User;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all category and user
        $users = User::all();
        $categories = Category::all();

        // For each user, create 5 products with random categories
        foreach ($users as $user) {
            Product::factory()->count(5)->create([
                'user_id' => $user->id,
                'category_id' => $categories->random()->id,
            ]);
        }
    }
}
