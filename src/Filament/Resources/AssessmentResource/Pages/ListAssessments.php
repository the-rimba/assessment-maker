<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Filament\Resources\AssessmentResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Rimba\AssessmentMaker\Filament\Resources\AssessmentResource;

class ListAssessments extends ListRecords
{
    protected static string $resource = AssessmentResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
