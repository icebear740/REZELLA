<?php

namespace Tests\Feature\Api\V1;

use App\Models\Food;
use App\Models\PlanVersion;
use App\Models\Profile;
use App\Models\User;
use Database\Seeders\AllergenSeeder;
use Database\Seeders\NutritionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlannerAndCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AllergenSeeder::class);
        $this->seed(NutritionCatalogSeeder::class);
    }

    private function createUserWithConfirmedAssessment(array $allergenCodes = [], array $dietaryRules = []): User
    {
        $user = User::factory()->create();
        Profile::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $draftId = (string) $this->postJson('/api/v1/assessments')->json('assessment.id');
        $this->patchJson("/api/v1/assessments/{$draftId}", [
            'answers' => [
                'goal_type' => 'maintain',
                'current_weight_kg' => 65,
                'height_cm' => 168,
                'activity_level' => 'moderate',
                'meals_per_day' => 3,
                'cooking_time_min' => 25,
                'daily_budget_idr' => 65000,
                'allergen_codes' => $allergenCodes,
                'dietary_rules' => $dietaryRules,
            ],
        ])->assertOk();

        $this->postJson("/api/v1/assessments/{$draftId}/confirm", [
            'consent_accepted' => true,
        ])->assertOk();

        return $user;
    }

    public function test_plan_generation_is_blocked_without_confirmed_assessment(): void
    {
        $user = User::factory()->create();
        Profile::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/plans/generate')
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['details' => ['assessment']]);
    }

    public function test_catalog_flags_peanut_unsafe_and_unknown_food_as_unknown(): void
    {
        $this->createUserWithConfirmedAssessment(['peanut'], ['halal']);

        $response = $this->getJson('/api/v1/foods');
        $response->assertOk();

        $foods = collect($response->json('foods'))->keyBy('name');

        $this->assertSame('UNSAFE', $foods['Gado-Gado with Peanut Sauce']['safety']['verdict']);
        $this->assertSame('UNKNOWN', $foods['Unverified Street Noodle Mix']['safety']['verdict']);
        $this->assertSame('SAFE', $foods['Grilled Chicken Breast, Rice & Broccoli']['safety']['verdict']);
    }

    public function test_generate_draft_excludes_allergen_and_unknown_foods_and_requires_approval(): void
    {
        $this->createUserWithConfirmedAssessment(['peanut'], ['halal']);

        $peanutFoodId = Food::query()->where('source_external_id', 'rz-gado-gado-peanut')->value('id');
        $unknownFoodId = Food::query()->where('source_external_id', 'rz-street-noodle-unknown')->value('id');

        $genResponse = $this->postJson('/api/v1/plans/generate', ['days' => 7]);
        $genResponse->assertCreated()
            ->assertJsonPath('plan_version.version_number', 1)
            ->assertJsonPath('plan_version.status', 'draft');

        $meals = collect($genResponse->json('plan_version.meals'));
        $this->assertCount(21, $meals); // 7 days x 3 meals
        $this->assertFalse($meals->pluck('food_id')->contains($peanutFoodId));
        $this->assertFalse($meals->pluck('food_id')->contains($unknownFoodId));

        // Not active until explicitly approved
        $this->getJson('/api/v1/plans/current')
            ->assertOk()
            ->assertJsonPath('active_version', null)
            ->assertJsonPath('draft_version.version_number', 1);

        $mealPlanId = (string) $genResponse->json('plan_version.meal_plan_id');

        $this->postJson("/api/v1/plans/{$mealPlanId}/versions/1/approve")
            ->assertOk()
            ->assertJsonPath('plan_version.status', 'active')
            ->assertJsonPath('plan_version.version_number', 1);

        $this->getJson('/api/v1/plans/current')
            ->assertOk()
            ->assertJsonPath('active_version.version_number', 1)
            ->assertJsonPath('draft_version', null);
    }

    public function test_adaptation_blocks_unsafe_substitution_and_approving_safe_swap_creates_new_version(): void
    {
        $this->createUserWithConfirmedAssessment(['peanut'], ['halal']);

        $gen = $this->postJson('/api/v1/plans/generate', ['days' => 3])->assertCreated();
        $mealPlanId = (string) $gen->json('plan_version.meal_plan_id');
        $v1Id = (string) $gen->json('plan_version.id');
        $firstMealId = (string) $gen->json('plan_version.meals.0.id');

        $this->postJson("/api/v1/plans/{$mealPlanId}/versions/1/approve")->assertOk();

        $peanutFoodId = (string) Food::query()->where('source_external_id', 'rz-gado-gado-peanut')->value('id');
        $unknownFoodId = (string) Food::query()->where('source_external_id', 'rz-street-noodle-unknown')->value('id');
        $safeSwapFoodId = (string) Food::query()->where('source_external_id', 'rz-chicken-sweet-potato')->value('id');

        // Peanut substitution rejected (T03)
        $this->postJson("/api/v1/plans/{$mealPlanId}/adaptations", [
            'planned_meal_id' => $firstMealId,
            'replacement_food_id' => $peanutFoodId,
        ])->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR');

        // Unknown allergen metadata rejected (T04)
        $this->postJson("/api/v1/plans/{$mealPlanId}/adaptations", [
            'planned_meal_id' => $firstMealId,
            'replacement_food_id' => $unknownFoodId,
        ])->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR');

        // Safe substitution proposed & approved -> v2 active, v1 preserved as superseded (T08)
        $proposal = $this->postJson("/api/v1/plans/{$mealPlanId}/adaptations", [
            'planned_meal_id' => $firstMealId,
            'replacement_food_id' => $safeSwapFoodId,
            'reason_code' => 'prefer_chicken',
        ])->assertCreated();

        $adaptationId = (string) $proposal->json('adaptation.id');

        $approved = $this->postJson("/api/v1/adaptations/{$adaptationId}/approve")
            ->assertOk()
            ->assertJsonPath('plan_version.version_number', 2)
            ->assertJsonPath('plan_version.status', 'active');

        $v1 = PlanVersion::query()->findOrFail($v1Id);
        $this->assertSame('superseded', $v1->status);
        $this->assertSame(9, $v1->plannedMeals()->count());

        $this->assertTrue(
            collect($approved->json('plan_version.meals'))->pluck('food_id')->contains($safeSwapFoodId)
        );
    }
}
