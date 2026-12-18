<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A SCORM or H5P package attached to a lesson (one per lesson), unpacked under storage/app/private/packages/{uuid}.
        Schema::create('content_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->unique()->constrained()->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->string('type', 20); // scorm12, scorm2004, h5p
            $table->string('version', 60)->nullable();
            $table->string('title')->nullable();
            $table->string('entry', 500)->nullable(); // launch file, relative to the package folder (SCORM)
            $table->string('original_name')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->unsignedInteger('file_count')->default(0);
            $table->boolean('auto_complete')->default(true);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // One row per learner and package: the latest state of their attempt.
        Schema::create('package_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('not_attempted'); // not_attempted, incomplete, completed, passed, failed
            $table->decimal('score', 5, 2)->nullable(); // percent
            $table->longText('cmi')->nullable(); // SCORM data model / H5P result, JSON
            $table->unsignedInteger('total_seconds')->default(0);
            $table->unsignedInteger('sessions')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['content_package_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_attempts');
        Schema::dropIfExists('content_packages');
    }
};
