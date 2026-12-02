<?php

namespace App\Domain\Assessment\Actions;

use App\Models\Assessment;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UpdateAssessmentAnswersAction
{
    /**
     * @param  array<string, mixed>  $answers
     */
    public function execute(Assessment $assessment, array $answers): Assessment
    {
        return DB::transaction(function () use ($assessment, $answers): Assessment {
            $locked = Assessment::query()
                ->whereKey($assessment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'draft') {
                throw new ConflictHttpException('Confirmed or superseded assessments are immutable. Create a new draft assessment instead.');
            }

            foreach ($answers as $questionKey => $value) {
                $locked->answers()->updateOrCreate(
                    ['question_key' => $questionKey],
                    ['answer_json' => ['value' => $value]],
                );
            }

            return $locked->refresh()->load('answers');
        });
    }
}
