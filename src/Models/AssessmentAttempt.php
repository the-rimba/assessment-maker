<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Rimba\AssessmentMaker\Enums\AssessmentWorkflow;

class AssessmentAttempt extends Model
{
    protected $table = 'assessment_maker_assessment_attempts';

    protected $attributes = ['workflow' => 'legacy_multiple_choice'];

    protected $fillable = ['assessment_id', 'staff_id', 'participant', 'data', 'schema', 'content', 'passing_mark', 'result', 'score', 'workflow'];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(config('assessment-maker.models.staff'), 'staff_id');
    }

    protected function casts(): array
    {
        return ['data' => 'array', 'schema' => 'array', 'content' => 'array', 'passing_mark' => 'decimal:2', 'result' => 'boolean', 'score' => 'decimal:2', 'workflow' => AssessmentWorkflow::class];
    }
}
