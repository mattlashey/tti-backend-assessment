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
        Schema::table('submissions', function (Blueprint $table) {
            $table->index(
                ['patient_id', 'instrument_id', 'submitted_at'],
                'submissions_patient_instrument_submitted_idx'
            );
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->index(['instrument_id', 'order'], 'questions_instrument_order_idx');
        });

        Schema::table('submission_answers', function (Blueprint $table) {
            $table->index('question_id', 'submission_answers_question_id_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('submission_answers', function (Blueprint $table) {
            $table->dropIndex('submission_answers_question_id_idx');
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex('questions_instrument_order_idx');
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->dropIndex('submissions_patient_instrument_submitted_idx');
        });
    }
};
