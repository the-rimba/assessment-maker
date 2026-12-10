<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Team\Resources\AssessmentTypes;

use Filament\Actions\EditAction;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Rimba\AssessmentMaker\Enums\AssessmentWorkflow;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\AssessmentTypes\Pages\CreateAssessmentType;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\AssessmentTypes\Pages\EditAssessmentType;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\AssessmentTypes\Pages\ListAssessmentTypes;
use Rimba\AssessmentMaker\Models\AssessmentType;

class AssessmentTypeResource extends Resource
{
    protected static ?string $model = AssessmentType::class;

    public static function form(Schema $schema): Schema
    {
        $fields = fn (): array => [
            Hidden::make('name')->default(fn (): string => 'f'.Str::ulid()),
            TextInput::make('label')->required(),
            Toggle::make('required'),
        ];

        return $schema->components([
            TextInput::make('code')->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('name')->required()->maxLength(255),
            Select::make('workflow')->label('Workflow')->options(AssessmentWorkflow::class)->required(),
            Toggle::make('is_active')->default(true),
            Builder::make('schema')->label('Assessment content fields')->required()->minItems(1)->blocks([
                Builder\Block::make('text')->label('Text')->schema($fields()),
                Builder\Block::make('textarea')->label('Long text')->schema($fields()),
                Builder\Block::make('image')->label('Image')->schema($fields()),
                Builder\Block::make('questions')->label('Multiple-choice questions')->schema([
                    Hidden::make('name')->default(fn (): string => 'f'.Str::ulid()),
                    TextInput::make('label')->required(),
                ]),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->searchable()->sortable(),
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('workflow'),
            IconColumn::make('is_active')->boolean(),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssessmentTypes::route('/'),
            'create' => CreateAssessmentType::route('/create'),
            'edit' => EditAssessmentType::route('/{record}/edit'),
        ];
    }
}
