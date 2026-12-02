<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->text('question');
            $table->string('type', 20); // single, multiple, user_input, open_ended
            $table->unsignedSmallInteger('marks')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->text('text');
            $table->boolean('is_correct')->default(false);
            $table->text('explanation')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
        });

        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('max_attempts')->default(0); // 0 = unlimited
            $table->boolean('show_answers')->default(true);
            $table->boolean('show_submission_history')->default(false);
            $table->unsignedTinyInteger('passing_percentage')->default(50);
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->boolean('shuffle_questions')->default(false);
            $table->unsignedSmallInteger('limit_questions_to')->nullable();
            $table->boolean('negative_marking')->default(false);
            $table->decimal('marks_to_cut', 5, 2)->default(0);
            $table->timestamp('schedule_start')->nullable();
            $table->timestamp('schedule_end')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('quiz_question', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('marks')->default(1);
            $table->unsignedSmallInteger('position')->default(0);
            $table->unique(['quiz_id', 'question_id']);
        });

        Schema::create('quiz_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->decimal('score', 8, 2)->default(0);
            $table->decimal('score_out_of', 8, 2)->default(0);
            $table->decimal('percentage', 5, 2)->default(0);
            $table->boolean('passed')->default(false);
            $table->string('status', 20)->default('graded'); // pending_review, graded
            $table->timestamps();
        });

        Schema::create('quiz_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->json('answer')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->decimal('marks', 8, 2)->default(0);
            $table->decimal('marks_awarded', 8, 2)->default(0);
            $table->text('feedback')->nullable();
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->longText('question');
            $table->string('type', 20); // document, pdf, url, image, text
            $table->boolean('grade_assignment')->default(true);
            $table->boolean('show_answer')->default(false);
            $table->longText('answer')->nullable();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('schedule_start')->nullable();
            $table->timestamp('schedule_end')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->nullable()->constrained()->nullOnDelete();
            $table->longText('answer')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->string('url')->nullable();
            $table->string('status', 20)->default('not_graded');
            $table->foreignId('evaluator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('comments')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();
            $table->unique(['assignment_id', 'user_id']);
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->foreign('quiz_id')->references('id')->on('quizzes')->nullOnDelete();
            $table->foreign('assignment_id')->references('id')->on('assignments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->dropForeign(['quiz_id']);
            $table->dropForeign(['assignment_id']);
        });
        foreach (['assignment_submissions', 'assignments', 'quiz_answers', 'quiz_submissions', 'quiz_question', 'quizzes', 'question_options', 'questions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
