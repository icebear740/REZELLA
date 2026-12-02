<?php

namespace Tests\Feature\Api\V1;

use App\Models\Food;
use App\Models\FoodLog;
use App\Models\PlannedMeal;
use App\Models\Profile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\AllergenSeeder;
use Database\Seeders\NutritionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FoodLogAndProgressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AllergenSeeder::class);
        $this->seed(NutritionCatalogSeeder::class);
    }

    public function test_logging_off_plan_meal_preserves_planned_meal_and_returns_comparison(): void
    {
        $user = User::factory()->create();
        Profile::factory()->for($user)->create();
        Sanctum::actingAs($user);

        // Confirm assessment & activate plan
        $draftId = (string) $this->postJson('/api/v1/assessments')->json('assessment.id');
        $this->patchJson("/api/v1/assessments/{$draftId}", [
            'answers' => [
                'goal_type' => 'maintain',
                'current_weight_kg' => 64,
                'height_cm' => 166,
                'activity_level' => 'light',
                'meals_per_day' => 3,
                'daily_budget_idr' => 60000,
                'allergen_codes' => [],
                'dietary_rules' => ['halal'],
            ],
        ])->assertOk();
        $this->postJson("/api/v1/assessments/{$draftId}/confirm", ['consent_accepted' => true])->assertOk();

        $today = CarbonImmutable::today('UTC')->toDateString();
        $gen = $this->postJson('/api/v1/plans/generate', ['start_date' => $today, 'days' => 3])->assertCreated();
        $mealPlanId = (string) $gen->json('plan_version.meal_plan_id');
        $firstPlannedMealId = (string) $gen->json('plan_version.meals.0.id');
        $originalPlannedFoodId = (string) $gen->json('plan_version.meals.0.food_id');

        $this->postJson("/api/v1/plans/{$mealPlanId}/versions/1/approve")->assertOk();

        // Log a DIFFERENT food (off-plan) and verify planned_meals is untouched (T06)
        $otherFood = Food::query()->where('id', '!=', $originalPlannedFoodId)->whereNotNull('verified_at')->firstOrFail();

        $logRes = $this->postJson('/api/v1/food-logs', [
            'food_id' => $otherFood->id,
            'portion_g' => 200,
            'eaten_at' => "{$today}T08:30:00Z",
        ])->assertCreated()
            ->assertJsonPath('food_log.source', 'catalog')
            ->assertJsonPath('food_log.portion_g', 200);

        $logId = (string) $logRes->json('food_log.id');

        $plannedMeal = PlannedMeal::query()->findOrFail($firstPlannedMealId);
        $this->assertSame($originalPlannedFoodId, $plannedMeal->food_id);

        // Planned vs actual comparison visible side-by-side
        $this->getJson("/api/v1/food-logs?date={$today}")
            ->assertOk()
            ->assertJsonCount(1, 'logs')
            ->assertJsonCount(3, 'planned_meals')
            ->assertJsonStructure([
                'comparison' => ['planned_totals', 'actual_totals', 'note'],
            ]);

        // Edit & delete write audit trail
        $this->patchJson("/api/v1/food-logs/{$logId}", ['portion_g' => 250])
            ->assertOk()
            ->assertJsonPath('food_log.portion_g', 250);

        $this->deleteJson("/api/v1/food-logs/{$logId}")
            ->assertOk()
            ->assertJsonPath('status', 'deleted');

        $this->assertDatabaseHas('audit_events', [
            'actor_user_id' => $user->id,
            'entity_type' => 'food_log',
            'entity_id' => $logId,
            'action' => 'food_log.updated',
        ]);
        $this->assertDatabaseHas('audit_events', [
            'actor_user_id' => $user->id,
            'entity_type' => 'food_log',
            'entity_id' => $logId,
            'action' => 'food_log.deleted',
        ]);
    }

    public function test_cross_user_food_log_update_and_delete_are_blocked(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        Sanctum::actingAs($userB);
        $logBId = (string) $this->postJson('/api/v1/food-logs', [
            'custom_name' => 'Homemade Fried Rice',
            'portion_g' => 250,
            'kcal' => 420,
        ])->assertCreated()->json('food_log.id');

        Sanctum::actingAs($userA);

        $this->patchJson("/api/v1/food-logs/{$logBId}", ['portion_g' => 100])
            ->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN');

        $this->deleteJson("/api/v1/food-logs/{$logBId}")
            ->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN');

        $this->assertSame('logged', FoodLog::query()->findOrFail($logBId)->status);
    }

    public function test_progress_summary_and_weight_measurement_recording(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/measurements', [
            'weight_kg' => 65.5,
            'measured_at' => now()->utc()->subDays(3)->toIso8601String(),
        ])->assertCreated();

        $this->postJson('/api/v1/measurements', [
            'weight_kg' => 64.9,
            'measured_at' => now()->utc()->toIso8601String(),
        ])->assertCreated();

        $this->postJson('/api/v1/food-logs', [
            'custom_name' => 'Chicken Soto',
            'portion_g' => 300,
            'kcal' => 380,
            'protein_g' => 24,
            'fiber_g' => 3,
        ])->assertCreated();

        $this->getJson('/api/v1/progress/summary')
            ->assertOk()
            ->assertJsonPath('days_logged', 1)
            ->assertJsonPath('total_logs', 1)
            ->assertJsonPath('weight_trend.latest_kg', 64.9)
            ->assertJsonPath('weight_trend.delta_kg', -0.6);
    }
}
