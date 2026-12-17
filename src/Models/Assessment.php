<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Rimba\AssessmentMaker\Enums\AssessmentWorkflow;
use Rimba\Knowledge\Models\LearningModule;

class Assessment extends Model
{
    protected static function booted(): void
    {
        static::updating(function (self $assessment): void {
            if ($assessment->isDirty('code')) {
                throw new \RuntimeException('Assessment codes are immutable historical identifiers.');
            }
        });
    }

    protected $table = 'assessment_maker_assessments';

    protected $attributes = ['workflow' => 'legacy_multiple_choice'];

    protected $fillable = ['assessment_type_id', 'learning_module_id', 'workflow', 'code', 'name', 'passing_mark', 'validity_months', 'badge_id', 'is_active', 'schema', 'content', 'metadata'];

    public function assessmentType(): BelongsTo
    {
        return $this->belongsTo(AssessmentType::class);
    }

    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(AssessmentAttempt::class);
    }

    public function learningModule(): BelongsTo
    {
        return $this->belongsTo(LearningModule::class);
    }

    protected function casts(): array
    {
        return ['schema' => 'array', 'content' => 'array', 'metadata' => 'array', 'is_active' => 'boolean', 'passing_mark' => 'decimal:2', 'validity_months' => 'integer', 'workflow' => AssessmentWorkflow::class];
    }
}
