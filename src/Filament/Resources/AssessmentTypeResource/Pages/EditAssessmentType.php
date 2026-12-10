<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Filament\Resources\AssessmentTypeResource\Pages;

use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Rimba\AssessmentMaker\Filament\Resources\AssessmentTypeResource;
use Rimba\AssessmentMaker\Services\AssessmentSchemaService;

class EditAssessmentType extends EditRecord
{
    protected static string $resource = AssessmentTypeResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        try {
            app(AssessmentSchemaService::class)->validateTemplate($data['schema']);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['data.schema' => $exception->getMessage()]);
        }

        return $data;
    }
}
