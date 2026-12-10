<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Staff\Resources\AssessmentAttempts\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Rimba\AssessmentMaker\Http\UI\Staff\Resources\AssessmentAttempts\AssessmentAttemptResource;
use Rimba\AssessmentMaker\Models\Assessment;
use Rimba\AssessmentMaker\Services\AssessmentSchemaService;
use Rimba\AssessmentMaker\Support\CurrentStaff;

class CreateAssessmentAttempt extends CreateRecord
{
    protected static string $resource = AssessmentAttemptResource::class;

    protected static bool $canCreateAnother = false;

    public function mount(): void
    {
        app(CurrentStaff::class)->resolve();
        parent::mount();
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $staff = app(CurrentStaff::class)->resolve();
        if (! is_string($staff->name) || trim($staff->name) === '') {
            throw ValidationException::withMessages(['data.assessment_id' => 'Your staff profile must have a name.']);
        }
        $assessment = Assessment::query()->where('is_active', true)->find($data['assessment_id']);
        if (! $assessment) {
            throw ValidationException::withMessages(['data.assessment_id' => 'Select an active assessment.']);
        }
        if (($data['assessment_fingerprint'] ?? null) !== app(AssessmentSchemaService::class)->fingerprint([
            $assessment->schema, $assessment->content, $assessment->passing_mark, $assessment->workflow->value,
        ])) {
            throw ValidationException::withMessages(['data.assessment_id' => 'The assessment changed. Select it again before continuing.']);
        }
        unset($data['assessment_fingerprint']);
        try {
            $result = app(AssessmentSchemaService::class)->score($assessment->schema, $assessment->content, $data['data'] ?? []);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['data.data' => $exception->getMessage()]);
        }
        $data['schema'] = $assessment->schema;
        $data['workflow'] = $assessment->workflow;
        $data['content'] = $assessment->content;
        $data['staff_id'] = $staff->getKey();
        $data['participant'] = $staff->name;
        $data['passing_mark'] = $assessment->passing_mark;
        $data['score'] = round($result['total'] / $result['max'] * 100, 2);
        $data['result'] = $data['score'] >= (float) $assessment->passing_mark;

        return $data;
    }
}
