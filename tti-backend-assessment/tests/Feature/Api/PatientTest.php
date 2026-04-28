<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Patient;
use App\Models\Instrument;
use App\Models\InstrumentQuestion;
use App\Models\InstrumentSubmission;
use App\Models\InstrumentSubmissionAnswer;

class PatientTest extends TestCase
{
    use RefreshDatabase;
    /**
     * A basic feature test example.
     */

    // Route::post('/patients', [PatientController::class, 'create']); 

    public function test_create_patient_success(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/patients', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'date_of_birth' => '1990-01-01',
            'medical_record_number' => 'MRN987654',
        ]);

        $response->assertStatus(201);
    }

    public function test_create_nonexistent_user_patient_success(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/patients', [
            'name' => 'John Doe',
            'email' => 'test@example.com',
            'date_of_birth' => '1990-01-01',
            'medical_record_number' => 'MRN135792',
        ]);

        $response->assertStatus(201);
    }

    public function test_create_patient_no_medical_record_number_failure(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/patients', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'date_of_birth' => '1990-01-01',
            'medical_record_number' => '',
        ]);

        $response->assertStatus(422);
    }

    public function test_create_nonexistent_user_patient_failure(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/patients', [
            'name' => 'John Doe',
            'email' => null,
            'date_of_birth' => '1990-01-01',
            'medical_record_number' => 'MRN135792',
        ]);

        $response->assertStatus(422);
    }

    public function test_create_existing_user_patient_failure(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/patients', [
            'name' => 'Patient User',
            'email' => '',
            'date_of_birth' => '1990-01-01',
            'medical_record_number' => 'MRN135792',
        ]);

        $response->assertStatus(422);
    }

    public function test_create_duplicate_patient_medical_record_number_failure(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/patients', [
            'name' => 'Patient User',
            'email' => '',
            'date_of_birth' => '1990-01-01',
            'medical_record_number' => 'MRN123456', //already exists in seeder
        ]);

        $response->assertStatus(422);
    }

    
    // Route::get('/patients/{patientId}/summary', [PatientController::class, 'summary']);

    public function test_get_summary_success(): void
    {
        $user = User::factory()->create();
        $patient = Patient::create([
            'user_id' => $user->id,
            'date_of_birth' => '1990-01-01',
            'medical_record_number' => 'MRN999999',
        ]);
        
        $instrument = Instrument::create([
            'title' => 'Test Instrument',
            'description' => 'Test Description',
        ]);
        
        $question = InstrumentQuestion::create([
            'instrument_id' => $instrument->id,
            'prompt' => 'How are you feeling?',
            'response_type' => 'scale_1_5',
            'order' => 1,
        ]);
        
        $submission = InstrumentSubmission::create([
            'patient_id' => $patient->id,
            'instrument_id' => $instrument->id,
            'submitted_at' => now(),
        ]);
        
        InstrumentSubmissionAnswer::create([
            'instrument_submission_id' => $submission->id,
            'instrument_question_id' => $question->id,
            'response' => '4',
        ]);
        
        $response = $this->actingAs($user, 'sanctum')->get("/api/patients/{$patient->id}/summary?instrument_id={$instrument->id}");

        $response->assertStatus(200);
    }
}
