<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meal_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->uuid('active_version_id')->nullable();
            $table->string('status', 24)->default('draft');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['user_id', 'status']);
        });

        Schema::create('plan_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('meal_plan_id')->constrained('meal_plans')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->foreignUuid('assessment_id')->constrained('assessments')->restrictOnDelete();
            $table->string('status', 24)->default('draft');
            $table->json('nutrition_snapshot_json');
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['meal_plan_id', 'version_number']);
            $table->index(['meal_plan_id', 'status']);
        });

        // Circular FK added after plan_versions exists (MySQL InnoDB does not support deferrable FKs)
        Schema::table('meal_plans', function (Blueprint $table) {
            $table->foreign('active_version_id')
                ->references('id')
                ->on('plan_versions')
                ->nullOnDelete();
        });

        Schema::create('planned_meals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('plan_version_id')->constrained('plan_versions')->cascadeOnDelete();
            $table->date('planned_for');
            $table->string('meal_type', 24);
            $table->foreignUuid('food_id')->constrained('foods')->restrictOnDelete();
            $table->decimal('portion_g', 7, 2);
            $table->json('nutrition_snapshot_json');
            $table->string('notes', 255)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['plan_version_id', 'planned_for']);
        });

        Schema::create('adaptation_actions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('from_plan_version_id')->constrained('plan_versions')->cascadeOnDelete();
            $table->foreignUuid('to_plan_version_id')->nullable()->constrained('plan_versions')->nullOnDelete();
            $table->string('reason_code', 64);
            $table->json('proposal_json');
            $table->string('status', 24)->default('proposed');
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adaptation_actions');
        Schema::dropIfExists('planned_meals');

        Schema::table('meal_plans', function (Blueprint $table) {
            $table->dropForeign(['active_version_id']);
        });

        Schema::dropIfExists('plan_versions');
        Schema::dropIfExists('meal_plans');
    }
};
