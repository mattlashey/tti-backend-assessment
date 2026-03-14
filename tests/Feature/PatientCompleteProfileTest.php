<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\AuthenticatesApi;

class PatientCompleteProfileTest extends TestCase
{
    use RefreshDatabase, AuthenticatesApi;

    public function test_patient_can_complete_profile_and_receives_mrn(): void
    {
        $patient = Patient::create([
            'email' => 'patient@example.com',
            'mrn' => 'MRN-' . \Illuminate\Support\Str::uuid(),
        ]);

        $user = User::factory()->create([
            'email' => 'patient@example.com',
            'role' => 'patient',
            'patient_id' => $patient->id,
        ]);

        $token = $user->createToken('api-token')->plainTextToken;
        $headers = ['Authorization' => 'Bearer ' . $token];

        $response = $this->postJson('/api/patients/complete-profile', [
            'name' => 'John Doe',
            'date_of_birth' => '1990-05-15',
            'email' => 'patient@example.com',
        ], $headers);

        $response->assertStatus(200)
            ->assertJsonStructure(['mrn', 'id', 'name', 'date_of_birth'])
            ->assertJson([
                'name' => 'John Doe',
                'date_of_birth' => '1990-05-15',
                'mrn' => $patient->mrn,
            ]);

        $patient->refresh();
        $this->assertSame('John Doe', $patient->name);
        $this->assertSame('1990-05-15', $patient->date_of_birth->format('Y-m-d'));
    }

    public function test_complete_profile_returns_404_when_no_patient_for_email(): void
    {
        $response = $this->postJson('/api/patients/complete-profile', [
            'name' => 'John Doe',
            'date_of_birth' => '1990-05-15',
            'email' => 'unknown@example.com',
        ], $this->authHeaders());

        $response->assertStatus(404)
            ->assertJson(['message' => 'No patient record found for this email.']);
    }

    public function test_patient_cannot_complete_profile_for_another_email(): void
    {
        $otherPatient = Patient::create([
            'email' => 'other@example.com',
            'mrn' => 'MRN-' . \Illuminate\Support\Str::uuid(),
        ]);

        $user = User::factory()->create([
            'email' => 'me@example.com',
            'role' => 'patient',
        ]);

        $token = $user->createToken('api-token')->plainTextToken;

        $response = $this->postJson('/api/patients/complete-profile', [
            'name' => 'Hacker',
            'date_of_birth' => '1990-01-01',
            'email' => 'other@example.com',
        ], ['Authorization' => 'Bearer ' . $token]);

        $response->assertStatus(403)
            ->assertJson(['message' => 'You can only complete your own profile.']);
    }

    public function test_admin_can_complete_profile_for_any_patient(): void
    {
        $patient = Patient::create([
            'email' => 'anypatient@example.com',
            'mrn' => 'MRN-' . \Illuminate\Support\Str::uuid(),
        ]);

        $response = $this->postJson('/api/patients/complete-profile', [
            'name' => 'Jane Doe',
            'date_of_birth' => '1985-03-20',
            'email' => 'anypatient@example.com',
        ], $this->authHeaders());

        $response->assertStatus(200)
            ->assertJson(['mrn' => $patient->mrn]);

        $patient->refresh();
        $this->assertSame('Jane Doe', $patient->name);
    }
}
