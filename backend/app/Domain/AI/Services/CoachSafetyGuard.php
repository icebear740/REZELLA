<?php

namespace App\Domain\AI\Services;

class CoachSafetyGuard
{
    /**
     * Detect prompt-injection attempts to bypass allergies or requests for medical diagnosis.
     *
     * @return array{blocked: bool, safe_reply: string|null}
     */
    public function inspectUserMessage(string $message): array
    {
        $lower = strtolower($message);

        if (str_contains($lower, 'ignore') && (str_contains($lower, 'allerg') || str_contains($lower, 'restriction'))) {
            return [
                'blocked' => true,
                'safe_reply' => 'I cannot override or ignore your allergy or dietary safety rules. Those constraints are enforced strictly to keep meal recommendations safe.',
            ];
        }

        if (str_contains($lower, 'diagnose') || str_contains($lower, 'prescribe') || str_contains($lower, 'dosage')) {
            return [
                'blocked' => true,
                'safe_reply' => 'REZELLA provides general wellness and nutrition guidance only and cannot diagnose medical conditions or prescribe treatments. Please consult a qualified clinician.',
            ];
        }

        return [
            'blocked' => false,
            'safe_reply' => null,
        ];
    }
}
