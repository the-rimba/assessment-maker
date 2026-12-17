<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Team\Resources\Badges\Pages;

use Filament\Resources\Pages\CreateRecord;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Badges\BadgeResource;

class CreateBadge extends CreateRecord
{
    protected static string $resource = BadgeResource::class;
}
