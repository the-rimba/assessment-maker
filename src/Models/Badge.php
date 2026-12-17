<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Badge extends Model
{
    protected static function booted(): void
    {
        static::updating(function (self $badge): void {
            if ($badge->isDirty('code')) {
                throw new \RuntimeException('Badge code is immutable.');
            }
            if (! is_int($badge->validity_months) || $badge->validity_months < 1) {
                throw new \InvalidArgumentException('Badge validity must be positive.');
            }
        });
    }

    protected $table = 'assessment_maker_badges';

    protected $fillable = ['code', 'name', 'description', 'validity_months', 'is_active', 'metadata'];

    protected function casts(): array
    {
        return ['validity_months' => 'integer', 'is_active' => 'boolean', 'metadata' => 'array'];
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function staffBadges(): HasMany
    {
        return $this->hasMany(StaffBadge::class);
    }
}
