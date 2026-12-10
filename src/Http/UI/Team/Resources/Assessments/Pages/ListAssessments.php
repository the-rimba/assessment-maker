<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Team\Resources\Assessments\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Assessments\AssessmentResource;

class ListAssessments extends ListRecords
{
    protected static string $resource = AssessmentResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
