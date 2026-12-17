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
        $type = AssessmentType::query()->where('is_active', true)->find($data['assessment_type_id']);
        if (! $type) {
            throw ValidationException::withMessages(['data.assessment_type_id' => 'Select an active assessment type.']);
        }
        if (($data['template_fingerprint'] ?? null) !== app(AssessmentSchemaService::class)->fingerprint([$type->schema, $type->workflow->value])) {
            throw ValidationException::withMessages(['data.assessment_type_id' => 'The assessment type changed. Select it again before continuing.']);
        }
        unset($data['template_fingerprint']);
        $data['validity_months'] = null;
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
