<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->boolean('show_author')->default(true)->after('featured');
            $table->boolean('show_date')->default(true)->after('show_author');
            $table->boolean('show_toc')->default(true)->after('show_date');
            $table->string('seo_title', 120)->nullable()->after('excerpt');
            $table->string('meta_description', 320)->nullable()->after('seo_title');
            $table->boolean('noindex')->default(false)->after('meta_description');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['show_author', 'show_date', 'show_toc', 'seo_title', 'meta_description', 'noindex']);
        });
    }
};
