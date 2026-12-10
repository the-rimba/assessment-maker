<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Team\Resources\AssessmentTypes\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\AssessmentTypes\AssessmentTypeResource;

class ListAssessmentTypes extends ListRecords
{
    protected static string $resource = AssessmentTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
