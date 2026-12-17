<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Rimba\AssessmentMaker\Http\UI\Staff\Resources\AssessmentAttempts\AssessmentAttemptResource;
use Rimba\AssessmentMaker\Http\UI\Staff\Resources\StaffBadges\StaffBadgeResource;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Assessments\AssessmentResource;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\AssessmentTypes\AssessmentTypeResource;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Badges\BadgeResource;

class AssessmentMakerPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'assessment-maker';
    }

    public function register(Panel $panel): void
    {
        if ($panel->getId() === 'team') {
            $panel->resources([AssessmentTypeResource::class, AssessmentResource::class, BadgeResource::class]);
        } elseif ($panel->getId() === 'staff') {
            $panel->resources([AssessmentAttemptResource::class, StaffBadgeResource::class]);
        }
    }

    public function boot(Panel $panel): void {}
}
