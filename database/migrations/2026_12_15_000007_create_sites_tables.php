<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sites: business numbers (users, orders, payments… anything numeric) and
 * events from your own websites and apps, pulled from a JSON URL or pushed
 * to the API.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('url')->nullable(); // the site itself, for "Open site"
            $table->string('token_hash', 64)->unique();
            $table->text('token'); // encrypted, so the push snippet can be shown again

            // Pull mode: Pingfox fetches this JSON URL on a schedule.
            $table->string('pull_url', 2048)->nullable();
            $table->text('pull_secret')->nullable(); // encrypted, sent as a Bearer token
            $table->unsignedInteger('pull_interval_seconds')->default(60);
            $table->timestamp('next_pull_at')->nullable();

            // Settings
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('offline_after_seconds')->default(600);
            $table->string('notify_events', 10)->default('error'); // none | error | warning

            // Live state
            $table->string('status', 20)->default('pending');
            $table->timestamp('last_received_at')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->unsignedSmallInteger('consecutive_failures')->default(0);
            $table->string('last_error', 500)->nullable();

            $table->timestamps();
        });

        Schema::create('site_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('key', 150); // dotted path, e.g. orders.today
            $table->string('label')->nullable();
            $table->string('format', 20)->default('number'); // number | money | percent | bytes | duration
            $table->string('unit', 20)->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_hidden')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->double('last_value')->nullable();
            $table->double('previous_value')->nullable();
            $table->timestamp('last_at')->nullable();
            $table->timestamp('last_point_at')->nullable();
            $table->timestamps();

            $table->unique(['site_id', 'key']);
        });

        Schema::create('site_metric_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_metric_id')->constrained()->cascadeOnDelete();
            $table->double('value');
            $table->timestamp('recorded_at');

            $table->index(['site_metric_id', 'recorded_at']);
            $table->index('recorded_at');
        });

        Schema::create('site_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('level', 10)->default('info'); // info | success | warning | error
            $table->string('title');
            $table->text('body')->nullable();
            $table->json('data')->nullable();
            $table->timestamp('occurred_at');

            $table->index(['site_id', 'occurred_at']);
            $table->index('occurred_at');
        });

        Schema::create('site_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('metric_key', 150);
            $table->string('operator', 3); // > >= < <= = !=
            $table->double('threshold');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_alerting')->default(false);
            $table->timestamp('last_triggered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_rules');
        Schema::dropIfExists('site_events');
        Schema::dropIfExists('site_metric_points');
        Schema::dropIfExists('site_metrics');
        Schema::dropIfExists('sites');
    }
};
