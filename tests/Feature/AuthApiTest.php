<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Mockery;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_request_returns_401(): void
    {
        $response = $this->getJson('/api/patients/1/submissions');

        $response->assertStatus(401);
    }

    public function test_google_callback_creates_user_and_returns_token(): void
    {
        $socialiteUser = Mockery::mock(SocialiteUserContract::class);
        $socialiteUser->shouldReceive('getEmail')->andReturn('google@example.com');
        $socialiteUser->shouldReceive('getName')->andReturn('Google User');
        $socialiteUser->shouldReceive('getId')->andReturn('google-123');

        $providerMock = Mockery::mock(GoogleProvider::class);
        $providerMock->shouldReceive('stateless')->andReturnSelf();
        $providerMock->shouldReceive('user')->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($providerMock);

        $response = $this->getJson('/api/auth/google/callback?code=mock-code');

        $response->assertStatus(200)
            ->assertJsonStructure(['access_token', 'token_type', 'user'])
            ->assertJsonPath('user.email', 'google@example.com')
            ->assertJsonPath('user.role', 'patient');

        $this->assertDatabaseHas('users', [
            'email' => 'google@example.com',
            'provider' => 'google',
            'provider_id' => 'google-123',
        ]);

        $user = User::where('email', 'google@example.com')->first();
        $this->assertNotNull($user->patient_id);
        $patient = Patient::find($user->patient_id);
        $this->assertNotNull($patient);
        $this->assertSame('google@example.com', $patient->email);
        $this->assertTrue(str_starts_with($patient->mrn, 'MRN-'));
    }
}
