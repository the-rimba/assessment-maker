<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Rimba\AssessmentMaker\Filament\Resources\AssessmentAttemptResource;
use Rimba\AssessmentMaker\Filament\Resources\AssessmentResource;
use Rimba\AssessmentMaker\Filament\Resources\AssessmentTypeResource;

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
        $panel->resources([AssessmentTypeResource::class, AssessmentResource::class, AssessmentAttemptResource::class]);
    }

    public function boot(Panel $panel): void {}
}
