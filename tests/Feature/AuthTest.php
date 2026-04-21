<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_issue_token_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'clinician@example.test',
            'password' => Hash::make('secret-password'),
        ]);

        $response = $this->postJson('/api/auth/token', [
            'email' => 'clinician@example.test',
            'password' => 'secret-password',
            'device_name' => 'test-device',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.email', 'clinician@example.test')
            ->assertJsonStructure([
                'data' => [
                    'user' => ['id', 'name', 'email'],
                    'token',
                ],
            ]);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'test-device',
        ]);
    }

    public function test_cannot_issue_token_with_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'clinician@example.test',
            'password' => Hash::make('secret-password'),
        ]);

        $response = $this->postJson('/api/auth/token', [
            'email' => 'clinician@example.test',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_cannot_issue_token_for_nonexistent_user(): void
    {
        $response = $this->postJson('/api/auth/token', [
            'email' => 'ghost@example.test',
            'password' => 'any-password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_token_endpoint_validates_input(): void
    {
        $response = $this->postJson('/api/auth/token', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_logout_revokes_current_token(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret-password'),
        ]);

        $token = $this->postJson('/api/auth/token', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->json('data.token');

        $tokenId = explode('|', $token)[0];

        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $tokenId,
            'tokenable_id' => $user->id,
        ]);

        $logoutResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/logout');

        $logoutResponse->assertStatus(200)
            ->assertJsonPath('message', 'Token revoked.');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $tokenId,
        ]);
    }

    public function test_protected_endpoint_denies_unauthenticated_request(): void
    {
        $response = $this->postJson('/api/patients', [
            'name' => 'Walter White',
            'date_of_birth' => '1985-06-15',
            'mrn' => 'MRN-001',
        ]);

        $response->assertStatus(401);
    }

    public function test_protected_endpoint_allows_authenticated_request(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret-password'),
        ]);

        $tokenResponse = $this->postJson('/api/auth/token', [
            'email' => $user->email,
            'password' => 'secret-password',
        ]);

        $token = $tokenResponse->json('data.token');

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/patients', [
                'name' => 'Walter White',
                'date_of_birth' => '1985-06-15',
                'mrn' => 'MRN-001',
            ]);

        $response->assertStatus(201);
    }
}
