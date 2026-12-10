<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Team\Resources\AssessmentTypes\Pages;

use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\AssessmentTypes\AssessmentTypeResource;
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
