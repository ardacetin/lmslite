<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Per-course switch for the questions and answers under each lesson.
        Schema::table('courses', function (Blueprint $table) {
            $table->boolean('questions_open')->default(true);
        });

        // News from the course team to its learners. The body is rich text HTML, sanitized on save.
        Schema::create('course_announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->longText('body');
            $table->timestamps();
            $table->index(['course_id', 'created_at']);
        });

        // A question asked under a lesson. Plain text; replies are one level deep.
        Schema::create('lesson_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->boolean('from_team')->default(false); // written by the course team (shown as "Instructor")
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['lesson_id', 'created_at']);
            $table->index(['course_id', 'created_at']);
        });

        Schema::create('lesson_question_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->boolean('from_team')->default(false);
            $table->timestamps();
            $table->index(['lesson_question_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_question_replies');
        Schema::dropIfExists('lesson_questions');
        Schema::dropIfExists('course_announcements');
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('questions_open');
        });
    }
};
