<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Filament\Resources\AssessmentTypeResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Rimba\AssessmentMaker\Filament\Resources\AssessmentTypeResource;
use Rimba\AssessmentMaker\Services\AssessmentSchemaService;

class CreateAssessmentType extends CreateRecord
{
    protected static string $resource = AssessmentTypeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        try {
            app(AssessmentSchemaService::class)->validateTemplate($data['schema']);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['data.schema' => $exception->getMessage()]);
        }

        return $data;
    }
}
