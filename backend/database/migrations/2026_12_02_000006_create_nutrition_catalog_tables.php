<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_sources', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 160);
            $table->string('license', 120);
            $table->string('url', 255)->nullable();
            $table->dateTime('imported_at');
            $table->string('revision', 64);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
        });

        Schema::create('foods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('source_id')->constrained('food_sources')->restrictOnDelete();
            $table->string('source_external_id', 100);
            $table->string('name', 180)->index();
            $table->decimal('serving_g', 7, 2);
            $table->unsignedInteger('estimated_price_idr')->nullable();
            $table->unsignedSmallInteger('prep_time_min')->nullable();
            $table->json('meal_categories_json')->nullable();
            $table->json('dietary_tags_json')->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->string('ingredient_completeness', 24)->default('unknown');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['source_id', 'source_external_id']);
        });

        Schema::create('ingredients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 140);
            $table->string('taxonomy_code', 80)->unique();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
        });

        Schema::create('food_ingredients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('food_id')->constrained('foods')->cascadeOnDelete();
            $table->foreignUuid('ingredient_id')->constrained('ingredients')->restrictOnDelete();
            $table->decimal('quantity_g', 7, 2)->nullable();
            $table->string('completeness', 24)->default('complete');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['food_id', 'ingredient_id']);
        });

        Schema::create('ingredient_allergens', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ingredient_id')->constrained('ingredients')->cascadeOnDelete();
            $table->foreignUuid('allergen_id')->constrained('allergens')->restrictOnDelete();
            $table->string('evidence', 24)->default('confirmed');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['ingredient_id', 'allergen_id']);
        });

        Schema::create('nutrient_definitions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 48)->unique();
            $table->string('name', 100);
            $table->string('unit', 24);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
        });

        Schema::create('food_nutrients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('food_id')->constrained('foods')->cascadeOnDelete();
            $table->foreignUuid('nutrient_id')->constrained('nutrient_definitions')->restrictOnDelete();
            $table->decimal('amount_per_100g', 10, 3);
            $table->string('quality_flag', 24)->default('verified');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['food_id', 'nutrient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_nutrients');
        Schema::dropIfExists('nutrient_definitions');
        Schema::dropIfExists('ingredient_allergens');
        Schema::dropIfExists('food_ingredients');
        Schema::dropIfExists('ingredients');
        Schema::dropIfExists('foods');
        Schema::dropIfExists('food_sources');
    }
};
