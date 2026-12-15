<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Events;

use Illuminate\Foundation\Events\Dispatchable;

final readonly class StaffBadgeChanged
{
    use Dispatchable;

    public function __construct(public int $staffId, public string $assessmentCode) {}
}
