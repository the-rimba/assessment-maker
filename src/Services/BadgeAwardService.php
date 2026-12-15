<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Rimba\AssessmentMaker\Models\AssessmentAttempt;
use Rimba\AssessmentMaker\Models\StaffBadge;

class BadgeAwardService
{
    public function award(AssessmentAttempt $attempt): void
    {
        if (! $attempt->exists || ! $attempt->result || $attempt->staff_id === null || $attempt->created_at === null) {
            throw new InvalidArgumentException('A saved, passed, staff-linked attempt is required to award a badge.');
        }
        $months = $attempt->validity_months;
        if (! is_int($months) || $months < 1) {
            throw new InvalidArgumentException('A positive badge validity in months is required.');
        }
        $code = $attempt->assessment()->value('code');
        if (! is_string($code) || $code === '') {
            throw new InvalidArgumentException('A valid assessment code is required.');
        }
        $issuedAt = CarbonImmutable::instance($attempt->created_at);
        $expiresAt = $issuedAt->addMonthsNoOverflow($months);
        // Atomic upsert means repeated passes renew the same staff/code badge instead of duplicating it.
        StaffBadge::query()->upsert([[
            'staff_id' => $attempt->staff_id,
            'assessment_code' => $code,
            'assessment_attempt_id' => $attempt->getKey(),
            'issued_at' => $issuedAt,
            'expires_at' => $expiresAt,
            'created_at' => $issuedAt,
            'updated_at' => $issuedAt,
        ]], ['staff_id', 'assessment_code'], ['assessment_attempt_id', 'issued_at', 'expires_at', 'updated_at']);
    }
}
