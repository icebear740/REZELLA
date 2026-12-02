<?php

namespace Tests\Feature\Api\V1;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class AccountPrivacyAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_attached_to_api_responses(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_account_export_returns_only_authenticated_users_data_without_secrets(): void
    {
        $userA = User::factory()->create(['email' => 'alice@example.com']);
        Profile::factory()->for($userA)->create(['display_name' => 'Alice']);

        $userB = User::factory()->create(['email' => 'bob@example.com']);
        Profile::factory()->for($userB)->create(['display_name' => 'Bob']);

        Sanctum::actingAs($userA);

        $response = $this->getJson('/api/v1/account/export');
        $response->assertOk()
            ->assertJsonPath('account.email', 'alice@example.com')
            ->assertJsonPath('profile.display_name', 'Alice');

        $raw = (string) $response->getContent();
        $this->assertStringNotContainsString('bob@example.com', $raw);
        $this->assertStringNotContainsString('password', $raw);
        $this->assertStringNotContainsString('remember_token', $raw);
    }

    public function test_account_deletion_requires_password_revokes_tokens_and_anonymizes_account(): void
    {
        $user = User::factory()->create([
            'email' => 'delete.me@example.com',
            'password' => 'MySecretPass123',
        ]);
        Profile::factory()->for($user)->create(['display_name' => 'Delete Me']);

        $token = $user->createToken('web')->plainTextToken;

        // Wrong password rejected
        $this->withToken($token)
            ->deleteJson('/api/v1/account', ['current_password' => 'WrongPass999'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR');

        // Correct password deletes & revokes all tokens
        $this->withToken($token)
            ->deleteJson('/api/v1/account', ['current_password' => 'MySecretPass123'])
            ->assertOk()
            ->assertJsonPath('status', 'deletion_initiated');

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertStatus(401)
            ->assertJsonPath('code', 'UNAUTHENTICATED');

        $user->refresh();
        $this->assertSame('deleted', $user->status);
        $this->assertStringContainsString('@deleted.rezella.local', $user->email);
    }

    public function test_production_unhandled_exception_does_not_leak_internal_details(): void
    {
        config(['app.debug' => false]);

        Route::get('/api/v1/_test-boom', function (): void {
            throw new RuntimeException('SQLSTATE[42S02] sensitive internal db leak');
        });

        $response = $this->getJson('/api/v1/_test-boom');
        $response->assertStatus(500)
            ->assertJsonPath('code', 'INTERNAL_ERROR')
            ->assertJsonStructure(['code', 'message', 'details', 'request_id']);

        $this->assertStringNotContainsString('sensitive internal db leak', (string) $response->getContent());
    }
}
