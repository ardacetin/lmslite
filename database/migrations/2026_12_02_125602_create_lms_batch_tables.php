<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('description', 500)->nullable();
            $table->longText('batch_details')->nullable();
            $table->string('image')->nullable();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('timezone', 64)->default('Europe/Istanbul');
            $table->string('medium', 20)->default('online');
            $table->unsignedInteger('seat_count')->nullable();
            $table->boolean('allow_self_enrollment')->default(true);
            $table->date('last_enrollment_date')->nullable();
            $table->boolean('published')->default(false)->index();
            $table->boolean('certification')->default(false);
            $table->boolean('evaluation_required')->default(false);
            $table->date('evaluation_end_date')->nullable();
            $table->boolean('show_live_class')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('batch_course', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->unique(['batch_id', 'course_id']);
        });

        Schema::create('batch_instructor', function (Blueprint $table) {
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['batch_id', 'user_id']);
        });

        Schema::create('batch_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['batch_id', 'user_id']);
        });

        Schema::create('live_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('host_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('provider', 20)->default('other');
            $table->string('join_url', 1000)->nullable();
            $table->string('start_url', 1000)->nullable();
            $table->dateTime('starts_at');
            $table->unsignedSmallInteger('duration')->default(60);
            $table->string('timezone', 64)->default('Europe/Istanbul');
            $table->string('recording_url', 1000)->nullable();
            $table->timestamps();
        });

        Schema::create('batch_timetable', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->nullableMorphs('reference');
            $table->string('title')->nullable();
            $table->date('date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->boolean('milestone')->default(false);
            $table->timestamps();
        });

        Schema::create('batch_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->morphs('assessable');
            $table->timestamps();
            $table->unique(['batch_id', 'assessable_type', 'assessable_id']);
        });

        Schema::create('batch_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('content_rating');
            $table->unsignedTinyInteger('instructor_rating');
            $table->unsignedTinyInteger('value_rating');
            $table->text('feedback')->nullable();
            $table->timestamps();
            $table->unique(['batch_id', 'user_id']);
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->foreign('batch_id')->references('id')->on('batches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropForeign(['batch_id']);
        });
        foreach (['batch_feedback', 'batch_assessments', 'batch_timetable', 'live_classes', 'batch_enrollments', 'batch_instructor', 'batch_course', 'batches'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
