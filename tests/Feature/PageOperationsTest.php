<?php

use App\Models\Page;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;

use function Pest\Laravel\actingAs;

function workspaceFor(User $user, string $role = WorkspaceMember::ROLE_OWNER): Workspace
{
    $workspace = Workspace::factory()->create();
    WorkspaceMember::factory()->create([
        'workspace_id' => $workspace->id,
        'user_id' => $user->id,
        'role' => $role,
    ]);

    return $workspace;
}

function pageFor(Workspace $workspace): Page
{
    return Page::factory()->forWorkspace($workspace)->create();
}

it('creates a page and redirects to it', function () {
    $user = User::factory()->create();
    $workspace = workspaceFor($user);

    $response = actingAs($user)->post(route('pages.store'));

    $page = Page::firstOrFail();
    expect($page->workspace_id)->toBe($workspace->id)
        ->and($page->type)->toBe(Page::TYPE_PAGE)
        ->and($page->title)->toBe('');

    $response->assertRedirect(route('pages.show', $page->uuid));
});

it('creates a child page under a parent with incremented position', function () {
    $user = User::factory()->create();
    workspaceFor($user);

    $parent = Page::factory()->create(['title' => 'Parent', 'position' => 0]);
    $existing = Page::factory()->childOf($parent)->create(['position' => 0]);

    actingAs($user)->post(route('pages.store'), ['parent_id' => $parent->uuid]);

    $child = Page::where('parent_id', $parent->id)->orderByDesc('position')->firstOrFail();
    expect($child->uuid)->not->toBe($existing->uuid)
        ->and($child->position)->toBe(1);
});

it('rejects creating a child under a deleted parent', function () {
    $user = User::factory()->create();
    workspaceFor($user);

    $parent = Page::factory()->create();
    $parent->delete();

    actingAs($user)->post(route('pages.store'), ['parent_id' => $parent->uuid])
        ->assertSessionHasErrors('parent_id');
});

it('persists editor content as content_json and reloads it', function () {
    $user = User::factory()->create();
    workspaceFor($user);
    $page = Page::factory()->forWorkspace($user->workspaces->first())->create();

    $blocks = [
        [
            'type' => 'toggleHeading',
            'props' => ['level' => 2, 'isToggleable' => true],
            'content' => [['type' => 'text', 'text' => 'H', 'styles' => []]],
            'children' => [
                [
                    'type' => 'paragraph',
                    'content' => [['type' => 'text', 'text' => 'nested text', 'styles' => []]],
                    'children' => [],
                ],
            ],
        ],
    ];

    actingAs($user)->patch(route('pages.update', $page), [
        'content' => $blocks,
    ])->assertRedirect();

    $page->refresh();

    expect($page->content->content_json)->toBe($blocks);

    $response = actingAs($user)->get(route('pages.show', $page));

    expect($response->inertiaProps()['page']['content'])->toBe($blocks);
});

it('renames a page title and icon', function () {
    $user = User::factory()->create();
    workspaceFor($user);
    $page = Page::factory()->forWorkspace($user->workspaces->first())->create(['title' => '']);

    actingAs($user)->patch(route('pages.update', $page), [
        'title' => 'New Title',
        'icon' => '📄',
    ])->assertRedirect();

    expect($page->fresh()->title)->toBe('New Title')
        ->and($page->fresh()->icon)->toBe('📄');
});

it('returns the full page tree for the workspace', function () {
    $user = User::factory()->create();
    $workspace = workspaceFor($user);

    $parent = pageFor($workspace);
    $parent->update(['title' => 'A']);
    Page::factory()->childOf($parent)->create(['title' => 'B']);
    $other = Page::factory()->create(['title' => 'Other']);

    $response = actingAs($user)->get(route('pages.tree'))->assertOk();

    $uuids = collect($response->json())->pluck('uuid');
    expect($uuids)->toContain($parent->uuid)->not->toContain($other->uuid);
});

it('reorders a page into another parent', function () {
    $user = User::factory()->create();
    $workspace = workspaceFor($user);

    $page = pageFor($workspace);
    $target = Page::factory()->forWorkspace($workspace)->create(['title' => 'Target']);

    actingAs($user)->post(route('pages.reorder', $page), [
        'parent_id' => $target->uuid,
        'position' => 0,
    ])->assertRedirect();

    expect($page->fresh()->parent_id)->toBe($target->id)
        ->and($page->fresh()->position)->toBe(0);
});

it('trashes a page and cascades to descendants', function () {
    $user = User::factory()->create();
    $workspace = workspaceFor($user);

    $parent = pageFor($workspace);
    $child = Page::factory()->childOf($parent)->create();

    actingAs($user)->delete(route('pages.destroy', $parent))->assertRedirect();

    expect($parent->fresh()->trashed())->toBeTrue()
        ->and($child->fresh()->trashed())->toBeTrue()
        ->and(Page::onlyTrashed()->count())->toBe(2);
});

it('restores a trashed page with descendants', function () {
    $user = User::factory()->create();
    $workspace = workspaceFor($user);

    $parent = pageFor($workspace);
    $child = Page::factory()->childOf($parent)->create();
    $parent->delete();

    actingAs($user)->post(route('pages.restore', $parent->uuid))->assertRedirect();

    expect($parent->fresh()->trashed())->toBeFalse()
        ->and($child->fresh()->trashed())->toBeFalse();
});

it('blocks non-members from page operations', function () {
    $user = User::factory()->create();
    workspaceFor($user);

    $page = Page::factory()->create();
    $other = User::factory()->create();

    actingAs($other)->get(route('pages.show', $page))->assertForbidden();
    actingAs($other)->patch(route('pages.update', $page), ['title' => 'Hacked'])->assertForbidden();
    actingAs($other)->delete(route('pages.destroy', $page))->assertForbidden();
    actingAs($other)->post(route('pages.reorder', $page), ['position' => 0])->assertForbidden();
});

it('requires authentication for page routes', function () {
    $page = Page::factory()->create();

    $this->post(route('pages.store'))->assertRedirect(route('login'));
    $this->get(route('pages.show', $page))->assertRedirect(route('login'));
    $this->get(route('pages.tree'))->assertRedirect(route('login'));
});
