<?php

use App\Models\Page;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

use function Pest\Laravel\actingAs;

function tokenWorkspaceFor(User $user): Workspace
{
    $workspace = Workspace::factory()->create();
    WorkspaceMember::factory()->create([
        'workspace_id' => $workspace->id,
        'user_id' => $user->id,
        'role' => WorkspaceMember::ROLE_OWNER,
    ]);

    return $workspace;
}

it('issues a short-lived page-scoped token for members', function () {
    $user = User::factory()->create();
    $workspace = tokenWorkspaceFor($user);
    $page = Page::factory()->forWorkspace($workspace)->create();

    config()->set('services.ws.token_secret', 'test-secret-0123456789abcdef0123456789abcdef');
    config()->set('services.ws.token_ttl', 60);

    $response = actingAs($user)->post(route('pages.token', $page))->assertOk();

    $token = $response->json('token');

    $claims = (array) JWT::decode($token, new Key('test-secret-0123456789abcdef0123456789abcdef', 'HS256'));

    expect($claims['sub'])->toBe((string) $user->id)
        ->and($claims['wid'])->toBe((string) $workspace->id)
        ->and($claims['pid'])->toBe((string) $page->id)
        ->and($claims['exp'] - $claims['iat'])->toBe(60)
        ->and($response->json('expires_in'))->toBe(60);
});

it('rejects token issuance for non-members', function () {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->create();
    $page = Page::factory()->forWorkspace($workspace)->create();

    actingAs($user)->post(route('pages.token', $page))->assertForbidden();
});

it('requires authentication for token issuance', function () {
    $workspace = Workspace::factory()->create();
    $page = Page::factory()->forWorkspace($workspace)->create();

    $this->post(route('pages.token', $page))->assertRedirect(route('login'));
});
