<?php

use App\Support\Markdown;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pages become WordPress-like: hierarchy, scheduling, visibility, templates, featured image,
 * SEO fields, trash and revisions. Content moves from Markdown to (sanitized) HTML.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('id')->constrained('pages')->nullOnDelete();
            $table->string('path', 255)->nullable()->after('slug');
            $table->timestamp('published_at')->nullable()->after('published');
            $table->string('visibility', 10)->default('public')->after('published_at');
            $table->string('password')->nullable()->after('visibility');
            $table->string('template', 10)->default('default')->after('password');
            $table->string('featured_image')->nullable()->after('template');
            $table->string('seo_title', 160)->nullable()->after('featured_image');
            $table->boolean('noindex')->default(false)->after('meta_description');
            $table->foreignId('author_id')->nullable()->after('position')->constrained('users')->nullOnDelete();
            $table->foreignId('editor_id')->nullable()->after('author_id')->constrained('users')->nullOnDelete();
            $table->softDeletes();
        });

        foreach (DB::table('pages')->get(['id', 'slug', 'body', 'created_at']) as $page) {
            DB::table('pages')->where('id', $page->id)->update([
                'path' => $page->slug,
                'published_at' => $page->created_at,
                'body' => $page->body === null ? null : Markdown::render($page->body),
            ]);
        }

        Schema::table('pages', function (Blueprint $table) {
            $table->unique('path');
        });

        Schema::create('page_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->longText('body')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['page_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_revisions');
        Schema::table('pages', function (Blueprint $table) {
            $table->dropUnique(['path']);
            $table->dropConstrainedForeignId('parent_id');
            $table->dropConstrainedForeignId('author_id');
            $table->dropConstrainedForeignId('editor_id');
            $table->dropColumn(['path', 'published_at', 'visibility', 'password', 'template', 'featured_image', 'seo_title', 'noindex', 'deleted_at']);
        });
    }
};
