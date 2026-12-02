<?php

use App\Http\Controllers\Api\V1\AccountPrivacyController;
use App\Http\Controllers\Api\V1\AICoachController;
use App\Http\Controllers\Api\V1\AllergenController;
use App\Http\Controllers\Api\V1\AssessmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\EntitlementController;
use App\Http\Controllers\Api\V1\FoodController;
use App\Http\Controllers\Api\V1\FoodLogController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\PlanController;
use App\Http\Controllers\Api\V1\ProgressController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', [HealthController::class, 'health']);
    Route::get('/ready', [HealthController::class, 'ready']);

    Route::prefix('auth')->middleware('throttle:auth')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
    });

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/me', [MeController::class, 'show']);
        Route::patch('/me', [MeController::class, 'update']);

        Route::get('/allergens', [AllergenController::class, 'index']);
        Route::get('/assessments', [AssessmentController::class, 'index']);
        Route::post('/assessments', [AssessmentController::class, 'store']);
        Route::patch('/assessments/{assessment}', [AssessmentController::class, 'update']);
        Route::post('/assessments/{assessment}/confirm', [AssessmentController::class, 'confirm']);

        Route::get('/foods', [FoodController::class, 'index']);
        Route::get('/foods/{food}', [FoodController::class, 'show']);

        Route::post('/plans/generate', [PlanController::class, 'generate']);
        Route::get('/plans/current', [PlanController::class, 'current']);
        Route::get('/plans/history', [PlanController::class, 'history']);
        Route::post('/plans/{mealPlan}/versions/{version}/approve', [PlanController::class, 'approveVersion']);
        Route::post('/plans/{mealPlan}/adaptations', [PlanController::class, 'proposeAdaptation']);
        Route::post('/adaptations/{adaptation}/approve', [PlanController::class, 'approveAdaptation']);

        Route::get('/food-logs', [FoodLogController::class, 'index']);
        Route::post('/food-logs', [FoodLogController::class, 'store']);
        Route::patch('/food-logs/{foodLog}', [FoodLogController::class, 'update']);
        Route::delete('/food-logs/{foodLog}', [FoodLogController::class, 'destroy']);

        Route::get('/progress/summary', [ProgressController::class, 'summary']);
        Route::post('/measurements', [ProgressController::class, 'storeMeasurement']);

        Route::get('/entitlements', [EntitlementController::class, 'show']);
        Route::get('/ai/usage', [AICoachController::class, 'usage']);
        Route::post('/ai/chat', [AICoachController::class, 'chat']);

        Route::get('/account/export', [AccountPrivacyController::class, 'export']);
        Route::delete('/account', [AccountPrivacyController::class, 'destroy']);
    });
});
