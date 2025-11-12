<?php

namespace Database\Factories;

use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        static $position = 1;

        return [
            'title' => fake()->sentence(4),
            'notes' => fake()->optional()->sentences(2, true),
            'status' => Task::STATUS_PENDING,
            'position' => $position++,
        ];
    }
}
