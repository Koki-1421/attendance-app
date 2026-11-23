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
        Schema::create('attendance_correct_requests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained('users');

            $table->foreignId('attendance_record_id')
                ->constrained('attendance_records');

            $table->date('new_date');
            $table->time('new_clock_in');
            $table->time('new_clock_out');

            $table->string('comment');

            $table->string('approval_status')->default('承認待ち');

            $table->dateTime('application_date');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_correct_requests');
    }
};
