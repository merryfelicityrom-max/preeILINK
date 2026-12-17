<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('peerly_tutors', 'user_id')) {
            Schema::table('peerly_tutors', function (Blueprint $table) {
                $table->foreignId('user_id')
                    ->nullable()
                    ->unique()
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('peerly_bookings', 'session_venue')) {
            Schema::table('peerly_bookings', function (Blueprint $table) {
                $table->string('session_venue', 500)->nullable();
            });
        }

        if (!Schema::hasColumn('peerly_bookings', 'attendance')) {
            Schema::table('peerly_bookings', function (Blueprint $table) {
                $table->string('attendance', 20)->nullable();
            });
        }

        if (!Schema::hasColumn('peerly_bookings', 'tutor_notes')) {
            Schema::table('peerly_bookings', function (Blueprint $table) {
                $table->text('tutor_notes')->nullable();
            });
        }
    }

    public function down(): void
    {
        throw new \RuntimeException(
            'Automatic rollback is disabled for this repair.'
        );
    }
};