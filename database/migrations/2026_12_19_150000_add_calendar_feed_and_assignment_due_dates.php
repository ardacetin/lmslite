<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Secret token of each user's personal calendar (ICS) feed, created on first use.
        Schema::table('users', function (Blueprint $table) {
            $table->string('calendar_token', 64)->nullable()->unique();
        });

        // A soft deadline: work handed in after it is still accepted, but marked late.
        Schema::table('assignments', function (Blueprint $table) {
            $table->timestamp('due_at')->nullable();
        });
        // The closing time used to be labelled "Due at", so it is the deadline of existing assignments.
        DB::table('assignments')->whereNotNull('schedule_end')->update(['due_at' => DB::raw('schedule_end')]);

        Schema::table('assignment_submissions', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('assignment_submissions', function (Blueprint $table) {
            $table->dropColumn('submitted_at');
        });
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn('due_at');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['calendar_token']);
            $table->dropColumn('calendar_token');
        });
    }
};
