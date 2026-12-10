<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Staff\Resources\AssessmentAttempts\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Rimba\AssessmentMaker\Http\UI\Staff\Resources\AssessmentAttempts\AssessmentAttemptResource;

class ListAssessmentAttempts extends ListRecords
{
    protected static string $resource = AssessmentAttemptResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Take assessment')];
    }
}
