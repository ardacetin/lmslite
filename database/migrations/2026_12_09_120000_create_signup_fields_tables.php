<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('signup_fields', function (Blueprint $table) {
            $table->id();
            $table->string('label');
            $table->string('type', 20)->default('text');
            $table->json('options')->nullable();
            $table->string('help', 500)->nullable();
            $table->string('placeholder')->nullable();
            $table->boolean('required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('signup_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('signup_field_id')->constrained()->cascadeOnDelete();
            $table->text('value')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'signup_field_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('signup_answers');
        Schema::dropIfExists('signup_fields');
    }
};
