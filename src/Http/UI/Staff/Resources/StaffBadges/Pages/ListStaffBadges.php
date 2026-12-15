<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Staff\Resources\StaffBadges\Pages;

use Filament\Resources\Pages\ListRecords;
use Rimba\AssessmentMaker\Http\UI\Staff\Resources\StaffBadges\StaffBadgeResource;

class ListStaffBadges extends ListRecords
{
    protected static string $resource = StaffBadgeResource::class;
}
