<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentType extends Model
{
    protected $table = 'assessment_maker_assessment_types';

    protected $fillable = ['code', 'name', 'is_active', 'schema'];

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    protected function casts(): array
    {
        return ['schema' => 'array', 'is_active' => 'boolean'];
    }
}
