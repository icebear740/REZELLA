<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('planned_meal_id')->nullable()->constrained('planned_meals')->nullOnDelete();
            $table->foreignUuid('food_id')->nullable()->constrained('foods')->nullOnDelete();
            $table->json('custom_food_snapshot_json')->nullable();
            $table->decimal('portion_g', 7, 2);
            $table->dateTime('eaten_at');
            $table->json('nutrition_snapshot_json');
            $table->string('source', 32)->default('catalog');
            $table->string('status', 24)->default('logged');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['user_id', 'eaten_at']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_logs');
    }
};
