<?php

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;

use function Pest\Laravel\actingAs;

it('registers a user and provisions a single workspace with owner role', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Reksa Pratama',
        'email' => 'reksa@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();

    $user = User::where('email', 'reksa@example.com')->firstOrFail();

    $workspaces = Workspace::whereHas('memberships', fn ($query) => $query->where('user_id', $user->id))->get();
    expect($workspaces)->toHaveCount(1)
        ->and(WorkspaceMember::where('user_id', $user->id)->firstOrFail()->role)
        ->toBe(WorkspaceMember::ROLE_OWNER);
});

it('blocks guest access to protected routes', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('redirects guests from home to login', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
});

it('redirects authenticated users from home to dashboard', function () {
    $user = User::factory()->create();
    WorkspaceMember::factory()->owner()->create(['user_id' => $user->id]);

    actingAs($user)->get(route('home'))->assertRedirect(route('dashboard'));
});

it('logs in with valid credentials', function () {
    $user = User::factory()->create(['password' => 'password']);
    WorkspaceMember::factory()->owner()->create(['user_id' => $user->id]);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();
});

it('rejects invalid credentials', function () {
    $user = User::factory()->create(['password' => 'password']);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('logs out and invalidates the session', function () {
    $user = User::factory()->create();
    WorkspaceMember::factory()->owner()->create(['user_id' => $user->id]);

    actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest();
});

it('prevents duplicate registration emails', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->post(route('register.store'), [
        'name' => 'Other',
        'email' => 'taken@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});
