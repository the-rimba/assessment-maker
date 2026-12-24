<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Team\RelationManagers;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Assessments\AssessmentResource;
use Rimba\AssessmentMaker\Models\Assessment;

class AssessmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'assessments';

    protected static ?string $title = 'Assessments';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('name')->label('Assessment')->searchable()->sortable(),
                TextColumn::make('assessmentType.name')->label('Type'),
                TextColumn::make('passing_mark')->label('Passing mark')->suffix('%'),
                TextColumn::make('badge.name')->label('Badge awarded')->placeholder('None'),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->headerActions([
                Action::make('attachAssessment')
                    ->label('Add assessment')
                    ->icon('heroicon-o-plus')
                    ->schema([
                        Select::make('assessment_id')
                            ->label('Assessment')
                            ->options(fn (): array => Assessment::query()
                                ->whereNull('learning_module_id')
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        Assessment::query()
                            ->whereKey($data['assessment_id'])
                            ->whereNull('learning_module_id')
                            ->update(['learning_module_id' => $this->getOwnerRecord()->getKey()]);
                    }),
            ])
            ->recordActions([
                Action::make('editAssessment')
                    ->label('Edit')
                    ->icon('heroicon-o-pencil-square')
                    ->url(fn (Assessment $record): string => AssessmentResource::getUrl('edit', ['record' => $record])),
                Action::make('detachAssessment')
                    ->label('Remove')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(fn (Assessment $record) => $record->update(['learning_module_id' => null])),
            ])
            ->defaultSort('name');
    }
}
