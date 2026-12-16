<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Services;

use InvalidArgumentException;
use Rimba\MediaLibrary\Services\MediaResolver;

final class AssessmentMediaResolver
{
    public function validateImage(mixed $id): void
    {
        if (! app(MediaResolver::class)->resolve($id, ['image'])) {
            throw new InvalidArgumentException('Assessment image must reference an accessible Media Library image UUID.');
        }
    }
}
