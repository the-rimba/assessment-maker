<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Rimba\AssessmentMaker\Enums\AssessmentWorkflow;

class AssessmentType extends Model
{
    protected $table = 'assessment_maker_assessment_types';

    protected $attributes = ['workflow' => 'legacy_multiple_choice'];

    protected $fillable = ['code', 'name', 'is_active', 'schema', 'workflow', 'metadata'];

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    protected function casts(): array
    {
        return ['schema' => 'array', 'metadata' => 'array', 'is_active' => 'boolean', 'workflow' => AssessmentWorkflow::class];
    }
}
