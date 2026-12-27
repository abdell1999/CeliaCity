<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the login and registration pages for guests', function (): void {
    $this->withoutVite()
        ->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->component('Auth/Login', false));

    $this->withoutVite()
        ->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->component('Auth/Register', false));
});

it('registers a user with minimal PII, hashes password, and blocks privilege escalation', function (): void {
    $response = $this->post(route('register.store'), [
        'name' => 'Ana Celiac',
        'email' => 'ana@example.com',
        'password' => 'SecurePass#2026',
        'password_confirmation' => 'SecurePass#2026',
        'is_super_admin' => true,
    ]);

    $response->assertRedirect(route('platform.home'));
    $response->assertSessionHas('success');

    $user = User::query()->where('email', 'ana@example.com')->firstOrFail();

    expect($user->name)->toBe('Ana Celiac');
    expect($user->password)->not->toBe('SecurePass#2026');
    expect(Hash::check('SecurePass#2026', $user->password))->toBeTrue();
    expect($user->is_super_admin)->toBeFalse();
    $this->assertAuthenticatedAs($user);
});

it('authenticates a user, regenerates session id, and rate limits login after 5 failed attempts', function (): void {
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'password' => 'ValidPass#2026',
    ]);

    $this->withSession(['_marker' => 'before']);
    $initialSessionId = session()->getId();

    $response = $this->post(route('login.store'), [
        'email' => 'user@example.com',
        'password' => 'ValidPass#2026',
        'remember' => true,
    ]);

    $response->assertRedirect(route('platform.home'));
    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($initialSessionId);

    $this->post(route('logout'))->assertRedirect('/');
    $this->assertGuest();

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('login.store'), [
            'email' => 'throttled@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    $this->post(route('login.store'), [
        'email' => 'throttled@example.com',
        'password' => 'wrong-password',
    ])->assertTooManyRequests();
});

it('logs out an authenticated user and invalidates the session', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['custom_key' => 'secret-value'])
        ->post(route('logout'))
        ->assertRedirect('/')
        ->assertSessionMissing('custom_key');

    $this->assertGuest();
});

it('redirects guests away from profile routes', function (): void {
    $this->get(route('profile.edit'))->assertRedirect(route('login'));
    $this->patch(route('profile.update'), ['name' => 'Test', 'email' => 'a@b.com'])->assertRedirect(route('login'));
    $this->put(route('profile.password'), [])->assertRedirect(route('login'));
    $this->delete(route('profile.destroy'), [])->assertRedirect(route('login'));
});

it('renders profile edit with a safe user projection without sensitive fields', function (): void {
    $user = User::factory()->create([
        'name' => 'Maria Gomez',
        'email' => 'maria@example.com',
        'avatar_path' => 'avatars/maria.webp',
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Profile/Edit', false)
            ->has('user', fn (Assert $prop): Assert => $prop
                ->where('id', $user->id)
                ->where('name', 'Maria Gomez')
                ->where('email', 'maria@example.com')
                ->where('avatarPath', 'avatars/maria.webp')
                ->missing('password')
                ->missing('remember_token')
            )
        );
});

it('updates profile name without clearing email verification and clears it when email changes', function (): void {
    $user = User::factory()->create([
        'name' => 'Original Name',
        'email' => 'original@example.com',
        'email_verified_at' => now(),
    ]);

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Updated Name',
            'email' => 'original@example.com',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->name)->toBe('Updated Name');
    expect($user->email_verified_at)->not->toBeNull();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Updated Name',
            'email' => 'changed@example.com',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->email)->toBe('changed@example.com');
    expect($user->email_verified_at)->toBeNull();
});

it('requires valid current password to update password and hashes the new password', function (): void {
    $user = User::factory()->create([
        'password' => 'CurrentPass#2026',
    ]);

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->put(route('profile.password'), [
            'current_password' => 'WrongPass#2026',
            'password' => 'NewSecurePass#2026',
            'password_confirmation' => 'NewSecurePass#2026',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors('current_password');

    $user->refresh();
    expect(Hash::check('CurrentPass#2026', $user->password))->toBeTrue();

    $this->actingAs($user)
        ->withSession(['_marker' => 'before'])
        ->put(route('profile.password'), [
            'current_password' => 'CurrentPass#2026',
            'password' => 'NewSecurePass#2026',
            'password_confirmation' => 'NewSecurePass#2026',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect(Hash::check('NewSecurePass#2026', $user->password))->toBeTrue();
});

it('requires valid current password to delete account, cascades sessions, and logs out', function (): void {
    $user = User::factory()->create([
        'password' => 'DeletePass#2026',
    ]);

    $sessionId = Str::random(40);
    DB::table('sessions')->insert([
        'id' => $sessionId,
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'PestTest',
        'payload' => base64_encode('payload'),
        'last_activity' => time(),
    ]);

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'WrongPassword',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors('password');

    $this->assertDatabaseHas('users', ['id' => $user->id]);
    $this->assertDatabaseHas('sessions', ['id' => $sessionId]);

    $this->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'DeletePass#2026',
        ])
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['id' => $user->id]);
    $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
});
