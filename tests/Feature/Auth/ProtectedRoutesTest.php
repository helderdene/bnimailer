<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProtectedRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_requires_authentication(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');

        $user = User::factory()->create();
        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertStatus(200);
    }

    public function test_profile_requires_authentication(): void
    {
        $response = $this->get('/profile');
        $response->assertRedirect('/login');

        $user = User::factory()->create();
        $response = $this->actingAs($user)->get('/profile');
        $response->assertStatus(200);
    }

    public function test_settings_routes_require_authentication(): void
    {
        $response = $this->get('/settings/profile');
        $response->assertRedirect('/login');

        $response = $this->get('/settings/appearance');
        $response->assertRedirect('/login');

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/settings/profile');
        $response->assertStatus(200);

        $response = $this->actingAs($user)->get('/settings/appearance');
        $response->assertStatus(200);
    }

    public function test_guest_routes_redirect_authenticated_users(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/login');
        $response->assertRedirect('/dashboard');

        $response = $this->actingAs($user)->get('/register');
        $response->assertRedirect('/dashboard');
    }

    public function test_verified_middleware_works(): void
    {
        // User without verified email
        $unverifiedUser = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($unverifiedUser)->get('/dashboard');
        $response->assertRedirect('/verify-email');

        // User with verified email
        $verifiedUser = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($verifiedUser)->get('/dashboard');
        $response->assertStatus(200);
    }
}