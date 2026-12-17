<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Rimba\AssessmentMaker\Enums\AssessmentWorkflow;

class AssessmentAttempt extends Model
{
    protected $table = 'assessment_maker_assessment_attempts';

    protected $attributes = ['workflow' => 'legacy_multiple_choice', 'metadata' => '[]'];

    protected $fillable = ['assessment_id', 'badge_id', 'staff_id', 'participant', 'data', 'schema', 'content', 'passing_mark', 'validity_months', 'result', 'score', 'workflow', 'metadata'];

    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class);
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(config('assessment-maker.models.staff'), 'staff_id');
    }

    protected function metadata(): Attribute
    {
        return Attribute::make(
            get: function ($value): array {
                $decoded = is_string($value) ? json_decode($value, true) : null;

                return is_array($decoded) ? $decoded : [];
            },
            set: fn ($value): string => json_encode(is_array($value) ? $value : [], JSON_THROW_ON_ERROR),
        );
    }

    protected function casts(): array
    {
        return ['data' => 'array', 'schema' => 'array', 'content' => 'array', 'passing_mark' => 'decimal:2', 'validity_months' => 'integer', 'result' => 'boolean', 'score' => 'decimal:2', 'workflow' => AssessmentWorkflow::class];
    }
}
