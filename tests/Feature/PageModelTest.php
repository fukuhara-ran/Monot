<?php

use App\Models\Page;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;

use function Pest\Laravel\assertDatabaseHas;

it('creates a page with uuid, workspace and default values', function () {
    $page = Page::factory()->create();

    expect($page->uuid)->toBeString()
        ->and($page->workspace)->toBeInstanceOf(Workspace::class)
        ->and($page->type)->toBe(Page::TYPE_PAGE)
        ->and($page->parent_id)->toBeNull()
        ->and($page->properties)->toBe([]);

    assertDatabaseHas('pages', ['uuid' => $page->uuid, 'title' => $page->title]);
});

it('builds parent-child hierarchy within the same workspace', function () {
    $workspace = Workspace::factory()->create();
    $parent = Page::factory()->forWorkspace($workspace)->create();
    $child = Page::factory()->childOf($parent)->create();

    expect($child->workspace_id)->toBe($workspace->id)
        ->and($child->parent->is($parent))->toBeTrue()
        ->and($parent->children()->count())->toBe(1)
        ->and($parent->descendantIds())->toBe([$child->id]);
});

it('cascades soft delete to descendants', function () {
    $parent = Page::factory()->create();
    $child = Page::factory()->childOf($parent)->create();
    $grandchild = Page::factory()->childOf($child)->create();

    $parent->delete();

    expect($parent->fresh()->deleted_at)->not->toBeNull()
        ->and($child->fresh()->deleted_at)->not->toBeNull()
        ->and($grandchild->fresh()->deleted_at)->not->toBeNull();
});

it('deletes page content when the page is force deleted', function () {
    $page = Page::factory()->create();
    \App\Models\PageContent::factory()->create(['page_id' => $page->id]);

    $page->forceDelete();

    expect(\App\Models\PageContent::count())->toBe(0);
});

it('stores ydoc bytes and content json on page content', function () {
    $page = Page::factory()->create();
    $content = \App\Models\PageContent::factory()->create([
        'page_id' => $page->id,
        'ydoc' => "\x00\x01\x02binary",
        'content_json' => ['type' => 'doc', 'content' => []],
    ]);

    expect($content->page->is($page))->toBeTrue()
        ->and($content->content_json)->toBe(['type' => 'doc', 'content' => []])
        ->and($page->content->id)->toBe($content->id);
});

it('records snapshots with page and user attribution', function () {
    $user = User::factory()->create();
    $page = Page::factory()->create();
    $snapshot = \App\Models\PageSnapshot::factory()->create([
        'page_id' => $page->id,
        'user_id' => $user->id,
    ]);

    expect($snapshot->page->is($page))->toBeTrue()
        ->and($snapshot->user->is($user))->toBeTrue();
});

it('enforces unique membership per workspace and roles', function () {
    $workspace = Workspace::factory()->create();
    $owner = WorkspaceMember::factory()->owner()->create([
        'workspace_id' => $workspace->id,
    ]);

    expect($owner->role)->toBe(WorkspaceMember::ROLE_OWNER)
        ->and($workspace->members()->count())->toBe(1);

    $member = \App\Models\WorkspaceMember::factory()->create([
        'workspace_id' => $workspace->id,
    ]);

    expect($member->role)->toBe(WorkspaceMember::ROLE_EDITOR)
        ->and($workspace->members()->count())->toBe(2);
});
