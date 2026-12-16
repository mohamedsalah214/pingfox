<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            // Registration expiry of the monitored domain, read over RDAP.
            $table->unsignedSmallInteger('domain_alert_days')->default(30); // 0 = off
            $table->string('domain_name')->nullable();
            $table->timestamp('domain_expires_at')->nullable();
            $table->timestamp('domain_checked_at')->nullable();
            $table->timestamp('domain_alerted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->dropColumn(['domain_alert_days', 'domain_name', 'domain_expires_at', 'domain_checked_at', 'domain_alerted_at']);
        });
    }
};
