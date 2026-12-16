<?php

use App\Models\Page;
use App\Models\User;
use App\Models\WorkspaceMember;

beforeEach(function () {
    config()->set('services.ws.shared_secret', 'internal-secret-0123456789abcdef');
});

function internalPageFor(User $user): Page
{
    $workspace = $user->workspaces()->firstOrFail();

    return Page::factory()->forWorkspace($workspace)->create();
}

function internalUser(): User
{
    $user = User::factory()->create();
    WorkspaceMember::factory()->owner()->create(['user_id' => $user->id]);

    return $user;
}

it('rejects ydoc endpoints without shared secret', function () {
    $user = internalUser();
    $page = internalPageFor($user);

    $this->getJson("/internal/pages/{$page->id}/ydoc")->assertUnauthorized();
    $this->postJson("/internal/pages/{$page->id}/content", [
        'ydoc_base64' => base64_encode('state'),
    ])->assertUnauthorized();
});

it('returns null ydoc when page has no persisted state', function () {
    $user = internalUser();
    $page = internalPageFor($user);

    $this->withHeaders([
        'Authorization' => 'Bearer internal-secret-0123456789abcdef',
    ])->getJson("/internal/pages/{$page->id}/ydoc")
        ->assertOk()
        ->assertJson(['ydoc_base64' => null]);
});

it('stores and reloads ydoc state across a service restart', function () {
    $user = internalUser();
    $page = internalPageFor($user);
    $state = random_bytes(64);

    $this->withHeaders([
        'Authorization' => 'Bearer internal-secret-0123456789abcdef',
    ])->postJson("/internal/pages/{$page->id}/content", [
        'ydoc_base64' => base64_encode($state),
    ])->assertOk()->assertJson(['stored' => true]);

    // Hocuspocus restarts and loads the document again.
    $this->withHeaders([
        'Authorization' => 'Bearer internal-secret-0123456789abcdef',
    ])->getJson("/internal/pages/{$page->id}/ydoc")
        ->assertOk()
        ->assertJson(['ydoc_base64' => base64_encode($state)]);

    // Flushing again is idempotent (updateOrCreate, not duplicate rows).
    $this->withHeaders([
        'Authorization' => 'Bearer internal-secret-0123456789abcdef',
    ])->postJson("/internal/pages/{$page->id}/content", [
        'ydoc_base64' => base64_encode($state),
    ])->assertOk();

    expect($page->content()->count())->toBe(1);
});

it('drops stored state for deleted pages instead of failing', function () {
    $user = internalUser();
    $page = internalPageFor($user);
    $page->delete();

    $this->withHeaders([
        'Authorization' => 'Bearer internal-secret-0123456789abcdef',
    ])->postJson("/internal/pages/{$page->id}/content", [
        'ydoc_base64' => base64_encode('late flush'),
    ])->assertOk()->assertJson(['stored' => false]);
});

it('returns null ydoc for unknown pages', function () {
    $this->withHeaders([
        'Authorization' => 'Bearer internal-secret-0123456789abcdef',
    ])->getJson('/internal/pages/999999/ydoc')
        ->assertOk()
        ->assertJson(['ydoc_base64' => null]);
});
