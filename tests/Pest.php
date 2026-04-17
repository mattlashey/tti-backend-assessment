<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});


/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| Shared helpers available to all feature tests.
|
*/

function clinician(): \App\Models\User
{
    return \App\Models\User::factory()->clinician()->create();
}

function patientUser(\App\Models\Patient $patient): \App\Models\User
{
    $user = \App\Models\User::factory()->patient()->create();
    $patient->update(['user_id' => $user->id]);
    return $user;
}

function makeInstrument(array $questionDefs = []): array
{
    $instrument = \App\Models\Instrument::create(['title' => 'Test Instrument', 'description' => null]);
    $questions  = [];
    foreach ($questionDefs as $i => $def) {
        $questions[] = \App\Models\Question::create([
            'instrument_id' => $instrument->id,
            'prompt'        => $def['prompt'] ?? "Q{$i}",
            'response_type' => $def['response_type'],
            'sort_order'    => $i,
        ]);
    }
    return [$instrument, $questions];
}

function answer(\App\Models\Submission $submission, \App\Models\Question $question, mixed $value): void
{
    $row = ['question_id' => $question->id];
    match ($question->response_type) {
        'scale_1_5' => $row['value_integer'] = (int) $value,
        'yes_no'    => $row['value_boolean'] = (bool) $value,
        'free_text' => $row['value_text']    = (string) $value,
    };
    $submission->answers()->create($row);
}
