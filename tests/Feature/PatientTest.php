<?php

namespace Tests\Feature;

use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_a_patient(): void
    {
        $this->postJson('/api/patients', [
            'name'          => 'Jane Doe',
            'date_of_birth' => '1990-01-15',
            'mrn'           => 'MRN-001',
        ])
        ->assertStatus(201)
        ->assertJsonPath('data.name', 'Jane Doe')
        ->assertJsonPath('data.mrn',  'MRN-001');
    }

    public function test_duplicate_mrn_is_rejected(): void
    {
        Patient::create(['name' => 'A', 'date_of_birth' => '1990-01-01', 'mrn' => 'DUPE']);

        $this->postJson('/api/patients', [
            'name'          => 'B',
            'date_of_birth' => '1991-06-01',
            'mrn'           => 'DUPE',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('mrn');
    }
}
