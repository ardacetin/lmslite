<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // System-level REST API tokens. Only the SHA-256 hash of the token is kept.
        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('token_hash', 64)->unique();
            $table->json('abilities');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        // Outgoing webhooks: LMS events POSTed to an external URL, signed with the hook's secret.
        Schema::create('webhooks', function (Blueprint $table) {
            $table->id();
            $table->string('url', 2000);
            $table->text('secret'); // encrypted
            $table->json('events');
            $table->boolean('active')->default(true);
            $table->string('last_status', 20)->nullable(); // success, failed
            $table->unsignedSmallInteger('last_response_code')->nullable();
            $table->timestamp('last_delivered_at')->nullable();
            $table->unsignedInteger('failure_count')->default(0);
            $table->timestamp('auto_disabled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('webhook_id')->constrained()->cascadeOnDelete();
            $table->uuid('uuid');
            $table->string('event', 60);
            $table->string('status', 20); // success, failed
            $table->unsignedSmallInteger('response_code')->nullable();
            $table->text('response')->nullable(); // truncated body or error message
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamps();
            $table->index(['webhook_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('webhooks');
        Schema::dropIfExists('api_tokens');
    }
};
