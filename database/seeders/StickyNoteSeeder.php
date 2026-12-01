<?php

namespace Database\Seeders;

use App\Models\StickyNote;
use App\Models\User;
use Illuminate\Database\Seeder;

class StickyNoteSeeder extends Seeder
{
    public function run(): void
    {
        StickyNote::factory()->count(3)->recycle(User::factory()->create())->create();
    }
}
