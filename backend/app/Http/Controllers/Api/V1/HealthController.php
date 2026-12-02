<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function health(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'service' => 'rezella-api',
            'version' => 'v1',
            'timestamp' => now()->utc()->toIso8601String(),
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }

    public function ready(Request $request): JsonResponse
    {
        $databaseStatus = 'ok';
        $httpStatus = 200;
        $serviceStatus = 'ok';

        try {
            DB::select('SELECT 1');
        } catch (Throwable) {
            $databaseStatus = 'error';
            $httpStatus = 503;
            $serviceStatus = 'unavailable';
        }

        return response()->json([
            'status' => $serviceStatus,
            'service' => 'rezella-api',
            'version' => 'v1',
            'timestamp' => now()->utc()->toIso8601String(),
            'request_id' => (string) $request->attributes->get('request_id', ''),
            'checks' => [
                'database' => $databaseStatus,
            ],
        ], $httpStatus);
    }
}
