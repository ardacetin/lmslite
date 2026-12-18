<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            // Last time the learner opened a lesson of the course (written at most hourly).
            $table->timestamp('last_activity_at')->nullable()->index();
            // Last manual reminder from the course team (rate limit).
            $table->timestamp('reminded_at')->nullable();
        });

        // Start from the latest completed lesson, so existing learners are not all "inactive since enrolment".
        DB::table('enrollments')->update([
            'last_activity_at' => DB::raw('(select max(lesson_progress.completed_at) from lesson_progress where lesson_progress.user_id = enrollments.user_id and lesson_progress.course_id = enrollments.course_id)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropIndex(['last_activity_at']);
            $table->dropColumn(['last_activity_at', 'reminded_at']);
        });
    }
};
