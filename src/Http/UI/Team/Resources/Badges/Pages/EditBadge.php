<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Team\Resources\Badges\Pages;

use Filament\Resources\Pages\EditRecord;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Badges\BadgeResource;

class EditBadge extends EditRecord
{
    protected static string $resource = BadgeResource::class;
}
