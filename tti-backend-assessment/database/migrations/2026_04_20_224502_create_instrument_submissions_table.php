<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        //A completed instance of an instrument by a patient at a specific date/time, containing the patient's answers to each question
        Schema::create('instrument_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->unsigned();
            $table->foreignId('instrument_id')->unsigned();
            $table->date('submitted_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('instrument_submissions');
    }
};
