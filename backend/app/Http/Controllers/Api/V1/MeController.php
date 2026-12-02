<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\Actions\UpdateProfileAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateProfileRequest;
use App\Http\Resources\Api\V1\MeResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MeController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user()->load('profile');

        if ($user->profile !== null) {
            Gate::authorize('view', $user->profile);
        }

        return response()->json([
            'user' => (new MeResource($user))->resolve($request),
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }

    public function update(UpdateProfileRequest $request, UpdateProfileAction $updateProfile): JsonResponse
    {
        /** @var User $user */
        $user = $request->user()->load('profile');

        $profile = $user->profile;

        if ($profile === null) {
            $profile = $user->profile()->create([
                'display_name' => (string) ($request->validated('display_name') ?? 'REZELLA Member'),
                'timezone' => (string) ($request->validated('timezone') ?? 'Asia/Jakarta'),
            ]);
        }

        Gate::authorize('update', $profile);

        $updateProfile->execute($user, $profile, $request->validated());

        return response()->json([
            'user' => (new MeResource($user->refresh()->load('profile')))->resolve($request),
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }
}
