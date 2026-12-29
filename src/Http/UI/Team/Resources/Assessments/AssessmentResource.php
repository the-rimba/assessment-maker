<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Team\Resources\Assessments;

use Filament\Actions\EditAction;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Assessments\Pages\CreateAssessment;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Assessments\Pages\EditAssessment;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Assessments\Pages\ListAssessments;
use Rimba\AssessmentMaker\Models\Assessment;
use Rimba\AssessmentMaker\Models\AssessmentType;
use Rimba\AssessmentMaker\Models\Badge;
use Rimba\AssessmentMaker\Services\AssessmentSchemaService;
use Rimba\MediaLibrary\Filament\Forms\MediaPicker;

class AssessmentResource extends Resource
{
    protected static ?string $model = Assessment::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Knowledge';

    protected static string|\BackedEnum|null $navigationIcon = 'bites-lms-attempt';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            // 1. Setup & Configuration Card
            Section::make('Assessment Setup')
                ->description('Configure the assessment identity, passing criteria, and reward badge.')
                ->icon('heroicon-o-academic-cap')
                ->schema([
                    Select::make('assessment_type_id')
                        ->label('Assessment type')
                        ->placeholder('Search or choose a template type...')
                        ->options(fn (?Assessment $record): array => AssessmentType::query()
                            ->where('is_active', true)
                            ->when($record, fn ($query) => $query->orWhereKey($record->assessment_type_id))
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required()
                        ->live()
                        ->disabledOn('edit')
                        ->afterStateUpdated(function (Set $set, $state): void {
                            $type = self::findAssessmentType($state);
                            $set('content', []);
                            $set('template_fingerprint', $type
                                ? app(AssessmentSchemaService::class)->fingerprint([$type->schema, $type->workflow->value])
                                : null);
                        }),

                    Hidden::make('template_fingerprint'),

                    Select::make('learning_module_id')
                        ->label('Learning module')
                        ->placeholder('Optional linked module...')
                        ->relationship('learningModule', 'name')
                        ->searchable()
                        ->preload()
                        ->exists(table: 'kn_learning_modules', column: 'id'),

                    TextInput::make('code')
                        ->label('Code')
                        ->placeholder('e.g. ASM-SAFE-01')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->disabledOn('edit'),

                    TextInput::make('name')
                        ->label('Assessment name')
                        ->placeholder('Enter assessment title...')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('passing_mark')
                        ->label('Passing score')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->default(80)
                        ->required()
                        ->suffix('%'),

                    Select::make('badge_id')
                        ->label('Badge awarded on passing')
                        ->placeholder('No badge awarded')
                        ->options(fn (): array => Badge::query()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->preload(),

                    Toggle::make('is_active')
                        ->label('Active & available to staff')
                        ->default(true)
                        ->columnSpanFull(),

                    // Quick Summary Bar once a template type is selected
                    Group::make(function (Get $get, ?Assessment $record): array {
                        $type = $record?->assessmentType ?? self::findAssessmentType($get('assessment_type_id'));
                        $fields = $record?->schema ?? $type?->schema ?? [];

                        if (! $type && empty($fields)) {
                            return [];
                        }

                        $materialCount = collect($fields)
                            ->filter(fn (array $f): bool => in_array($f['type'], ['image', 'text', 'textarea'], true))
                            ->count();

                        $hasQuestions = collect($fields)
                            ->contains(fn (array $f): bool => $f['type'] === 'questions');

                        $badgeId = $get('badge_id') ?? $record?->badge_id;
                        $badge = $badgeId ? Badge::find($badgeId) : null;

                        return [
                            TextEntry::make('meta_workflow')
                                ->label('Workflow')
                                ->state($type?->workflow?->name ?? 'Standard')
                                ->badge()
                                ->color('gray'),
                            TextEntry::make('meta_materials')
                                ->label('Reference Sections')
                                ->state((string) $materialCount)
                                ->badge()
                                ->color('info'),
                            TextEntry::make('meta_questions')
                                ->label('Question Bank')
                                ->state($hasQuestions ? 'Enabled' : 'None')
                                ->badge()
                                ->color($hasQuestions ? 'success' : 'gray'),
                            TextEntry::make('meta_validity')
                                ->label('Badge Validity')
                                ->state($badge?->validity_months ? $badge->validity_months.' months' : 'No expiry')
                                ->badge()
                                ->color('warning'),
                        ];
                    })
                        ->columns(['default' => 2, 'sm' => 4])
                        ->columnSpanFull()
                        ->visible(fn (Get $get, ?Assessment $record): bool => filled($get('assessment_type_id')) || $record !== null),
                ])
                ->columns(['default' => 1, 'md' => 2])
                ->columnSpanFull(),

            // 2. Reference / Reading Materials Section
            Section::make('Reference Material')
                ->description('Provide reading text, instructions, or diagrams staff will review before answering.')
                ->icon('heroicon-o-book-open')
                ->collapsible()
                ->visible(function (Get $get, ?Assessment $record): bool {
                    $fields = self::resolveSchemaFields($get, $record);

                    return collect($fields)->contains(
                        fn (array $f): bool => in_array($f['type'], ['image', 'text', 'textarea'], true)
                    );
                })
                ->schema(fn (Get $get, ?Assessment $record): array => self::buildMaterialFields(
                    self::resolveSchemaFields($get, $record)
                ))
                ->columnSpanFull(),

            // 3. Questions Section
            Section::make('Assessment Questions')
                ->description('Build the questions and mark one or more correct answers per item.')
                ->icon('heroicon-o-clipboard-document-check')
                ->visible(function (Get $get, ?Assessment $record): bool {
                    $fields = self::resolveSchemaFields($get, $record);

                    return collect($fields)->contains(fn (array $f): bool => $f['type'] === 'questions');
                })
                ->schema(fn (Get $get, ?Assessment $record): array => self::buildQuestionFields(
                    self::resolveSchemaFields($get, $record)
                ))
                ->columnSpanFull(),
        ]);
    }

    protected static function findAssessmentType(mixed $id): ?AssessmentType
    {
        if (blank($id)) {
            return null;
        }

        return AssessmentType::query()->find($id);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function resolveSchemaFields(Get $get, ?Assessment $record): array
    {
        if ($record?->schema) {
            return $record->schema;
        }

        return self::findAssessmentType($get('assessment_type_id'))?->schema ?? [];
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<int, Component>
     */
    protected static function buildMaterialFields(array $fields): array
    {
        $components = [];
        foreach ($fields as $field) {
            if (! in_array($field['type'], ['image', 'text', 'textarea'], true)) {
                continue;
            }
            $data = $field['data'];
            $name = 'content.'.$data['name'];
            $required = (bool) ($data['required'] ?? false);
            $component = match ($field['type']) {
                'text' => TextInput::make($name),
                'textarea' => Textarea::make($name)->rows(5),
                'image' => MediaPicker::make($name)->kinds(['image']),
            };
            $components[] = $component
                ->label($data['label'])
                ->required($required);
        }

        return $components;
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<int, Component>
     */
    protected static function buildQuestionFields(array $fields): array
    {
        $components = [];
        foreach ($fields as $field) {
            if ($field['type'] !== 'questions') {
                continue;
            }
            $data = $field['data'];
            $name = 'content.'.$data['name'];
            $components[] = self::questionsBuilder($name)
                ->label($data['label'] ?? 'Questions')
                ->required();
        }

        return $components;
    }

    private static function questionsBuilder(string $name): Builder
    {
        return Builder::make($name)
            ->addActionLabel('Add Question')
            ->collapsible()
            ->cloneable()
            ->minItems(1)
            ->blocks([
                Builder\Block::make('quiz')
                    ->label(fn (?array $state): string => filled($state['label'] ?? null)
                        ? Str::limit($state['label'], 70)
                        : 'Question')
                    ->icon('heroicon-o-question-mark-circle')
                    ->schema([
                        Group::make([
                            Hidden::make('name')
                                ->default(fn (): string => 'q'.Str::ulid()),
                            TextInput::make('label')
                                ->label('Question prompt')
                                ->placeholder('Enter the question...')
                                ->live(onBlur: true)
                                ->required(),
                            Textarea::make('description')
                                ->label('Additional context / hint')
                                ->placeholder('Optional clarification shown beneath the question...')
                                ->rows(2),
                            MediaPicker::make('image')
                                ->label('Reference image')
                                ->kinds(['image']),
                        ])->columnSpan(1),
                        Group::make([
                            Builder::make('options')
                                ->label('Answer choices')
                                ->addActionLabel('Add Option')
                                ->required()
                                ->minItems(2)
                                ->blocks([
                                    Builder\Block::make('option')
                                        ->label('Choice')
                                        ->schema([
                                            Hidden::make('key')
                                                ->default(fn (): string => 'a'.Str::ulid()),
                                            TextInput::make('value')
                                                ->label('Answer text')
                                                ->placeholder('Enter answer option...')
                                                ->required()
                                                ->columnSpan(['default' => 1, 'sm' => 3]),
                                            Toggle::make('correct')
                                                ->label('Correct')
                                                ->inline(false)
                                                ->columnSpan(['default' => 1, 'sm' => 1]),
                                        ])
                                        ->columns(['default' => 1, 'sm' => 4]),
                                ]),
                        ])->columnSpan(1),
                    ])
                    ->columns(['default' => 1, 'md' => 2]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Code')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Assessment')
                    ->weight(FontWeight::Medium)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('learningModule.name')
                    ->label('Learning Module')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('assessmentType.name')
                    ->label('Type')
                    ->badge()
                    ->color('info'),
                TextColumn::make('passing_mark')
                    ->label('Passing Score')
                    ->suffix('%')
                    ->badge()
                    ->color('success')
                    ->sortable(),
                TextColumn::make('badge.name')
                    ->label('Badge Awarded')
                    ->badge()
                    ->color('warning')
                    ->placeholder('None'),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle'),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssessments::route('/'),
            'create' => CreateAssessment::route('/create'),
            'edit' => EditAssessment::route('/{record}/edit'),
        ];
    }
}
