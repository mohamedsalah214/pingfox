<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 20);

            // Target
            $table->string('url', 2048)->nullable();
            $table->string('host')->nullable();
            $table->unsignedInteger('port')->nullable();
            $table->string('method', 10)->default('GET');
            $table->string('keyword')->nullable();
            $table->boolean('keyword_should_exist')->default(true);
            $table->string('accepted_status_codes')->default('200-399');

            // Check settings
            $table->unsignedInteger('interval_seconds')->default(60);
            $table->unsignedInteger('timeout_seconds')->default(10);
            $table->unsignedTinyInteger('retries')->default(0);
            $table->boolean('verify_ssl')->default(true);
            $table->unsignedSmallInteger('ssl_alert_days')->default(14);
            $table->boolean('is_active')->default(true);

            // Live state
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->unsignedInteger('last_response_time_ms')->nullable();
            $table->string('last_message')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('next_check_at')->nullable()->index();
            $table->timestamp('status_changed_at')->nullable();

            // TLS certificate
            $table->timestamp('ssl_expires_at')->nullable();
            $table->timestamp('ssl_checked_at')->nullable();
            $table->timestamp('ssl_alerted_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitors');
    }
};
