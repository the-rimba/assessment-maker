<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Staff\Resources\AssessmentAttempts;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Rimba\AssessmentMaker\Http\UI\Staff\Resources\AssessmentAttempts\Pages\CreateAssessmentAttempt;
use Rimba\AssessmentMaker\Http\UI\Staff\Resources\AssessmentAttempts\Pages\ListAssessmentAttempts;
use Rimba\AssessmentMaker\Models\Assessment;
use Rimba\AssessmentMaker\Models\AssessmentAttempt;
use Rimba\AssessmentMaker\Services\AssessmentSchemaService;
use Rimba\AssessmentMaker\Support\CurrentStaff;
use Rimba\MediaLibrary\Filament\Infolists\MediaEntry;

class AssessmentAttemptResource extends Resource
{
    protected static ?string $model = AssessmentAttempt::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Learning';

    protected static string|\BackedEnum|null $navigationIcon = 'bites-lms-attempt';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('assessment_id')->label('Assessment')
                ->options(fn (): array => Assessment::query()->where('is_active', true)->whereNotNull('validity_months')->orderBy('name')->pluck('name', 'id')->all())
                ->required()->live()->afterStateUpdated(function (Set $set, $state): void {
                    $assessment = Assessment::query()->where('is_active', true)->find($state);
                    $set('data', []);
                    $set('assessment_fingerprint', $assessment ? app(AssessmentSchemaService::class)->fingerprint([
                        $assessment->schema, $assessment->content, $assessment->passing_mark, $assessment->workflow->value, $assessment->validity_months, $assessment->code,
                    ]) : null);
                }),
            Hidden::make('assessment_fingerprint'),
            Section::make('Assessment')->schema(function (Get $get): array {
                $assessment = Assessment::query()->where('is_active', true)->whereNotNull('validity_months')->find($get('assessment_id'));
                if (! $assessment) {
                    return [];
                }
                $fields = [];
                foreach ($assessment->schema as $field) {
                    $name = $field['data']['name'];
                    $value = $assessment->content[$name] ?? null;
                    if ($field['type'] === 'image' && $value) {
                        $fields[] = MediaEntry::make('content_'.$name)->label($field['data']['label'])->kinds(['image'])->state($value);
                    } elseif (in_array($field['type'], ['text', 'textarea'], true) && $value !== null) {
                        $fields[] = TextEntry::make('content_'.$name)->label($field['data']['label'])->state($value);
                    } elseif ($field['type'] === 'questions') {
                        foreach ($value as $block) {
                            $question = $block['data'];
                            if (! empty($question['image'])) {
                                $fields[] = MediaEntry::make('image_'.$question['name'])->hiddenLabel()->kinds(['image'])->state($question['image']);
                            }
                            $options = [];
                            $correctCount = 0;
                            foreach ($question['options'] as $option) {
                                $optionData = $option['data'];
                                $options[$optionData['key']] = $optionData['value'];
                                $correctCount += (int) (bool) ($optionData['correct'] ?? false);
                            }
                            $input = $correctCount > 1
                                ? CheckboxList::make('data.'.$question['name'])
                                : Radio::make('data.'.$question['name']);
                            $fields[] = $input->label($question['label'])->helperText($question['description'] ?? null)->options($options)->required();
                        }
                    }
                }

                return $fields;
            })->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('assessment.name')->label('Assessment')->searchable(),
            TextColumn::make('score')->suffix('%')->sortable(),
            IconColumn::make('result')->label('Passed')->boolean(),
            TextColumn::make('created_at')->dateTime()->sortable(),
        ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('staff_id', app(CurrentStaff::class)->resolve()->getKey());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssessmentAttempts::route('/'),
            'create' => CreateAssessmentAttempt::route('/create'),
        ];
    }
}
