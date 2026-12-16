<?php

namespace Database\Factories;

use App\Models\Page;
use App\Models\PageSnapshot;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageSnapshot>
 */
class PageSnapshotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'page_id' => Page::factory(),
            'user_id' => User::factory(),
            'ydoc' => fake()->sha256(),
        ];
    }
}
