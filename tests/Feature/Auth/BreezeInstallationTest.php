<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;

class BreezeInstallationTest extends TestCase
{
    use RefreshDatabase;

    public function test_breeze_routes_are_registered(): void
    {
        $this->assertTrue(app('router')->has('login'), 'Login route not registered');
        $this->assertTrue(app('router')->has('register'), 'Register route not registered');
        $this->assertTrue(app('router')->has('password.request'), 'Password reset request route not registered');
        $this->assertTrue(app('router')->has('password.email'), 'Password reset email route not registered');
        $this->assertTrue(app('router')->has('password.reset'), 'Password reset route not registered');
        $this->assertTrue(app('router')->has('password.store'), 'Password store route not registered');
        $this->assertTrue(app('router')->has('verification.notice'), 'Email verification notice route not registered');
        $this->assertTrue(app('router')->has('verification.verify'), 'Email verification route not registered');
        $this->assertTrue(app('router')->has('verification.send'), 'Email verification send route not registered');
        $this->assertTrue(app('router')->has('logout'), 'Logout route not registered');
        $this->assertTrue(app('router')->has('profile'), 'Profile route not registered');
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
    }

    public function test_users_can_authenticate(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));
    }

    public function test_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
        ]);
    }

    public function test_users_can_reset_password(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/forgot-password', [
            'email' => $user->email,
        ]);

        $response->assertSessionHas('status');
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_profile_page_requires_authentication(): void
    {
        $response = $this->get('/profile');
        $response->assertRedirect('/login');

        $user = User::factory()->create();
        $response = $this->actingAs($user)->get('/profile');
        $response->assertStatus(200);
    }

    public function test_user_model_has_password_field(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('test-password'),
        ]);

        $this->assertNotNull($user->password);
        $this->assertTrue(password_verify('test-password', $user->password));
    }

    public function test_user_model_has_email_verified_at_field(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->assertNotNull($user->email_verified_at);
    }

    public function test_user_model_has_remember_token_field(): void
    {
        $user = User::factory()->create();
        $user->remember_token = 'test-token';
        $user->save();

        $this->assertEquals('test-token', $user->fresh()->remember_token);
    }

    public function test_password_reset_tokens_table_exists(): void
    {
        $this->assertTrue(\Schema::hasTable('password_reset_tokens'));
    }

    public function test_workos_dependency_removed(): void
    {
        $composerJson = json_decode(file_get_contents(base_path('composer.json')), true);
        $this->assertArrayNotHasKey('laravel/workos', $composerJson['require'] ?? []);
    }

    public function test_workos_middleware_not_registered(): void
    {
        $kernel = app(\Illuminate\Contracts\Http\Kernel::class);
        $middlewareGroups = $kernel->getMiddlewareGroups();

        foreach ($middlewareGroups as $group => $middlewares) {
            foreach ($middlewares as $middleware) {
                $this->assertStringNotContainsString('WorkOS', $middleware);
            }
        }
    }
}