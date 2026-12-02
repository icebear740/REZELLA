<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\Actions\RegisterUserAction;
use App\Domain\Identity\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Requests\Api\V1\RegisterRequest;
use App\Http\Resources\Api\V1\MeResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, RegisterUserAction $registerUser): JsonResponse
    {
        $user = $registerUser->execute($request->validated());
        $token = $user->createToken('web')->plainTextToken;

        return response()->json([
            'user' => (new MeResource($user))->resolve($request),
            'token' => $token,
            'token_type' => 'Bearer',
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ], 201);
    }

    public function login(LoginRequest $request, AuditLogger $auditLogger): JsonResponse
    {
        $validated = $request->validated();

        /** @var User|null $user */
        $user = User::query()
            ->with('profile')
            ->where('email', $validated['email'])
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'code' => 'INVALID_CREDENTIALS',
                'message' => 'The provided credentials are incorrect.',
                'details' => null,
                'request_id' => (string) $request->attributes->get('request_id', ''),
            ], 401);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'code' => 'ACCOUNT_INACTIVE',
                'message' => 'This account is not active.',
                'details' => null,
                'request_id' => (string) $request->attributes->get('request_id', ''),
            ], 403);
        }

        $deviceName = is_string($validated['device_name'] ?? null) ? $validated['device_name'] : 'web';
        $token = $user->createToken($deviceName)->plainTextToken;

        $auditLogger->record(
            actorUserId: $user->id,
            entityType: 'user',
            entityId: $user->id,
            action: 'user.logged_in',
            safeMetadata: ['device' => $deviceName],
        );

        return response()->json([
            'user' => (new MeResource($user))->resolve($request),
            'token' => $token,
            'token_type' => 'Bearer',
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }

    public function logout(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->currentAccessToken()?->delete();

        $auditLogger->record(
            actorUserId: $user->id,
            entityType: 'user',
            entityId: $user->id,
            action: 'user.logged_out',
        );

        return response()->json([
            'status' => 'logged_out',
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }
}
