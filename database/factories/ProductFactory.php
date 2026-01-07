<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Models\User;
use Illuminate\Models\Category;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(), // Automatically create a user
            'category_id' => Category::factory(), // Automatically create a category
            'name' => fake()->words(2, true),
            'image' => fake()->imageUrl(640, 480, 'products', true),
            'description' => fake()->paragraph(3),
            'price' => fake()->randomFloat(2, 10000, 1000000), // price between 10,000 and 1,000,000
            'stock' => fake()->numberBetween(0, 100), // stock between 0 and 100
        ];
    }
}
