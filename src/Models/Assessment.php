<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    protected $table = 'assessment_maker_assessments';

    protected $fillable = ['assessment_type_id', 'code', 'name', 'passing_mark', 'is_active', 'schema', 'content'];

    public function assessmentType(): BelongsTo
    {
        return $this->belongsTo(AssessmentType::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(AssessmentAttempt::class);
    }

    protected function casts(): array
    {
        return ['schema' => 'array', 'content' => 'array', 'is_active' => 'boolean', 'passing_mark' => 'decimal:2'];
    }
}
