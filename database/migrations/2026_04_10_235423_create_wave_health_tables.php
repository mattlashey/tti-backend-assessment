<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('dob');
            $table->string('mrn')->unique();
            $table->timestamps();
        });

        Schema::create('instruments', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instrument_id')->constrained()->cascadeOnDelete();
            $table->text('prompt');
            $table->enum('response_type', ['scale_1_5', 'yes_no', 'free_text']);
            $table->integer('order_index')->default(0);
            $table->timestamps();

            $table->index(['instrument_id', 'order_index']);
        });

        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('instrument_id')->constrained()->cascadeOnDelete();
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->index(['patient_id', 'instrument_id', 'submitted_at']);
        });

        Schema::create('submission_answers', function (Blueprint $table) {
            $table->id();

            // 1. Define the column as a standard unsigned big integer FIRST
            $table->unsignedBigInteger('submission_id');

            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->text('value')->nullable();
            $table->timestamps();

            // 2. Create our highly optimized composite index SECOND
            $table->index(['submission_id', 'question_id']);

            // 3. Apply the foreign key constraint LAST.
            // Because the composite index starts with `submission_id`,
            // MySQL will cleverly use it for the foreign key and won't create a duplicate.
            $table->foreign('submission_id')
                ->references('id')
                ->on('submissions')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_answers');
        Schema::dropIfExists('submissions');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('instruments');
        Schema::dropIfExists('patients');
    }
};
