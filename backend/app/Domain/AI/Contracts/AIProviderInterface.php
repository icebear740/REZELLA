<?php

namespace App\Domain\AI\Contracts;

interface AIProviderInterface
{
    /**
     * @param  array<string, mixed>  $sanitizedContext
     * @return array{answer: string, provider: string, model: string, input_tokens: int, output_tokens: int, estimated_cost_usd: float}
     */
    public function generate(string $userMessage, array $sanitizedContext): array;
}
