<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Per-course switches: which details the course page shows, and whether it takes reviews. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->boolean('show_instructors')->default(true);
            $table->boolean('show_lesson_count')->default(true);
            $table->boolean('show_learner_count')->default(true);
            $table->boolean('show_rating')->default(true);
            $table->boolean('reviews_open')->default(true);
            $table->boolean('show_reviews')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['show_instructors', 'show_lesson_count', 'show_learner_count', 'show_rating', 'reviews_open', 'show_reviews']);
        });
    }
};
