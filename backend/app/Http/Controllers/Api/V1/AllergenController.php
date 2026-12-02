<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Allergen;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AllergenController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $allergens = Allergen::query()
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return response()->json([
            'allergens' => $allergens,
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ]);
    }
}
