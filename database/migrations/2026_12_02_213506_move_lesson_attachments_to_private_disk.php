<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Lesson attachments used to live on the public disk, reachable by anyone with the URL.
 * Move them to the private disk; they are now served through an authorized route.
 */
return new class extends Migration
{
    public function up(): void
    {
        $paths = DB::table('lessons')->whereNotNull('attachment_path')->pluck('attachment_path');

        foreach ($paths as $path) {
            if (Storage::disk('public')->exists($path) && ! Storage::disk('local')->exists($path)) {
                Storage::disk('local')->put($path, Storage::disk('public')->get($path));
                Storage::disk('public')->delete($path);
            }
        }
    }

    public function down(): void
    {
        // Files stay private.
    }
};
