<?php

namespace Database\Seeders;

use App\Models\Patient;
use Illuminate\Database\Seeder;

class PatientSeeder extends Seeder
{
    public function run(): void
    {
        $patients = [
            [
                'name'          => 'Maria Gonzalez',
                'date_of_birth' => '1985-03-12',
                'mrn'           => 'MRN-10001',
            ],
            [
                'name'          => 'James Whitfield',
                'date_of_birth' => '1972-08-25',
                'mrn'           => 'MRN-10002',
            ],
            [
                'name'          => 'Priya Nair',
                'date_of_birth' => '1993-11-04',
                'mrn'           => 'MRN-10003',
            ],
        ];

        foreach ($patients as $data) {
            Patient::firstOrCreate(['mrn' => $data['mrn']], $data);
        }
    }
}
