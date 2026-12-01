<?php

namespace Database\Factories;

use App\Models\StickyNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StickyNote> */
class StickyNoteFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'body' => fake()->sentence(),
            'color' => 'yellow',
        ];
    }
}
