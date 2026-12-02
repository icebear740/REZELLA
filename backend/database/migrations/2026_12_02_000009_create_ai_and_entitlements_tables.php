<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 32)->unique();
            $table->string('name', 80);
            $table->string('status', 24)->default('active');
            $table->bigInteger('price_amount_minor')->default(0);
            $table->char('currency', 3)->default('IDR');
            $table->string('billing_period', 24)->default('monthly');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
        });

        Schema::create('plan_entitlements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('plan_id')->constrained('subscription_plans')->cascadeOnDelete();
            $table->string('feature_key', 64);
            $table->unsignedInteger('quota_limit')->nullable();
            $table->string('quota_period', 24)->nullable();
            $table->boolean('enabled')->default(false);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['plan_id', 'feature_key']);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->string('provider', 48)->default('manual');
            $table->string('provider_subscription_id', 128)->nullable();
            $table->string('status', 24)->default('active');
            $table->dateTime('current_period_start');
            $table->dateTime('current_period_end');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['user_id', 'status']);
        });

        Schema::create('ai_usage_quotas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('feature_key', 64);
            $table->dateTime('period_start');
            $table->dateTime('period_end');
            $table->unsignedInteger('reserved_count')->default(0);
            $table->unsignedInteger('consumed_count')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['user_id', 'feature_key', 'period_start'], 'uq_ai_usage_quotas_user_feature_period');
            $table->index(['user_id', 'period_start']);
        });

        Schema::create('ai_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('idempotency_key', 128);
            $table->string('feature_key', 64);
            $table->string('status', 24)->default('reserved');
            $table->string('provider', 64);
            $table->string('model', 80);
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->decimal('estimated_cost_usd', 10, 6)->default(0);
            $table->text('response_text')->nullable();
            $table->dateTime('started_at');
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['user_id', 'idempotency_key']);
            $table->index(['user_id', 'started_at']);
        });

        Schema::create('ai_usage_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ai_request_id')->constrained('ai_requests')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('units')->default(1);
            $table->decimal('cost_usd', 10, 6)->default(0);
            $table->dateTime('occurred_at');

            $table->index(['user_id', 'occurred_at']);
            $table->index('occurred_at');
        });

        Schema::create('ai_conversations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('context_type', 48)->default('general_coach');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('ai_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->string('role', 24);
            $table->text('redacted_content');
            $table->dateTime('created_at')->nullable();

            $table->index(['conversation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_messages');
        Schema::dropIfExists('ai_conversations');
        Schema::dropIfExists('ai_usage_records');
        Schema::dropIfExists('ai_requests');
        Schema::dropIfExists('ai_usage_quotas');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plan_entitlements');
        Schema::dropIfExists('subscription_plans');
    }
};
