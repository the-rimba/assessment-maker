<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Team\Resources\Assessments\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Assessments\AssessmentResource;
use Rimba\AssessmentMaker\Models\AssessmentType;
use Rimba\AssessmentMaker\Services\AssessmentSchemaService;

class CreateAssessment extends CreateRecord
{
    protected static string $resource = AssessmentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! filter_var($data['validity_months'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
            throw ValidationException::withMessages(['data.validity_months' => 'Enter a positive number of months.']);
        }
        $type = AssessmentType::query()->where('is_active', true)->find($data['assessment_type_id']);
        if (! $type) {
            throw ValidationException::withMessages(['data.assessment_type_id' => 'Select an active assessment type.']);
        }
        if (($data['template_fingerprint'] ?? null) !== app(AssessmentSchemaService::class)->fingerprint([$type->schema, $type->workflow->value])) {
            throw ValidationException::withMessages(['data.assessment_type_id' => 'The assessment type changed. Select it again before continuing.']);
        }
        unset($data['template_fingerprint']);
        try {
            app(AssessmentSchemaService::class)->validateContent($type->schema, $data['content'] ?? []);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['data.content' => $exception->getMessage()]);
        }
        $data['schema'] = $type->schema;
        $data['workflow'] = $type->workflow;

        return $data;
    }
}
