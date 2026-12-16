<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            // Cron job (push) monitors: the job calls /api/push/{token} on every run.
            $table->string('push_token', 40)->nullable()->unique();
            $table->unsignedInteger('grace_seconds')->default(60);
            $table->timestamp('last_pushed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->dropUnique(['push_token']);
            $table->dropColumn(['push_token', 'grace_seconds', 'last_pushed_at']);
        });
    }
};
