<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Http\UI\Staff\Resources\AssessmentAttempts;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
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
            // 1. Selection & Briefing Card
            Section::make('Select Assessment')
                ->description('Choose an active assessment below to review its instructions and begin.')
                ->icon('heroicon-o-academic-cap')
                ->schema([
                    Select::make('assessment_id')
                        ->label('Assessment')
                        ->placeholder('Search or choose an assessment...')
                        ->options(fn (): array => Assessment::query()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Set $set, $state): void {
                            $assessment = self::findActiveAssessment($state);

                            $initialAnswers = [];

                            if ($assessment) {
                                foreach ($assessment->schema ?? [] as $field) {
                                    if ($field['type'] !== 'questions') {
                                        continue;
                                    }

                                    foreach ($assessment->content[$field['data']['name']] ?? [] as $block) {
                                        $question = $block['data'];
                                        $correctCount = collect($question['options'] ?? [])
                                            ->filter(fn (array $opt): bool => (bool) ($opt['data']['correct'] ?? false))
                                            ->count();

                                        $initialAnswers[$question['name']] = $correctCount > 1 ? [] : null;
                                    }
                                }
                            }

                            $set('data', $initialAnswers);
                            $set('assessment_fingerprint', $assessment
                                ? app(AssessmentSchemaService::class)->fingerprint([
                                    $assessment->schema,
                                    $assessment->content,
                                    $assessment->passing_mark,
                                    $assessment->workflow->value,
                                    $assessment->badge_id,
                                    $assessment->badge?->validity_months,
                                    $assessment->code,
                                ])
                                : null);
                        }),

                    Hidden::make('assessment_fingerprint'),

                    // Quick Summary Bar once an assessment is picked
                    Group::make(function (Get $get): array {
                        $assessment = self::findActiveAssessment($get('assessment_id'));

                        if (! $assessment) {
                            return [];
                        }

                        $questionCount = collect($assessment->schema ?? [])
                            ->where('type', 'questions')
                            ->sum(fn (array $field): int => count($assessment->content[$field['data']['name']] ?? []));

                        $validityMonths = $assessment->badge?->validity_months;

                        return [
                            TextEntry::make('meta_code')
                                ->label('Code')
                                ->state($assessment->code ?? '—')
                                ->badge()
                                ->color('gray'),

                            TextEntry::make('meta_passing')
                                ->label('Passing Score')
                                ->state(($assessment->passing_mark ?? 0).'%')
                                ->badge()
                                ->color('success'),

                            TextEntry::make('meta_questions')
                                ->label('Total Questions')
                                ->state((string) $questionCount)
                                ->badge()
                                ->color('info'),

                            TextEntry::make('meta_validity')
                                ->label('Certificate Validity')
                                ->state($validityMonths ? $validityMonths.' months' : 'No expiry')
                                ->badge()
                                ->color('warning'),
                        ];
                    })
                        ->columns(['default' => 2, 'sm' => 4])
                        ->visible(fn (Get $get): bool => filled($get('assessment_id'))),
                ])
                ->columnSpanFull(),

            // 2. Reference / Reading Materials
            Section::make('Reference Material')
                ->description('Review the provided material carefully before answering the questions.')
                ->icon('heroicon-o-book-open')
                ->collapsible()
                ->visible(function (Get $get): bool {
                    $assessment = self::findActiveAssessment($get('assessment_id'));
                    if (! $assessment) {
                        return false;
                    }

                    return collect($assessment->schema ?? [])
                        ->contains(fn (array $f): bool => in_array($f['type'], ['image', 'text', 'textarea'], true));
                })
                ->schema(fn (Get $get): array => self::buildMaterialComponents(
                    self::findActiveAssessment($get('assessment_id'))
                ))
                ->columnSpanFull(),

            // 3. Individual Split-Layout Question Cards
            Group::make(fn (Get $get): array => self::buildQuestionCards(
                self::findActiveAssessment($get('assessment_id'))
            ))
                ->visible(fn (Get $get): bool => filled($get('assessment_id')))
                ->columnSpanFull(),
        ]);
    }

    protected static function findActiveAssessment(mixed $id): ?Assessment
    {
        if (blank($id)) {
            return null;
        }

        return Assessment::query()
            ->with('badge')
            ->where('is_active', true)
            ->find($id);
    }

    protected static function buildMaterialComponents(?Assessment $assessment): array
    {
        if (! $assessment) {
            return [];
        }

        $components = [];

        foreach ($assessment->schema ?? [] as $field) {
            $name = $field['data']['name'];
            $label = $field['data']['label'] ?? '';
            $value = $assessment->content[$name] ?? null;

            if ($field['type'] === 'image' && $value) {
                $components[] = MediaEntry::make('content_'.$name)
                    ->label($label)
                    ->kinds(['image'])
                    ->state($value);
            } elseif (in_array($field['type'], ['text', 'textarea'], true) && filled($value)) {
                $components[] = TextEntry::make('content_'.$name)
                    ->label($label)
                    ->state(new HtmlString(nl2br(e((string) $value))))
                    ->prose();
            }
        }

        return $components;
    }

    public static function computeFingerprint(Assessment $assessment): string
    {
        return app(AssessmentSchemaService::class)->fingerprint([
            $assessment->schema,
            $assessment->content,
            $assessment->passing_mark,
            $assessment->workflow->value,
            $assessment->badge_id,
            $assessment->badge?->validity_months,
            $assessment->code,
        ]);
    }

    protected static function buildQuestionCards(?Assessment $assessment): array
    {
        if (! $assessment) {
            return [];
        }

        $cards = [];
        $questionNumber = 1;

        foreach ($assessment->schema ?? [] as $field) {
            if ($field['type'] !== 'questions') {
                continue;
            }

            $blocks = $assessment->content[$field['data']['name']] ?? [];

            foreach ($blocks as $block) {
                $question = $block['data'];
                $options = [];
                $correctCount = 0;

                foreach ($question['options'] as $option) {
                    $optionData = $option['data'];
                    $options[(string) $optionData['key']] = $optionData['value'];
                    $correctCount += (int) (bool) ($optionData['correct'] ?? false);
                }
                $isMultiple = $correctCount > 1;
                // Left Column: Question prompt, optional description, and optional image
                $leftColumn = [
                    TextEntry::make('prompt_'.$question['name'])
                        ->hiddenLabel()
                        ->state(new HtmlString(
                            ''
                                .e($question['label'])
                                .''
                        )),
                ];
                if (filled($question['description'] ?? null)) {
                    $leftColumn[] = TextEntry::make('desc_'.$question['name'])
                        ->hiddenLabel()
                        ->state($question['description'])
                        ->color('gray');
                }
                if (! empty($question['image'])) {
                    $leftColumn[] = MediaEntry::make('image_'.$question['name'])
                        ->hiddenLabel()
                        ->kinds(['image'])
                        ->state($question['image']);
                }
                // Right Column: Answer choices
                $input = $isMultiple
                    ? CheckboxList::make('data.'.$question['name'])
                        ->afterStateHydrated(function (CheckboxList $component, mixed $state): void {
                            if (! is_array($state)) {
                                $component->state([]);
                            }
                        })
                        ->bulkToggleable(false)
                    : Radio::make('data.'.$question['name']);
                $rightColumn = [
                    $input
                        ->label($isMultiple ? 'Select all that apply' : 'Select one answer')
                        ->options($options)
                        ->required(),
                ];
                $cards[] = Section::make("Question {$questionNumber}")
                    ->schema([
                        Group::make($leftColumn)->columnSpan(1),
                        Group::make($rightColumn)->columnSpan(1),
                    ])
                    ->columns(['default' => 1, 'md' => 2])
                    ->compact();
                $questionNumber++;
            }
        }

        return $cards;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('assessment.name')
                    ->label('Assessment')
                    ->weight(FontWeight::Medium)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('score')
                    ->label('Score')
                    ->suffix('%')
                    ->badge()
                    ->color(fn (AssessmentAttempt $record): string => $record->result ? 'success' : 'danger')
                    ->sortable(),
                IconColumn::make('result')
                    ->label('Passed')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle'),
                TextColumn::make('created_at')
                    ->label('Attempted At')
                    ->state(fn (AssessmentAttempt $record): mixed => data_get($record->metadata, 'legacy_result.dteDateCreated') ?? $record->created_at)
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('staff_id', app(CurrentStaff::class)->resolve()->getKey());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssessmentAttempts::route('/'),
            'create' => CreateAssessmentAttempt::route('/create'),
        ];
    }
}
