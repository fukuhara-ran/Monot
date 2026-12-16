<?php

namespace Database\Factories;

use App\Models\Page;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'parent_id' => null,
            'type' => Page::TYPE_PAGE,
            'title' => fake()->words(2, true),
            'icon' => null,
            'position' => 0,
            'properties' => [],
        ];
    }

    public function forWorkspace(Workspace $workspace): static
    {
        return $this->state(fn (): array => [
            'workspace_id' => $workspace->id,
        ]);
    }

    public function database(): static
    {
        return $this->state(fn (): array => [
            'type' => Page::TYPE_DATABASE,
            'properties' => [
                'schema' => [],
                'views' => [],
            ],
        ]);
    }

    public function childOf(Page $parent): static
    {
        return $this->state(fn (): array => [
            'workspace_id' => $parent->workspace_id,
            'parent_id' => $parent->id,
        ]);
    }
}
