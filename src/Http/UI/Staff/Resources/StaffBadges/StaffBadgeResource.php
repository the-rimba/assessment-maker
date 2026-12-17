<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Staff\Resources\StaffBadges;

use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Rimba\AssessmentMaker\Http\UI\Staff\Resources\StaffBadges\Pages\ListStaffBadges;
use Rimba\AssessmentMaker\Models\StaffBadge;
use Rimba\AssessmentMaker\Support\CurrentStaff;

class StaffBadgeResource extends Resource
{
    protected static ?string $model = StaffBadge::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Learning';

    protected static string|\BackedEnum|null $navigationIcon = 'bites-lms-badge';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'My badges';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('badge.name')->label('Badge')->searchable(),
            TextColumn::make('badge.code')->label('Code')->searchable(),
            TextColumn::make('issued_at')->dateTime()->sortable(),
            TextColumn::make('expires_at')->dateTime()->sortable(),
        ])->defaultSort('issued_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('staff_id', app(CurrentStaff::class)->resolve()->getKey());
    }

    public static function getPages(): array
    {
        return ['index' => ListStaffBadges::route('/')];
    }
}
