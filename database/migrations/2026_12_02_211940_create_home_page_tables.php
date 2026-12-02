<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_slides', function (Blueprint $table) {
            $table->id();
            $table->string('eyebrow')->nullable();
            $table->string('title');
            $table->text('subtitle')->nullable();
            $table->string('image')->nullable();
            $table->string('theme', 20)->default('accent');
            $table->string('button_label')->nullable();
            $table->string('button_url', 500)->nullable();
            $table->string('secondary_label')->nullable();
            $table->string('secondary_url', 500)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('home_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);
            $table->string('eyebrow')->nullable();
            $table->string('title')->nullable();
            $table->text('subtitle')->nullable();
            $table->longText('body')->nullable();
            $table->string('image')->nullable();
            $table->string('image_position', 10)->default('right');
            $table->string('button_label')->nullable();
            $table->string('button_url', 500)->nullable();
            $table->json('items')->nullable();
            $table->unsignedSmallInteger('item_limit')->nullable();
            $table->string('background', 20)->default('default');
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_blocks');
        Schema::dropIfExists('home_slides');
    }
};
