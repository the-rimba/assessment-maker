<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Filament\Resources\AssessmentTypeResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Rimba\AssessmentMaker\Filament\Resources\AssessmentTypeResource;

class ListAssessmentTypes extends ListRecords
{
    protected static string $resource = AssessmentTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
