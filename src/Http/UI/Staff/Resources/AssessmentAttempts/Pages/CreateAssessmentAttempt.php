<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Staff\Resources\AssessmentAttempts\Pages;

use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Rimba\AssessmentMaker\Http\UI\Staff\Resources\AssessmentAttempts\AssessmentAttemptResource;
use Rimba\AssessmentMaker\Models\Assessment;
use Rimba\AssessmentMaker\Models\AssessmentAttempt;
use Rimba\AssessmentMaker\Services\AssessmentSchemaService;
use Rimba\AssessmentMaker\Services\BadgeAwardService;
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
            throw ValidationException::withMessages([
                'data.assessment_id' => 'Your staff profile must have a name.',
            ]);
        }

        $assessment = Assessment::query()
            ->with('badge')
            ->where('is_active', true)
            ->find($data['assessment_id'] ?? null);

        if (! $assessment) {
            throw ValidationException::withMessages([
                'data.assessment_id' => 'Select an active assessment.',
            ]);
        }

        if ($assessment->badge_id !== null && (! $assessment->badge?->is_active || ($assessment->badge?->validity_months ?? 0) < 1)) {
            throw ValidationException::withMessages([
                'data.assessment_id' => 'The selected badge is unavailable.',
            ]);
        }

        if (($data['assessment_fingerprint'] ?? null) !== AssessmentAttemptResource::computeFingerprint($assessment)) {
            throw ValidationException::withMessages([
                'data.assessment_id' => 'The assessment changed. Select it again before continuing.',
            ]);
        }

        unset($data['assessment_fingerprint']);

        try {
            $result = app(AssessmentSchemaService::class)->score(
                $assessment->schema,
                $assessment->content,
                $data['data'] ?? [],
            );
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'data.data' => $exception->getMessage(),
            ]);
        }

        $maxScore = (float) ($result['max'] ?? 0);
        $score = $maxScore > 0
            ? round(((float) ($result['total'] ?? 0) / $maxScore) * 100, 2)
            : 0.0;

        $data['schema'] = $assessment->schema;
        $data['workflow'] = $assessment->workflow;
        $data['content'] = $assessment->content;
        $data['staff_id'] = $staff->getKey();
        $data['participant'] = $staff->name;
        $data['passing_mark'] = $assessment->passing_mark;
        $data['validity_months'] = $assessment->badge?->validity_months;
        $data['badge_id'] = $assessment->badge_id;
        $data['metadata'] = is_array($assessment->metadata) ? $assessment->metadata : [];
        $data['score'] = $score;
        $data['result'] = $score >= (float) $assessment->passing_mark;

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            /** @var AssessmentAttempt $attempt */
            $attempt = static::getModel()::create($data);

            if ($attempt->result) {
                app(BadgeAwardService::class)->award($attempt);
            }

            return $attempt;
        });
    }

    protected function getCreatedNotification(): ?Notification
    {
        /** @var AssessmentAttempt|null $record */
        $record = $this->getRecord();

        if (! $record) {
            return parent::getCreatedNotification();
        }

        return Notification::make()
            ->title($record->result ? 'Assessment Passed' : 'Assessment Submitted')
            ->body("Your score: {$record->score}% (Passing mark: {$record->passing_mark}%).")
            ->color($record->result ? 'success' : 'warning');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
