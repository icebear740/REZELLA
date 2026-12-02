<?php

namespace Tests\Feature\Api\V1;

use App\Models\Assessment;
use App\Models\Profile;
use App\Models\User;
use Database\Seeders\AllergenSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssessmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AllergenSeeder::class);
    }

    public function test_user_can_create_update_and_confirm_complete_assessment_snapshot(): void
    {
        $user = User::factory()->create();
        Profile::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/allergens')
            ->assertOk()
            ->assertJsonFragment(['code' => 'peanut', 'name' => 'Peanut']);

        $draftResponse = $this->postJson('/api/v1/assessments');
        $draftResponse->assertCreated()
            ->assertJsonPath('assessment.version', 1)
            ->assertJsonPath('assessment.status', 'draft');

        $assessmentId = (string) $draftResponse->json('assessment.id');

        $this->patchJson("/api/v1/assessments/{$assessmentId}", [
            'answers' => [
                'goal_type' => 'fat_loss',
                'current_weight_kg' => 68.5,
                'target_weight_kg' => 62.0,
                'height_cm' => 167.0,
                'activity_level' => 'moderate',
                'meals_per_day' => 3,
                'cooking_time_min' => 25,
                'daily_budget_idr' => 65000,
                'allergen_codes' => ['peanut', 'shellfish'],
                'dietary_rules' => ['halal'],
            ],
        ])->assertOk()
            ->assertJsonPath('assessment.answers.goal_type', 'fat_loss');

        $confirmResponse = $this->postJson("/api/v1/assessments/{$assessmentId}/confirm", [
            'consent_accepted' => true,
        ]);

        $confirmResponse->assertOk()
            ->assertJsonPath('assessment.status', 'confirmed')
            ->assertJsonPath('assessment.snapshot.goal_type', 'fat_loss')
            ->assertJsonPath('assessment.snapshot.allergen_codes', ['peanut', 'shellfish'])
            ->assertJsonPath('assessment.snapshot.dietary_rules', ['halal']);

        $this->assertDatabaseHas('goals', [
            'user_id' => $user->id,
            'type' => 'fat_loss',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('measurements', [
            'user_id' => $user->id,
            'weight_kg' => '68.50',
        ]);
        $this->assertDatabaseCount('user_allergies', 2);
        $this->assertDatabaseHas('user_dietary_rules', [
            'user_id' => $user->id,
            'rule_code' => 'halal',
            'is_hard_constraint' => true,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'actor_user_id' => $user->id,
            'entity_type' => 'assessment',
            'entity_id' => $assessmentId,
            'action' => 'assessment.confirmed',
        ]);

        // Confirmed snapshot is immutable
        $this->patchJson("/api/v1/assessments/{$assessmentId}", [
            'answers' => ['goal_type' => 'maintain'],
        ])->assertStatus(409)
            ->assertJsonPath('code', 'CONFLICT');

        $this->getJson('/api/v1/assessments')
            ->assertOk()
            ->assertJsonPath('has_confirmed_assessment', true);
    }

    public function test_incomplete_assessment_cannot_be_confirmed(): void
    {
        $user = User::factory()->create();
        Profile::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $assessmentId = (string) $this->postJson('/api/v1/assessments')->json('assessment.id');

        $this->patchJson("/api/v1/assessments/{$assessmentId}", [
            'answers' => ['goal_type' => 'maintain'],
        ])->assertOk();

        $this->postJson("/api/v1/assessments/{$assessmentId}/confirm", [
            'consent_accepted' => true,
        ])->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['details' => ['current_weight_kg', 'height_cm', 'activity_level', 'meals_per_day', 'daily_budget_idr']]);
    }

    public function test_second_confirmed_assessment_supersedes_first_without_overwriting_snapshot(): void
    {
        $user = User::factory()->create();
        Profile::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $v1Id = (string) $this->postJson('/api/v1/assessments')->json('assessment.id');
        $this->patchJson("/api/v1/assessments/{$v1Id}", [
            'answers' => [
                'goal_type' => 'maintain',
                'current_weight_kg' => 60,
                'height_cm' => 165,
                'activity_level' => 'light',
                'meals_per_day' => 3,
                'daily_budget_idr' => 50000,
                'allergen_codes' => ['peanut'],
                'dietary_rules' => [],
            ],
        ])->assertOk();
        $this->postJson("/api/v1/assessments/{$v1Id}/confirm", ['consent_accepted' => true])->assertOk();

        $v2Id = (string) $this->postJson('/api/v1/assessments')->json('assessment.id');
        $this->patchJson("/api/v1/assessments/{$v2Id}", [
            'answers' => [
                'goal_type' => 'muscle_gain',
                'current_weight_kg' => 61,
                'height_cm' => 165,
                'activity_level' => 'active',
                'meals_per_day' => 4,
                'daily_budget_idr' => 80000,
                'allergen_codes' => [],
                'dietary_rules' => ['halal'],
            ],
        ])->assertOk();
        $this->postJson("/api/v1/assessments/{$v2Id}/confirm", ['consent_accepted' => true])->assertOk();

        $v1 = Assessment::query()->findOrFail($v1Id);
        $v2 = Assessment::query()->findOrFail($v2Id);

        $this->assertSame('superseded', $v1->status);
        $this->assertSame('maintain', $v1->snapshot_json['goal_type']);
        $this->assertSame('confirmed', $v2->status);
        $this->assertSame('muscle_gain', $v2->snapshot_json['goal_type']);
    }

    public function test_cross_user_assessment_access_is_blocked(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        Sanctum::actingAs($userB);
        $assessmentBId = (string) $this->postJson('/api/v1/assessments')->json('assessment.id');

        Sanctum::actingAs($userA);

        $this->patchJson("/api/v1/assessments/{$assessmentBId}", [
            'answers' => ['goal_type' => 'maintain'],
        ])->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN');

        $this->postJson("/api/v1/assessments/{$assessmentBId}/confirm", [
            'consent_accepted' => true,
        ])->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN');
    }
}
