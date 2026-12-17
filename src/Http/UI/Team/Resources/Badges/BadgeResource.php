<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Team\Resources\Badges;

use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Badges\Pages\CreateBadge;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Badges\Pages\EditBadge;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Badges\Pages\ListBadges;
use Rimba\AssessmentMaker\Models\Badge;

class BadgeResource extends Resource
{
    protected static ?string $model = Badge::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Knowledge';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Badges';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->required()->maxLength(255)->unique(ignoreRecord: true)->disabledOn('edit'),
            TextInput::make('name')->required()->maxLength(255),
            Textarea::make('description'),
            TextInput::make('validity_months')->label('Validity (months)')->integer()->minValue(1)->required(),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->searchable(), TextColumn::make('name')->searchable(),
            TextColumn::make('validity_months')->label('Validity (months)')->sortable(),
            IconColumn::make('is_active')->boolean(),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListBadges::route('/'), 'create' => CreateBadge::route('/create'), 'edit' => EditBadge::route('/{record}/edit')];
    }
}
