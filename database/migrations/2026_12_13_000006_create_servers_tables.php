<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('servers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('token_hash', 64)->unique();
            $table->text('token'); // encrypted, so the install command can be shown again

            // Settings
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('cpu_threshold')->default(90);
            $table->unsignedTinyInteger('ram_threshold')->default(90);
            $table->unsignedTinyInteger('disk_threshold')->default(85);
            $table->unsignedInteger('offline_after_seconds')->default(120);

            // Live state
            $table->string('status', 20)->default('pending');
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->boolean('cpu_alerting')->default(false);
            $table->boolean('ram_alerting')->default(false);
            $table->boolean('disk_alerting')->default(false);

            // System info (from the agent)
            $table->string('hostname')->nullable();
            $table->string('os')->nullable();
            $table->string('kernel')->nullable();
            $table->string('arch', 50)->nullable();
            $table->string('cpu_model')->nullable();
            $table->unsignedSmallInteger('cpu_cores')->nullable();
            $table->string('agent_version', 100)->nullable();
            $table->unsignedBigInteger('uptime_seconds')->nullable();

            // Latest snapshot
            $table->float('cpu_percent')->nullable();
            $table->json('load_avg')->nullable();
            $table->float('ram_percent')->nullable();
            $table->unsignedBigInteger('ram_used')->nullable();
            $table->unsignedBigInteger('ram_total')->nullable();
            $table->unsignedBigInteger('swap_used')->nullable();
            $table->unsignedBigInteger('swap_total')->nullable();
            $table->float('disk_percent')->nullable(); // fullest disk
            $table->unsignedBigInteger('disk_used')->nullable();
            $table->unsignedBigInteger('disk_total')->nullable();
            $table->json('disks')->nullable();
            $table->json('processes')->nullable();
            $table->unsignedBigInteger('net_rx_bps')->nullable();
            $table->unsignedBigInteger('net_tx_bps')->nullable();
            $table->unsignedBigInteger('net_rx_total')->nullable(); // raw counters, to compute rates
            $table->unsignedBigInteger('net_tx_total')->nullable();

            $table->timestamps();
        });

        Schema::create('server_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_id')->constrained()->cascadeOnDelete();
            $table->timestamp('recorded_at');
            $table->float('cpu_percent');
            $table->float('load_1')->nullable();
            $table->float('ram_percent');
            $table->float('swap_percent')->nullable();
            $table->float('disk_percent')->nullable();
            $table->unsignedBigInteger('net_rx_bps')->nullable();
            $table->unsignedBigInteger('net_tx_bps')->nullable();

            $table->index(['server_id', 'recorded_at']);
            $table->index('recorded_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('server_metrics');
        Schema::dropIfExists('servers');
    }
};
