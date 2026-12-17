<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Team\Resources\Assessments\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Assessments\AssessmentResource;
use Rimba\AssessmentMaker\Services\AssessmentSchemaService;

class EditAssessment extends EditRecord
{
    protected static string $resource = AssessmentResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['template_fingerprint'], $data['assessment_type_id']);
        $data['validity_months'] = null;
        try {
            app(AssessmentSchemaService::class)->validateContent($this->getRecord()->schema, $data['content'] ?? []);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['data.content' => $exception->getMessage()]);
        }

        return $data;
    }
}
