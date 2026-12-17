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
    /** Called once by the attempt creation action, within its transaction. Do not also register an observer. */
    public function award(AssessmentAttempt $attempt): void
    {
        if (! $attempt->exists || ! $attempt->result || $attempt->staff_id === null || $attempt->created_at === null) {
            throw new InvalidArgumentException('A saved, passed, staff-linked attempt is required.');
        }
        DB::transaction(function () use ($attempt): void {
            // Use the stored submission snapshot: later reassignment cannot rewrite attempt evidence.
            $definition = $attempt->badge;
            if ($definition === null) {
                // An assessment can intentionally award no credential.
                return;
            }
            if (! $definition->is_active || $definition->validity_months < 1) {
                throw new InvalidArgumentException('The selected badge must be active with a positive validity period.');
            }
            $issuedAt = CarbonImmutable::instance($attempt->created_at);
            // The attempt's duration snapshot, not a later edited badge definition, determines this award.
            $months = $attempt->validity_months;
            if (! is_int($months) || $months < 1) {
                throw new InvalidArgumentException('Badge validity snapshot is required.');
            }
            $expiresAt = $issuedAt->addMonthsNoOverflow($months);
            if (DB::table('staff')->where('id', $attempt->staff_id)->lockForUpdate()->first() === null) {
                throw new InvalidArgumentException('Unknown staff member.');
            }
            $badge = StaffBadge::query()->where('staff_id', $attempt->staff_id)
                ->where('badge_id', $definition->getKey())->lockForUpdate()->first();
            if ($badge !== null && ($badge->assessment_attempt_id === $attempt->getKey()
                || $badge->issued_at?->greaterThan($issuedAt))) {
                return;
            }
            $oldExpiry = $badge?->expires_at;
            $eventType = $badge === null ? 'awarded' : 'renewed';
            if ($badge === null) {
                $badge = new StaffBadge;
                $badge->staff_id = $attempt->staff_id;
                $badge->badge_id = $definition->getKey();
                // Legacy column stays populated until an explicitly planned schema retirement.
                $badge->assessment_code = $definition->code;
            }
            $badge->assessment_attempt_id = $attempt->getKey();
            $badge->issued_at = $issuedAt;
            $badge->expires_at = $oldExpiry !== null && $oldExpiry->greaterThan($expiresAt) ? $oldExpiry : $expiresAt;
            $badge->save();
            $badge->events()->create([
                'assessment_attempt_id' => $attempt->getKey(), 'event_type' => $eventType,
                'previous_expires_at' => $oldExpiry, 'expires_at' => $badge->expires_at, 'occurred_at' => now(),
            ]);
            // Synchronous dispatch keeps Knowledge recalculation atomic with badge issuance.
            StaffBadgeChanged::dispatch((int) $attempt->staff_id, (int) $definition->getKey());
        });
    }
}
