<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('breaks', function (Blueprint $table): void {
            $table->dropForeign(['attendance_record_id']);

            $table->foreign('attendance_record_id')
                ->references('id')
                ->on('attendance_records')
                ->cascadeOnDelete();
        });

        Schema::table('attendance_correct_requests', function (Blueprint $table): void {
            $table->dropForeign(['attendance_record_id']);

            $table->foreign('attendance_record_id')
                ->references('id')
                ->on('attendance_records')
                ->cascadeOnDelete();
        });

        Schema::table('proposal_breaks', function (Blueprint $table): void {
            $table->dropForeign(['attendance_correct_request_id']);

            $table->foreign('attendance_correct_request_id')
                ->references('id')
                ->on('attendance_correct_requests')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('proposal_breaks', function (Blueprint $table): void {
            $table->dropForeign(['attendance_correct_request_id']);

            $table->foreign('attendance_correct_request_id')
                ->references('id')
                ->on('attendance_correct_requests');
        });

        Schema::table('attendance_correct_requests', function (Blueprint $table): void {
            $table->dropForeign(['attendance_record_id']);

            $table->foreign('attendance_record_id')
                ->references('id')
                ->on('attendance_records');
        });

        Schema::table('breaks', function (Blueprint $table): void {
            $table->dropForeign(['attendance_record_id']);

            $table->foreign('attendance_record_id')
                ->references('id')
                ->on('attendance_records');
        });
    }
};
