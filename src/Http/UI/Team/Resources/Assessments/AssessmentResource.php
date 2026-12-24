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
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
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
            Select::make('assessment_type_id')->label('Assessment type')
                ->options(fn (?Assessment $record): array => AssessmentType::query()->where('is_active', true)
                    ->when($record, fn ($query) => $query->orWhereKey($record->assessment_type_id))
                    ->orderBy('name')->pluck('name', 'id')->all())
                ->required()->live()->disabledOn('edit')
                ->afterStateUpdated(function (Set $set, $state): void {
                    $type = AssessmentType::query()->where('is_active', true)->find($state);
                    $set('content', []);
                    $set('template_fingerprint', $type ? app(AssessmentSchemaService::class)->fingerprint([$type->schema, $type->workflow->value]) : null);
                }),
            Hidden::make('template_fingerprint'),
            Select::make('learning_module_id')->label('Learning module')
                ->relationship('learningModule', 'name')->searchable()->preload()
                ->exists(table: 'kn_learning_modules', column: 'id'),
            TextInput::make('code')->required()->maxLength(255)->unique(ignoreRecord: true)->disabledOn('edit'),
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('passing_mark')->numeric()->minValue(0)->maxValue(100)->required()->suffix('%'),
            Select::make('badge_id')->label('Badge awarded on passing')->options(fn (): array => Badge::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())->searchable()->preload(),
            Toggle::make('is_active')->default(true),
            Section::make('Content')->schema(function (Get $get, ?Assessment $record): array {
                $type = $record ? null : AssessmentType::query()->where('is_active', true)->find($get('assessment_type_id'));
                $fields = $record?->schema ?? $type?->schema ?? [];

                return array_map(function (array $field) {
                    $data = $field['data'];
                    $name = 'content.'.$data['name'];
                    $component = match ($field['type']) {
                        'text' => TextInput::make($name),
                        'textarea' => Textarea::make($name),
                        'image' => MediaPicker::make($name)->kinds(['image']),
                        'questions' => self::questionsBuilder($name),
                    };

                    return $component->label($data['label'])->required($field['type'] === 'questions' || (bool) ($data['required'] ?? false));
                }, $fields);
            })->columnSpanFull(),
        ]);
    }

    private static function questionsBuilder(string $name): Builder
    {
        return Builder::make($name)->minItems(1)->blocks([
            Builder\Block::make('quiz')->label('Question')->schema([
                Hidden::make('name')->default(fn (): string => 'q'.Str::ulid()),
                TextInput::make('label')->label('Question')->required(),
                Textarea::make('description'),
                MediaPicker::make('image')->kinds(['image']),
                Builder::make('options')->required()->minItems(2)->blocks([
                    Builder\Block::make('option')->schema([
                        Hidden::make('key')->default(fn (): string => 'a'.Str::ulid()),
                        TextInput::make('value')->label('Answer')->required(),
                        Toggle::make('correct'),
                    ]),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->searchable()->sortable(),
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('learning_module.name')->searchable()->sortable(),
            TextColumn::make('assessmentType.name')->label('Type'),
            TextColumn::make('passing_mark')->suffix('%')->sortable(),
            TextColumn::make('badge.name')->label('Badge awarded')->placeholder('None'),
            IconColumn::make('is_active')->boolean(),
        ])->recordActions([EditAction::make()]);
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
