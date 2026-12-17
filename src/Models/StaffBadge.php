<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffBadge extends Model
{
    protected $table = 'assessment_maker_staff_badges';

    protected $fillable = ['staff_id', 'assessment_code', 'badge_id', 'assessment_attempt_id', 'issued_at', 'expires_at'];

    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(StaffBadgeEvent::class);
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(AssessmentAttempt::class, 'assessment_attempt_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(config('assessment-maker.models.staff'), 'staff_id');
    }

    protected function casts(): array
    {
        return ['issued_at' => 'immutable_datetime', 'expires_at' => 'immutable_datetime'];
    }
}
