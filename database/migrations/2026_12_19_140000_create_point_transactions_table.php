<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The points ledger: one row per rewarded action. The unique key keeps an action from paying twice.
        Schema::create('point_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('points');
            $table->string('reason', 40);
            $table->string('subject_type', 40);
            $table->unsignedBigInteger('subject_id');
            $table->timestamp('created_at')->nullable();

            $table->unique(['user_id', 'reason', 'subject_type', 'subject_id']);
            $table->index('created_at');
            $table->index(['course_id', 'created_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('show_on_leaderboard')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('show_on_leaderboard');
        });
        Schema::dropIfExists('point_transactions');
    }
};
