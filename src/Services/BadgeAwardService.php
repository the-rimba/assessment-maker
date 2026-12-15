<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Rimba\AssessmentMaker\Events\StaffBadgeChanged;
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
        // Serializing by staff prevents an older passing attempt overwriting a newer badge.
        DB::table('staff')->where('id', $attempt->staff_id)->lockForUpdate()->first();
        $badge = StaffBadge::query()->where('staff_id', $attempt->staff_id)
            ->where('assessment_code', $code)->lockForUpdate()->first();
        if ($badge !== null && $badge->issued_at->greaterThan($issuedAt)) {
            return;
        }
        if ($badge === null) {
            $badge = new StaffBadge;
            $badge->staff_id = $attempt->staff_id;
            $badge->assessment_code = $code;
        }
        $badge->assessment_attempt_id = $attempt->getKey();
        $badge->issued_at = $issuedAt;
        $badge->expires_at = $expiresAt;
        $badge->save();
        // Synchronous dispatch: certificate updates participate in the attempt transaction.
        StaffBadgeChanged::dispatch($attempt->staff_id, $code);
    }
}
