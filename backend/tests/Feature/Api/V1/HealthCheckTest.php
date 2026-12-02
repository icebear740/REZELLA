<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_health_endpoint_returns_ok_and_request_id(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertOk()
            ->assertHeader('X-Request-Id')
            ->assertJsonStructure([
                'status',
                'service',
                'version',
                'timestamp',
                'request_id',
            ])
            ->assertJson([
                'status' => 'ok',
                'service' => 'rezella-api',
                'version' => 'v1',
            ]);
    }

    public function test_ready_endpoint_returns_ok_when_mysql_is_reachable(): void
    {
        $response = $this->getJson('/api/v1/ready');

        $response->assertOk()
            ->assertHeader('X-Request-Id')
            ->assertJson([
                'status' => 'ok',
                'service' => 'rezella-api',
                'version' => 'v1',
                'checks' => [
                    'database' => 'ok',
                ],
            ]);
    }

    public function test_ready_endpoint_returns_503_without_leaking_sql_errors_when_database_fails(): void
    {
        DB::shouldReceive('select')
            ->once()
            ->with('SELECT 1')
            ->andThrow(new RuntimeException('SQLSTATE[HY000] secret internal error'));

        $response = $this->getJson('/api/v1/ready');

        $response->assertStatus(503)
            ->assertJson([
                'status' => 'unavailable',
                'checks' => [
                    'database' => 'error',
                ],
            ]);

        $this->assertStringNotContainsString('secret internal error', (string) $response->getContent());
    }
}
