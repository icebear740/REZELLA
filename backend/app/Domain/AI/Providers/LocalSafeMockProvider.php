<?php

namespace App\Domain\AI\Providers;

use App\Domain\AI\Contracts\AIProviderInterface;

class LocalSafeMockProvider implements AIProviderInterface
{
    /**
     * Deterministic safe provider for local development and automated tests.
     * Never fabricates nutrition facts or bypasses allergy constraints.
     *
     * @param  array<string, mixed>  $sanitizedContext
     * @return array{answer: string, provider: string, model: string, input_tokens: int, output_tokens: int, estimated_cost_usd: float}
     */
    public function generate(string $userMessage, array $sanitizedContext): array
    {
        $goal = (string) ($sanitizedContext['goal_type'] ?? 'balanced everyday nutrition');
        $allergens = is_array($sanitizedContext['allergen_codes'] ?? null) ? $sanitizedContext['allergen_codes'] : [];
        $allergenNote = $allergens === []
            ? 'No allergen restrictions are currently listed on your profile.'
            : 'I will keep your hard allergen exclusions in mind ('.implode(', ', $allergens).').';

        $answer = sprintf(
            'Here is practical guidance aligned with your %s goal: focus on balanced protein, fiber, and realistic portions that fit your schedule. %s Use the verified food catalog and Planner Swap tool before making any plan changes—REZELLA provides general wellness guidance, not medical advice.',
            str_replace('_', ' ', $goal),
            $allergenNote,
        );

        $inputTokens = max(20, (int) ceil(strlen($userMessage) / 4));
        $outputTokens = max(30, (int) ceil(strlen($answer) / 4));

        return [
            'answer' => $answer,
            'provider' => (string) config('ai.provider', 'mock'),
            'model' => (string) config('ai.model', 'rezella-safe-mock-v1'),
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'estimated_cost_usd' => round(($inputTokens * 0.000001) + ($outputTokens * 0.000002), 6),
        ];
    }
}
