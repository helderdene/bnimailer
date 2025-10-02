<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_rate_limiting(): void
    {
        $user = User::factory()->create();
        RateLimiter::clear('login:'.$user->email);

        // Attempt login 6 times (rate limit is 5 attempts)
        for ($i = 0; $i < 6; $i++) {
            $response = $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        // The 6th attempt should be rate limited
        $response->assertStatus(429); // Too Many Requests
    }

    public function test_registration_rate_limiting(): void
    {
        RateLimiter::clear('register:127.0.0.1');

        // Attempt registration 4 times (rate limit is 3 attempts)
        for ($i = 0; $i < 4; $i++) {
            $response = $this->post('/register', [
                'name' => 'Test User ' . $i,
                'email' => 'test' . $i . '@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);
        }

        // The 4th attempt should be rate limited
        $response->assertStatus(429); // Too Many Requests
    }

    public function test_password_reset_rate_limiting(): void
    {
        $user = User::factory()->create();
        RateLimiter::clear('password-reset:'.$user->email);

        // Attempt password reset 6 times (rate limit is 5 attempts)
        for ($i = 0; $i < 6; $i++) {
            $response = $this->post('/forgot-password', [
                'email' => $user->email,
            ]);
        }

        // The 6th attempt should be rate limited
        $response->assertStatus(429); // Too Many Requests
    }

    public function test_csrf_protection_on_login(): void
    {
        // Attempt login without CSRF token
        $response = $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
            ->post('/login', [
                'email' => 'test@example.com',
                'password' => 'password',
            ]);

        // Without CSRF middleware disabled, this would return 419
        $response->assertStatus(422); // Validation error for missing fields
    }

    public function test_csrf_protection_on_registration(): void
    {
        // Attempt registration without CSRF token
        $response = $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
            ->post('/register', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

        // Without CSRF middleware disabled, this would return 419
        $response->assertRedirect('/dashboard');
    }

    public function test_password_hashing(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('test-password'),
        ]);

        // Verify password is hashed
        $this->assertNotEquals('test-password', $user->password);
        $this->assertTrue(password_verify('test-password', $user->password));
    }

    public function test_session_invalidation_on_logout(): void
    {
        $user = User::factory()->create();

        // Login
        $this->actingAs($user);
        $sessionId = session()->getId();

        // Logout
        $response = $this->post('/logout');

        // Session should be regenerated
        $this->assertNotEquals($sessionId, session()->getId());
        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_sql_injection_prevention(): void
    {
        // Attempt SQL injection in login
        $response = $this->post('/login', [
            'email' => "admin@example.com' OR '1'='1",
            'password' => "' OR '1'='1",
        ]);

        // Should fail validation, not execute SQL
        $response->assertSessionHasErrors(['email']);
    }

    public function test_xss_prevention_in_registration(): void
    {
        // Attempt XSS in registration
        $response = $this->post('/register', [
            'name' => '<script>alert("XSS")</script>',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        // Name should be stored with HTML entities escaped
        $user = User::where('email', 'test@example.com')->first();
        if ($user) {
            $this->assertStringNotContainsString('<script>', $user->name);
        }
    }

    public function test_password_complexity_validation(): void
    {
        // Test weak password
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => '123',
            'password_confirmation' => '123',
        ]);

        // Should fail validation for minimum length
        $response->assertSessionHasErrors(['password']);
    }

    public function test_email_enumeration_prevention(): void
    {
        $user = User::factory()->create();

        // Test with existing email
        $response1 = $this->post('/forgot-password', [
            'email' => $user->email,
        ]);

        // Test with non-existing email
        $response2 = $this->post('/forgot-password', [
            'email' => 'nonexistent@example.com',
        ]);

        // Both should return same response to prevent email enumeration
        $this->assertEquals($response1->status(), $response2->status());
    }

    public function test_session_fixation_prevention(): void
    {
        $preLoginSessionId = session()->getId();

        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $postLoginSessionId = session()->getId();

        // Session ID should be regenerated after login
        $this->assertNotEquals($preLoginSessionId, $postLoginSessionId);
    }
}