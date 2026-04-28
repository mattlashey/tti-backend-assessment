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
        Schema::create('instrument_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instrument_id')->unsigned();
            $table->string('prompt');
            $table->enum('response_type', ['scale_1_5', 'yes_no', 'free_text']);
            $table->integer('order')->unsigned()->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('instrument_questions');
    }
};
