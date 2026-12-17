<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peerly_tutors', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::table('peerly_bookings', function (Blueprint $table) {
            $table->string('session_venue', 500)->nullable();
            $table->string('attendance', 20)->nullable();
            $table->text('tutor_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('peerly_bookings', function (Blueprint $table) {
            $table->dropColumn([
                'session_venue',
                'attendance',
                'tutor_notes'
            ]);
        });

        Schema::table('peerly_tutors', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};