<?php

namespace Database\Seeders;

use App\Models\Patient;
use Illuminate\Database\Seeder;

class PatientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $patients = [
            [
                'name' => 'John Doe',
                'date_of_birth' => '1985-03-15',
                'mrn' => 'MRN001',
                'is_active' => true,
            ],
            [
                'name' => 'Jane Smith',
                'date_of_birth' => '1990-07-22',
                'mrn' => 'MRN002',
                'is_active' => true,
            ],
            [
                'name' => 'Robert Johnson',
                'date_of_birth' => '1978-11-08',
                'mrn' => 'MRN003',
                'is_active' => true,
            ],
        ];

        foreach ($patients as $patient) {
            Patient::create($patient);
        }
    }
}
