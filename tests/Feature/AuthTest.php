<?php

use App\Models\Patient;
use App\Models\User;

// register
test('clinician can register', function () {
    $response = $this->postJson('/api/auth/register', [
        'name'                  => 'Dr. Smith',
        'email'                 => 'dr.smith@example.com',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
        'role'                  => 'clinician',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.role', 'clinician')
        ->assertJsonStructure(['data', 'token']);

    $this->assertDatabaseHas('users', ['email' => 'dr.smith@example.com']);
});

test('patient can register and is linked to their patient record', function () {
    $patient = Patient::create(['name' => 'Alice', 'date_of_birth' => '1990-01-01', 'mrn' => 'MRN-REG-01']);

    $response = $this->postJson('/api/auth/register', [
        'name'                  => 'Alice',
        'email'                 => 'alice@example.com',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
        'role'                  => 'patient',
        'mrn'                   => 'MRN-REG-01',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.role', 'patient')
        ->assertJsonStructure(['data', 'token']);

    $patient->refresh();
    expect($patient->user_id)->not->toBeNull();
});

test('patient registration fails without mrn', function () {
    $this->postJson('/api/auth/register', [
        'name'                  => 'Alice',
        'email'                 => 'alice2@example.com',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
        'role'                  => 'patient',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('mrn');
});

test('patient registration fails with unknown mrn', function () {
    $this->postJson('/api/auth/register', [
        'name'                  => 'Ghost',
        'email'                 => 'ghost@example.com',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
        'role'                  => 'patient',
        'mrn'                   => 'DOES-NOT-EXIST',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('mrn');
});

test('register rejects duplicate email', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->postJson('/api/auth/register', [
        'name'                  => 'Dupe',
        'email'                 => 'taken@example.com',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
        'role'                  => 'clinician',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('email');
});

// login

test('user can login with valid credentials', function () {
    User::factory()->create([
        'email'    => 'login@example.com',
        'password' => bcrypt('secret123'),
    ]);

    $response = $this->postJson('/api/auth/login', [
        'email'    => 'login@example.com',
        'password' => 'secret123',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure(['data', 'token']);
});

test('login rejects wrong password', function () {
    User::factory()->create(['email' => 'bad@example.com', 'password' => bcrypt('correct')]);

    $this->postJson('/api/auth/login', [
        'email'    => 'bad@example.com',
        'password' => 'wrong',
    ])->assertStatus(401);
});

test('login rejects missing credentials', function () {
    $this->postJson('/api/auth/login', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email', 'password']);
});


test('unauthenticated user cannot logout', function () {
    $this->postJson('/api/auth/logout')->assertStatus(401);
});


test('authenticated user can logout', function () {
    $user  = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/auth/logout')
        ->assertStatus(200)
        ->assertJsonPath('message', 'Logged out.');

    // token must be revoked
    expect($user->tokens()->count())->toBe(0);
});

test('unauthenticated user cannot access me', function () {
    $this->getJson('/api/auth/me')->assertStatus(401);
});

test('me returns current user', function () {
    $user = User::factory()->clinician()->create();

    $this->actingAs($user)
        ->getJson('/api/auth/me')
        ->assertStatus(200)
        ->assertJsonPath('data.email', $user->email)
        ->assertJsonPath('data.role', 'clinician');
});
