<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentAttempt extends Model
{
    protected $table = 'assessment_maker_assessment_attempts';

    protected $fillable = ['assessment_id', 'participant', 'data', 'schema', 'content', 'passing_mark', 'result', 'score'];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    protected function casts(): array
    {
        return ['data' => 'array', 'schema' => 'array', 'content' => 'array', 'passing_mark' => 'decimal:2', 'result' => 'boolean', 'score' => 'decimal:2'];
    }
}
