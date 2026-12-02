<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdaptationAction extends Model
{
    use HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'from_plan_version_id',
        'to_plan_version_id',
        'reason_code',
        'proposal_json',
        'status',
        'approved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'proposal_json' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<PlanVersion, $this>
     */
    public function fromPlanVersion(): BelongsTo
    {
        return $this->belongsTo(PlanVersion::class, 'from_plan_version_id');
    }

    /**
     * @return BelongsTo<PlanVersion, $this>
     */
    public function toPlanVersion(): BelongsTo
    {
        return $this->belongsTo(PlanVersion::class, 'to_plan_version_id');
    }
}
