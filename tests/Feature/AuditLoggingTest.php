<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\AuthenticatesApi;

class AuditLoggingTest extends TestCase
{
    use RefreshDatabase, AuthenticatesApi;

    public function test_patient_creation_logs_model_and_request_audit_entries(): void
    {
        $response = $this->postJson('/api/patients', [
            'name' => 'Audit Patient',
            'date_of_birth' => '1989-01-01',
            'mrn' => 'MRNAUD1',
        ], $this->authHeaders());

        $response->assertStatus(201);
        $patientId = (int) $response->json('id');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'patient.created',
            'auditable_type' => Patient::class,
            'auditable_id' => $patientId,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'api.request',
            'route' => 'api/patients',
            'method' => 'POST',
            'status_code' => 201,
        ]);
    }

    public function test_safe_delete_logs_patient_updated_entry_with_inactive_status(): void
    {
        $patient = Patient::create([
            'name' => 'Deactivate Me',
            'date_of_birth' => '1990-01-01',
            'mrn' => 'MRNAUD2',
        ]);

        $response = $this->deleteJson("/api/patients/{$patient->id}", [], $this->authHeaders());
        $response->assertStatus(200);

        $audit = AuditLog::query()
            ->where('action', 'patient.updated')
            ->where('auditable_type', Patient::class)
            ->where('auditable_id', $patient->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame(false, $audit->new_values['is_active'] ?? null);
        $this->assertSame(true, $audit->old_values['is_active'] ?? null);
    }
}
