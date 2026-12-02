<?php

namespace Tests\Feature\Api\V1;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_uuidv7_user_profile_and_returns_bearer_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'email' => '  Ayu.Test@Example.COM  ',
            'password' => 'StrongPass123',
            'display_name' => 'Ayu',
            'timezone' => 'Asia/Jakarta',
        ]);

        $response->assertCreated()
            ->assertHeader('X-Request-Id')
            ->assertJsonStructure([
                'user' => ['id', 'email', 'status', 'profile' => ['id', 'display_name', 'timezone']],
                'token',
                'token_type',
                'request_id',
            ])
            ->assertJsonPath('user.email', 'ayu.test@example.com')
            ->assertJsonPath('user.status', 'active')
            ->assertJsonPath('user.profile.display_name', 'Ayu')
            ->assertJsonPath('token_type', 'Bearer');

        $userId = (string) $response->json('user.id');
        $this->assertTrue(Str::isUuid($userId));

        $this->assertDatabaseHas('users', [
            'id' => $userId,
            'email' => 'ayu.test@example.com',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('profiles', [
            'user_id' => $userId,
            'display_name' => 'Ayu',
            'timezone' => 'Asia/Jakarta',
        ]);

        $this->assertDatabaseHas('audit_events', [
            'actor_user_id' => $userId,
            'entity_type' => 'user',
            'entity_id' => $userId,
            'action' => 'user.registered',
        ]);
    }

    public function test_register_rejects_duplicate_email_case_insensitively_with_error_envelope(): void
    {
        User::factory()->create(['email' => 'member@example.com']);

        $response = $this->postJson('/api/v1/auth/register', [
            'email' => 'MEMBER@Example.com',
            'password' => 'StrongPass123',
            'display_name' => 'Duplicate',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['code', 'message', 'details' => ['email'], 'request_id']);
    }

    public function test_login_and_logout_lifecycle_and_revoked_token_rejected(): void
    {
        $user = User::factory()->create([
            'email' => 'coach.user@example.com',
            'password' => 'SecretPass99',
        ]);
        $user->profile()->create([
            'display_name' => 'Coach User',
            'timezone' => 'Asia/Jakarta',
        ]);

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'COACH.USER@example.com',
            'password' => 'SecretPass99',
            'device_name' => 'web-browser',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('token_type', 'Bearer');

        $token = (string) $loginResponse->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'coach.user@example.com');

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('status', 'logged_out');

        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Reset Sanctum cached guard user to verify revoked token rejection
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertStatus(401)
            ->assertJsonPath('code', 'UNAUTHENTICATED');

        $this->assertTrue(
            AuditEvent::query()->where('actor_user_id', $user->id)->where('action', 'user.logged_out')->exists()
        );
    }

    public function test_login_returns_non_disclosing_error_for_invalid_credentials(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'nonexistent@example.com',
            'password' => 'WrongPassword1',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('code', 'INVALID_CREDENTIALS')
            ->assertJsonStructure(['code', 'message', 'details', 'request_id']);
    }

    public function test_suspended_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'email' => 'suspended@example.com',
            'password' => 'SecretPass99',
        ]);
        $user->status = 'suspended';
        $user->save();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'suspended@example.com',
            'password' => 'SecretPass99',
        ])->assertStatus(403)
            ->assertJsonPath('code', 'ACCOUNT_INACTIVE');
    }
}
