<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->string('peerly_role', 20)->default('student')->index();
            $table->timestamp('peerly_verified_at')->nullable();
        });
        Schema::create('peerly_tutors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('subject');
            $table->string('specialty');
            $table->string('level', 50);
            $table->text('bio')->nullable();
            $table->timestamps();
        });
        Schema::create('peerly_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tutor_id')->constrained('peerly_tutors')->restrictOnDelete();
            $table->date('session_date');
            $table->time('session_time');
            $table->string('session_type', 20);
            $table->text('learning_concerns')->nullable();
            $table->string('status', 20)->default('Pending');
            $table->timestamps();
            $table->index(['tutor_id', 'session_date', 'session_time', 'status']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('peerly_bookings');
        Schema::dropIfExists('peerly_tutors');
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['peerly_role']);
            $table->dropColumn(['peerly_role', 'peerly_verified_at']);
        });
    }
};
