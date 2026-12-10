<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Support;

use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class CurrentStaff
{
    public function resolve(): Model
    {
        $user = Filament::auth()->user();
        $userId = $user?->getAuthIdentifier();
        if ($userId === null || (string) $userId === '') {
            throw new AuthorizationException('An authenticated user is required to take an assessment.');
        }
        $staffClass = config('assessment-maker.models.staff');
        if (! is_string($staffClass) || ! is_subclass_of($staffClass, Model::class)) {
            throw new LogicException('The Assessment Maker staff model is not configured.');
        }
        $staff = $staffClass::query()->where('user_id', $userId)->limit(2)->get();
        if ($staff->count() !== 1) {
            throw new AuthorizationException('The authenticated user must have exactly one linked staff record.');
        }

        return $staff->first();
    }
}
