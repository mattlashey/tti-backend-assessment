<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RateLimitingApiTest extends TestCase
{
    use RefreshDatabase;

    private const RATE_LIMIT_MAX = 5;

    protected function setUp(): void
    {
        parent::setUp();

        // Override API rate limit to a low value for testing (production uses 60/min)
        RateLimiter::for('api', function (Request $request) {
            $key = $request->user()
                ? 'user:' . $request->user()->getAuthIdentifier()
                : 'ip:' . $request->ip();

            return Limit::perMinute(self::RATE_LIMIT_MAX)->by($key);
        });
    }

    public function test_returns_429_when_rate_limit_exceeded(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Exhaust the rate limit
        for ($i = 0; $i < self::RATE_LIMIT_MAX; $i++) {
            $response = $this->getJson('/api/auth/me');
            $response->assertStatus(200);
        }

        // Next request should be rate limited
        $response = $this->getJson('/api/auth/me');
        $response->assertStatus(429)->assertJson(['message' => 'Too many requests.']);
    }

    public function test_unauthenticated_requests_share_ip_based_limit(): void
    {
        // Use GET /auth/google/redirect (no auth, returns 200) to exhaust limit
        for ($i = 0; $i < self::RATE_LIMIT_MAX; $i++) {
            $response = $this->getJson('/api/auth/google/redirect');
            $response->assertStatus(200);
        }

        // Next request should be rate limited
        $response = $this->getJson('/api/auth/google/redirect');
        $response->assertStatus(429)->assertJson(['message' => 'Too many requests.']);
    }
}
