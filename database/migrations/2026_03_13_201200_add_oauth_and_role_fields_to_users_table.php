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
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('patient')->after('password');
            $table->string('provider')->nullable()->after('role');
            $table->string('provider_id')->nullable()->after('provider');
            $table->foreignId('patient_id')->nullable()->after('provider_id')->constrained()->nullOnDelete();

            $table->index(['provider', 'provider_id']);
            $table->index('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('patient_id');
            $table->dropIndex(['provider', 'provider_id']);
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'provider', 'provider_id']);
        });
    }
};
