<?php

namespace App\Providers;

use App\Domain\AI\Contracts\AIProviderInterface;
use App\Domain\AI\Providers\LocalSafeMockProvider;
use App\Domain\Assessment\Policies\AssessmentPolicy;
use App\Domain\Identity\Policies\ProfilePolicy;
use App\Domain\Logging\Policies\FoodLogPolicy;
use App\Domain\Planning\Policies\AdaptationActionPolicy;
use App\Domain\Planning\Policies\MealPlanPolicy;
use App\Models\AdaptationAction;
use App\Models\Assessment;
use App\Models\FoodLog;
use App\Models\MealPlan;
use App\Models\Profile;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AIProviderInterface::class, LocalSafeMockProvider::class);
    }

    public function boot(): void
    {
        Gate::policy(Profile::class, ProfilePolicy::class);
        Gate::policy(Assessment::class, AssessmentPolicy::class);
        Gate::policy(MealPlan::class, MealPlanPolicy::class);
        Gate::policy(AdaptationAction::class, AdaptationActionPolicy::class);
        Gate::policy(FoodLog::class, FoodLogPolicy::class);

        RateLimiter::for('auth', function (Request $request): Limit {
            $email = is_string($request->input('email')) ? strtolower(trim($request->input('email'))) : '';

            return Limit::perMinute(10)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) ($request->user()?->id ?? $request->ip()));
        });
    }
}
