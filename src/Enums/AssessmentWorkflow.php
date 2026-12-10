<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Enums;

use Filament\Support\Contracts\HasLabel;

enum AssessmentWorkflow: string implements HasLabel
{
    case LegacyMultipleChoice = 'legacy_multiple_choice';
    case TheoryTest = 'theory_test';
    case GageRR = 'gage_rr';

    public function getLabel(): string
    {
        return match ($this) {
            self::LegacyMultipleChoice => 'Legacy multiple choice',
            self::TheoryTest => 'Theory Test',
            self::GageRR => 'Gage R&R',
        };
    }
}
