<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('user isRole methods return correct state.', function () {

    $clinician = User::factory()->clinician()->create();
    expect($clinician->isClinician())->toBeTrue();
    expect($clinician->isPatient())->toBeFalse();
    $patient = User::factory()->patient()->create();
    expect($patient->isPatient())->toBeTrue();
    expect($patient->isClinician())->toBeFalse();
});
