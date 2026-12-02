<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entitlements\Services\EntitlementService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EntitlementController extends Controller
{
    public function show(Request $request, EntitlementService $entitlements): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            ...$entitlements->resolveForUser($user),
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }
}
