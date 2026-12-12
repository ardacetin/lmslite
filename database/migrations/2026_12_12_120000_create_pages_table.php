<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('body')->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->boolean('published')->default(true);
            // none, header, footer or both.
            $table->string('menu', 10)->default('none');
            $table->string('menu_label', 60)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['published', 'menu', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
