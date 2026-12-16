<?php

namespace Database\Factories;

use App\Models\Page;
use App\Models\PageContent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageContent>
 */
class PageContentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'page_id' => Page::factory(),
            'ydoc' => null,
            'content_json' => null,
        ];
    }
}
