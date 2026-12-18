<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drip release: a chapter or lesson opens on a fixed date, or a number of days after the learner enrolled.
        foreach (['chapters', 'lessons'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->timestamp('release_at')->nullable();
                $table->unsignedSmallInteger('release_after_days')->nullable();
            });
        }

        Schema::create('course_prerequisites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prerequisite_id')->constrained('courses')->cascadeOnDelete();
            $table->unique(['course_id', 'prerequisite_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_prerequisites');

        foreach (['chapters', 'lessons'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn(['release_at', 'release_after_days']);
            });
        }
    }
};
