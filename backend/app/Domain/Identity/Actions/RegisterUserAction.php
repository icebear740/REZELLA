<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Services\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegisterUserAction
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Atomically create a user account and initial profile.
     *
     * @param  array{email: string, password: string, display_name: string, timezone?: string}  $data
     */
    public function execute(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'email' => strtolower(trim($data['email'])),
                'password' => $data['password'],
            ]);

            $user->profile()->create([
                'display_name' => trim($data['display_name']),
                'timezone' => $data['timezone'] ?? 'Asia/Jakarta',
            ]);

            $this->auditLogger->record(
                actorUserId: $user->id,
                entityType: 'user',
                entityId: $user->id,
                action: 'user.registered',
            );

            return $user->load('profile');
        });
    }
}
