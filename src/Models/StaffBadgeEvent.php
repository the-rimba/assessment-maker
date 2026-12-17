<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffBadgeEvent extends Model
{
    protected $table = 'assessment_maker_staff_badge_events';

    protected $fillable = ['staff_badge_id', 'assessment_attempt_id', 'event_type', 'previous_expires_at', 'expires_at', 'occurred_at'];

    protected function casts(): array
    {
        return ['previous_expires_at' => 'immutable_datetime', 'expires_at' => 'immutable_datetime', 'occurred_at' => 'immutable_datetime'];
    }

    public function staffBadge(): BelongsTo
    {
        return $this->belongsTo(StaffBadge::class);
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(AssessmentAttempt::class, 'assessment_attempt_id');
    }
}
