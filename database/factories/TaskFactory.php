<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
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
        return [
            'company_id' => fn () => Company::query()->orderBy('id')->value('id'),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->sentence(),
            'due_date' => fake()->optional()->dateTimeBetween('now', '+1 month'),
            'status' => 'todo',
        ];
    }

    public function done(): static
    {
        return $this->state(fn (): array => ['status' => 'done']);
    }
}
