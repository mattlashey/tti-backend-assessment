<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('update patient->user_id with user->id.', function () {
    $user = User::factory()->patient()->create();
    $patient = Patient::create(['name' => 'patient', 'date_of_birth' => '1990-01-01', 'mrn' => 'MRN-E1']);
    $patient->update(['user_id' => $user->id]);
    expect($patient->user_id)->toBe($user->id);
});
