<?php

namespace Database\Factories;

use App\Models\LibraryBook;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LibraryBook>
 */
class LibraryBookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'author' => fake()->name(),
            'status' => LibraryBook::STATUS_CURRENTLY_READING,
            'total_pages' => 320,
            'current_page' => 0,
            'genres' => [fake()->word()],
            'is_favorite' => false,
            'is_archive_pick' => false,
        ];
    }
}
