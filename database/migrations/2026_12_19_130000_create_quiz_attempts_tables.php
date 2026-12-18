<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An attempt is created when the learner starts a quiz. It keeps the drawn questions (in the order shown)
        // and the server-side start time, and is linked to its submission once graded.
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('question_ids');
            $table->timestamp('started_at');
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('quiz_submission_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->index(['quiz_id', 'user_id']);
        });

        // Per-learner changes to a quiz's attempt limit, made by the instructor.
        Schema::create('quiz_attempt_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('extra_attempts')->default(0);
            $table->unsignedSmallInteger('forgiven_attempts')->default(0);
            $table->timestamps();
            $table->unique(['quiz_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempt_grants');
        Schema::dropIfExists('quiz_attempts');
    }
};
