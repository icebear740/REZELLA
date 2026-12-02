<?php

namespace Tests\Feature\Api\V1;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MeAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_me_request_returns_standard_401_envelope(): void
    {
        $this->getJson('/api/v1/me')
            ->assertStatus(401)
            ->assertHeader('X-Request-Id')
            ->assertJsonStructure(['code', 'message', 'details', 'request_id'])
            ->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    public function test_unknown_api_route_returns_standard_404_envelope(): void
    {
        $this->getJson('/api/v1/does-not-exist')
            ->assertStatus(404)
            ->assertHeader('X-Request-Id')
            ->assertJsonStructure(['code', 'message', 'details', 'request_id'])
            ->assertJsonPath('code', 'NOT_FOUND');
    }

    public function test_authenticated_user_can_update_own_profile_and_cannot_mass_assign_sensitive_fields(): void
    {
        $userA = User::factory()->create();
        $profileA = Profile::factory()->for($userA)->create([
            'display_name' => 'Initial Name',
            'timezone' => 'Asia/Jakarta',
        ]);

        $userB = User::factory()->create();
        $profileB = Profile::factory()->for($userB)->create([
            'display_name' => 'Other User',
        ]);

        Sanctum::actingAs($userA);

        $response = $this->patchJson('/api/v1/me', [
            'display_name' => 'Updated Name',
            'birth_date' => '2001-05-14',
            'height_cm' => 168.5,
            'timezone' => 'Asia/Makassar',
            // Attempted mass-assignment / IDOR tampering (must be ignored)
            'user_id' => $userB->id,
            'status' => 'suspended',
            'is_admin' => true,
        ]);

        $response->assertOk()
            ->assertJsonPath('user.id', $userA->id)
            ->assertJsonPath('user.status', 'active')
            ->assertJsonPath('user.profile.display_name', 'Updated Name')
            ->assertJsonPath('user.profile.birth_date', '2001-05-14')
            ->assertJsonPath('user.profile.height_cm', '168.50')
            ->assertJsonPath('user.profile.timezone', 'Asia/Makassar');

        $profileA->refresh();
        $profileB->refresh();

        $this->assertSame($userA->id, $profileA->user_id);
        $this->assertSame('Other User', $profileB->display_name);
    }

    public function test_two_user_ownership_policy_blocks_cross_account_profile_access(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $profileB = Profile::factory()->for($userB)->create();

        $this->assertFalse(Gate::forUser($userA)->allows('view', $profileB));
        $this->assertFalse(Gate::forUser($userA)->allows('update', $profileB));
        $this->assertTrue(Gate::forUser($userB)->allows('view', $profileB));
        $this->assertTrue(Gate::forUser($userB)->allows('update', $profileB));
    }
}
