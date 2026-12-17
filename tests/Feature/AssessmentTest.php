<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Tests\Feature;

use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Auth\GenericUser;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Livewire;
use Rimba\AssessmentMaker\AssessmentMakerPlugin;
use Rimba\AssessmentMaker\Enums\AssessmentWorkflow;
use Rimba\AssessmentMaker\Http\UI\Staff\Resources\AssessmentAttempts\AssessmentAttemptResource;
use Rimba\AssessmentMaker\Http\UI\Staff\Resources\AssessmentAttempts\Pages\CreateAssessmentAttempt;
use Rimba\AssessmentMaker\Http\UI\Staff\Resources\StaffBadges\StaffBadgeResource;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Assessments\AssessmentResource;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Assessments\Pages\CreateAssessment;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Assessments\Pages\EditAssessment;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\AssessmentTypes\AssessmentTypeResource;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\AssessmentTypes\Pages\CreateAssessmentType;
use Rimba\AssessmentMaker\Http\UI\Team\Resources\Badges\BadgeResource;
use Rimba\AssessmentMaker\Models\Assessment;
use Rimba\AssessmentMaker\Models\AssessmentAttempt;
use Rimba\AssessmentMaker\Models\AssessmentType;
use Rimba\AssessmentMaker\Models\Badge;
use Rimba\AssessmentMaker\Models\StaffBadge;
use Rimba\AssessmentMaker\Services\AssessmentSchemaService;
use Rimba\AssessmentMaker\Services\BadgeAwardService;
use Rimba\AssessmentMaker\Support\CurrentStaff;
use Rimba\AssessmentMaker\Tests\TestCase;
use Rimba\AssessmentMaker\Tests\TestStaff;
use Rimba\MediaLibrary\Models\Media;
use Rimba\People\Models\Staff;

class AssessmentTest extends TestCase
{
    public function test_resources_are_registered_only_in_their_respective_panels(): void
    {
        $staffResources = Filament::getPanel('staff')->getResources();
        $teamResources = Filament::getPanel('team')->getResources();
        self::assertContains(AssessmentAttemptResource::class, $staffResources);
        self::assertContains(StaffBadgeResource::class, $staffResources);
        self::assertNotContains(AssessmentResource::class, $staffResources);
        self::assertNotContains(AssessmentTypeResource::class, $staffResources);
        self::assertContains(AssessmentResource::class, $teamResources);
        self::assertContains(BadgeResource::class, $teamResources);
        self::assertContains(AssessmentTypeResource::class, $teamResources);
        self::assertNotContains(AssessmentAttemptResource::class, $teamResources);
        self::assertNotContains(StaffBadgeResource::class, $teamResources);
        $other = Panel::make()->id('admin');
        AssessmentMakerPlugin::make()->register($other);
        self::assertSame([], $other->getResources());
    }

    public function test_staff_only_sees_their_own_attempts_and_cannot_forge_the_subject(): void
    {
        $type = AssessmentType::create(['code' => 'T', 'name' => 'Type', 'schema' => $this->template(), 'is_active' => true]);
        $assessment = Assessment::create([
            'assessment_type_id' => $type->id, 'code' => 'A', 'name' => 'Assessment',
            'passing_mark' => 75, 'validity_months' => 12, 'is_active' => true, 'schema' => $this->template(), 'content' => $this->content(),
        ]);
        $other = TestStaff::query()->create(['user_id' => 102, 'name' => 'Other staff']);
        $common = [
            'assessment_id' => $assessment->id, 'participant' => 'Name',
            'data' => ['q1' => 'a', 'q2' => ['a', 'b']], 'schema' => $this->template(),
            'content' => $this->content(), 'passing_mark' => 75, 'validity_months' => 12, 'score' => 100, 'result' => true,
        ];
        $own = AssessmentAttempt::create([...$common, 'staff_id' => 1]);
        $otherAttempt = AssessmentAttempt::create([...$common, 'staff_id' => $other->getKey()]);
        AssessmentAttempt::create($common);
        $this->useStaffPanel();
        self::assertSame([$own->getKey()], AssessmentAttemptResource::getEloquentQuery()->pluck('id')->all());
        $prepared = (new TestCreateAssessmentAttempt)->prepare([
            'assessment_id' => $assessment->id, 'staff_id' => $other->getKey(), 'participant' => 'Forged',
            'data' => ['q1' => 'a', 'q2' => ['a', 'b']],
            'assessment_fingerprint' => app(AssessmentSchemaService::class)->fingerprint([
                $assessment->schema, $assessment->content, $assessment->passing_mark, $assessment->workflow->value, $assessment->badge_id, $assessment->badge?->validity_months, $assessment->code,
            ]),
        ]);
        self::assertSame(1, $prepared['staff_id']);
        self::assertSame('Example staff', $prepared['participant']);
        $this->actingAs(new GenericUser(['id' => 102]));
        self::assertSame([$otherAttempt->getKey()], AssessmentAttemptResource::getEloquentQuery()->pluck('id')->all());
    }

    public function test_staff_attempt_execution_rejects_missing_or_ambiguous_staff(): void
    {
        $this->useStaffPanel();
        $this->actingAs(new GenericUser(['id' => 999]));
        Livewire::test(CreateAssessmentAttempt::class)->assertForbidden();
        $this->actingAs(new GenericUser(['id' => 101]));
        TestStaff::query()->create(['user_id' => 101, 'name' => 'Duplicate']);
        Livewire::test(CreateAssessmentAttempt::class)->assertForbidden();
    }

    public function test_default_rimba_staff_model_resolves_the_authenticated_user(): void
    {
        config()->set('assessment-maker.models.staff', Staff::class);
        $this->useStaffPanel();
        $staff = app(CurrentStaff::class)->resolve();
        self::assertInstanceOf(Staff::class, $staff);
        self::assertSame(1, $staff->getKey());
    }

    public function test_staff_migration_preserves_existing_attempts(): void
    {
        $type = AssessmentType::create(['code' => 'T', 'name' => 'Type', 'schema' => $this->template(), 'is_active' => true]);
        $assessment = Assessment::create([
            'assessment_type_id' => $type->id, 'code' => 'A', 'name' => 'Assessment',
            'passing_mark' => 75, 'validity_months' => 12, 'is_active' => true, 'schema' => $this->template(), 'content' => $this->content(),
        ]);
        $attempt = AssessmentAttempt::create([
            'assessment_id' => $assessment->id, 'participant' => 'Legacy',
            'data' => ['q1' => 'a', 'q2' => ['a', 'b']], 'schema' => $this->template(),
            'content' => $this->content(), 'passing_mark' => 75, 'validity_months' => 12, 'score' => 100, 'result' => true,
        ]);
        $migration = require dirname(__DIR__, 2).'/database/migrations/2026_01_01_000001_add_staff_id_to_assessment_attempts.php';
        $migration->down();
        self::assertFalse(Schema::hasColumn('assessment_maker_assessment_attempts', 'staff_id'));
        $migration->up();
        self::assertNull($attempt->fresh()->staff_id);
        self::assertSame('Legacy', $attempt->fresh()->participant);
    }

    public function test_legacy_metadata_can_be_saved_on_each_model(): void
    {
        $type = AssessmentType::create([
            'code' => 'T', 'name' => 'Type', 'schema' => $this->template(),
            'metadata' => ['legacy' => ['id' => 12, 'source' => 'types']],
        ]);
        $assessment = Assessment::create([
            'assessment_type_id' => $type->id, 'code' => 'A', 'name' => 'Assessment',
            'passing_mark' => 75, 'validity_months' => 12, 'schema' => $this->template(), 'content' => $this->content(),
            'metadata' => ['legacy' => ['id' => 34, 'source' => 'assessments']],
        ]);
        $attempt = AssessmentAttempt::create([
            'assessment_id' => $assessment->id, 'participant' => 'Legacy', 'data' => [],
            'schema' => $this->template(), 'content' => $this->content(), 'passing_mark' => 75,
            'score' => 50, 'result' => false, 'metadata' => ['legacy' => ['id' => 56, 'source' => 'attempts']],
        ]);
        self::assertSame(['legacy' => ['id' => 12, 'source' => 'types']], $type->fresh()->metadata);
        self::assertSame(['legacy' => ['id' => 34, 'source' => 'assessments']], $assessment->fresh()->metadata);
        self::assertSame(['legacy' => ['id' => 56, 'source' => 'attempts']], $attempt->fresh()->metadata);
    }

    public function test_metadata_migration_preserves_existing_values_and_adds_missing_columns(): void
    {
        $type = AssessmentType::create([
            'code' => 'T', 'name' => 'Type', 'schema' => $this->template(), 'metadata' => ['old' => 123],
        ]);
        $assessment = Assessment::create([
            'assessment_type_id' => $type->id, 'code' => 'A', 'name' => 'Assessment',
            'passing_mark' => 75, 'validity_months' => 12, 'schema' => $this->template(), 'content' => $this->content(),
        ]);
        $attempt = AssessmentAttempt::create([
            'assessment_id' => $assessment->id, 'participant' => 'Legacy', 'data' => [],
            'schema' => $this->template(), 'content' => $this->content(), 'passing_mark' => 75,
            'score' => 50, 'result' => false,
        ]);
        Schema::table('assessment_maker_assessment_types', fn (Blueprint $table) => $table->json('metadata')->nullable(false)->change());
        Schema::table('assessment_maker_assessments', fn (Blueprint $table) => $table->dropColumn('metadata'));
        Schema::table('assessment_maker_assessment_attempts', fn (Blueprint $table) => $table->dropColumn('metadata'));
        $migration = require dirname(__DIR__, 2).'/database/migrations/2026_01_01_000003_add_assessment_metadata.php';
        $migration->up();
        $migration->down();
        self::assertSame(['old' => 123], $type->fresh()->metadata);
        $type->update(['metadata' => null]);
        self::assertNull($type->fresh()->metadata);
        self::assertNull($assessment->fresh()->metadata);
        self::assertSame([], $attempt->fresh()->metadata);
        self::assertSame('Legacy', $attempt->fresh()->participant);
    }

    public function test_authoring_and_executing_through_filament(): void
    {
        Livewire::test(CreateAssessmentType::class)
            ->set('data.code', 'TYPE')->set('data.name', 'Type')
            ->set('data.workflow', AssessmentWorkflow::TheoryTest->value)
            ->set('data.schema', [
                'first' => $this->template()[0],
                'second' => $this->template()[1],
            ])
            ->call('create')->assertHasNoErrors();
        $type = AssessmentType::query()->where('code', 'TYPE')->firstOrFail();
        $definition = Badge::create(['code' => 'ASSESSMENT', 'name' => 'Assessment badge', 'validity_months' => 12, 'is_active' => true]);
        Livewire::test(CreateAssessment::class)
            ->set('data.assessment_type_id', $type->id)
            ->set('data.code', 'ASSESSMENT')->set('data.name', 'Assessment')->set('data.passing_mark', 75)->set('data.badge_id', $definition->id)
            ->set('data.content', $this->content())
            ->call('create')->assertHasNoErrors();
        $assessment = Assessment::query()->where('code', 'ASSESSMENT')->firstOrFail();
        $this->useStaffPanel();
        Livewire::test(CreateAssessmentAttempt::class)
            ->set('data.assessment_id', $assessment->id)
            ->assertSee('Read this first')->assertSee('First question')
            ->set('data.data.q1', 'a')->set('data.data.q2', ['a', 'b'])
            ->call('create')->assertHasNoErrors();
        $attempt = AssessmentAttempt::query()->firstOrFail();
        self::assertTrue($attempt->result);
        self::assertSame('Example staff', $attempt->participant);
        self::assertSame(1, $attempt->staff_id);
        self::assertSame([], $attempt->metadata);
        self::assertSame(12, $attempt->validity_months);
        $badge = StaffBadge::query()->sole();
        self::assertSame($definition->id, $badge->badge_id);
        self::assertSame($attempt->getKey(), $badge->assessment_attempt_id);
        self::assertSame(1, $badge->staff_id);
        self::assertSame($badge->issued_at->addMonthsNoOverflow(12)->timestamp, $badge->expires_at->timestamp);
    }

    private function template(): array
    {
        return [
            ['type' => 'text', 'data' => ['name' => 'intro', 'label' => 'Intro', 'required' => true]],
            ['type' => 'questions', 'data' => ['name' => 'questions', 'label' => 'Questions']],
        ];
    }

    private function content(): array
    {
        return [
            'intro' => 'Read this first',
            'questions' => [
                ['type' => 'quiz', 'data' => [
                    'name' => 'q1',
                    'label' => 'First question',
                    'options' => [
                        ['type' => 'option', 'data' => ['key' => 'a', 'value' => 'A', 'correct' => true]],
                        ['type' => 'option', 'data' => ['key' => 'b', 'value' => 'B', 'correct' => false]],
                    ],
                ]],
                ['type' => 'quiz', 'data' => [
                    'name' => 'q2',
                    'label' => 'Second question',
                    'options' => [
                        ['type' => 'option', 'data' => ['key' => 'a', 'value' => 'A', 'correct' => true]],
                        ['type' => 'option', 'data' => ['key' => 'b', 'value' => 'B', 'correct' => true]],
                        ['type' => 'option', 'data' => ['key' => 'c', 'value' => 'C', 'correct' => false]],
                    ],
                ]],
            ],
        ];
    }

    public function test_creation_and_attempt_keep_snapshots_when_type_and_assessment_change(): void
    {
        $type = AssessmentType::create(['code' => 'QUIZ', 'name' => 'Quiz', 'schema' => $this->template(), 'is_active' => true]);
        $data = (new TestCreateAssessment)->prepare([
            'assessment_type_id' => $type->id, 'code' => 'A1', 'name' => 'Assessment',
            'passing_mark' => 75, 'validity_months' => 12, 'is_active' => true, 'content' => $this->content(),
            'template_fingerprint' => app(AssessmentSchemaService::class)->fingerprint([$type->schema, $type->workflow->value]),
        ]);
        $assessment = Assessment::create($data);
        $changedTemplate = $this->template();
        $changedTemplate[0]['data']['label'] = 'Changed';
        $type->update(['schema' => $changedTemplate]);
        self::assertSame($this->template(), $assessment->fresh()->schema);
        $data = (new TestCreateAssessmentAttempt)->prepare([
            'assessment_id' => $assessment->id, 'participant' => 'operator', 'data' => ['q1' => 'a', 'q2' => ['b', 'a']],
            'assessment_fingerprint' => app(AssessmentSchemaService::class)->fingerprint([
                $assessment->schema, $assessment->content, $assessment->passing_mark, $assessment->workflow->value, $assessment->badge_id, $assessment->badge?->validity_months, $assessment->code,
            ]),
        ]);
        $attempt = AssessmentAttempt::create($data);
        $assessment->update(['content' => array_merge($this->content(), ['intro' => 'Changed']), 'passing_mark' => 100]);
        self::assertSame($this->template(), $attempt->fresh()->schema);
        self::assertSame($this->content(), $attempt->fresh()->content);
        self::assertSame('75.00', $attempt->fresh()->passing_mark);
        self::assertSame('100.00', $attempt->fresh()->score);
        self::assertTrue($attempt->fresh()->result);
    }

    public function test_theory_and_gage_workflows_are_snapshotted_and_scored(): void
    {
        foreach ([AssessmentWorkflow::TheoryTest, AssessmentWorkflow::GageRR] as $workflow) {
            $type = AssessmentType::create([
                'code' => $workflow->value, 'name' => $workflow->value, 'workflow' => $workflow,
                'schema' => $this->template(), 'is_active' => true,
            ]);
            $data = (new TestCreateAssessment)->prepare([
                'assessment_type_id' => $type->id, 'code' => $workflow->value, 'name' => 'Assessment',
                'passing_mark' => 75, 'validity_months' => 12, 'is_active' => true, 'content' => $this->content(),
                'template_fingerprint' => app(AssessmentSchemaService::class)->fingerprint([$type->schema, $type->workflow->value]),
            ]);
            $assessment = Assessment::create($data);
            $type->update(['workflow' => AssessmentWorkflow::LegacyMultipleChoice]);
            self::assertSame($workflow, $assessment->fresh()->workflow);
            $data = (new TestCreateAssessmentAttempt)->prepare([
                'assessment_id' => $assessment->id, 'data' => ['q1' => 'a', 'q2' => ['a']],
                'assessment_fingerprint' => app(AssessmentSchemaService::class)->fingerprint([
                    $assessment->schema, $assessment->content, $assessment->passing_mark, $assessment->workflow->value, $assessment->badge_id, $assessment->badge?->validity_months, $assessment->code,
                ]),
            ]);
            $attempt = AssessmentAttempt::create($data);
            $assessment->update(['workflow' => AssessmentWorkflow::LegacyMultipleChoice]);
            self::assertSame($workflow, $attempt->fresh()->workflow);
            self::assertSame('50.00', $attempt->score);
            self::assertFalse($attempt->result);
            self::assertSame(1, $attempt->staff_id);
        }
    }

    public function test_optional_learning_module_is_linked_and_cleared_on_deletion(): void
    {
        $id = (string) Str::uuid();
        DB::table('kn_learning_modules')->insert(['id' => $id, 'code' => 'MODULE', 'name' => 'Module']);
        $type = AssessmentType::create(['code' => 'T', 'name' => 'Type', 'schema' => $this->template()]);
        $assessment = Assessment::create([
            'assessment_type_id' => $type->id, 'learning_module_id' => $id, 'code' => 'A', 'name' => 'Assessment',
            'passing_mark' => 75, 'validity_months' => 12, 'schema' => $this->template(), 'content' => $this->content(),
        ]);
        self::assertSame($id, $assessment->learningModule->getKey());
        DB::table('kn_learning_modules')->where('id', $id)->delete();
        self::assertNull($assessment->fresh()->learning_module_id);
        $this->expectException(QueryException::class);
        $assessment->update(['learning_module_id' => (string) Str::uuid()]);
    }

    public function test_assessment_authoring_rejects_an_unknown_learning_module(): void
    {
        $type = AssessmentType::create([
            'code' => 'T', 'name' => 'Theory', 'workflow' => AssessmentWorkflow::TheoryTest,
            'schema' => $this->template(), 'is_active' => true,
        ]);
        Livewire::test(CreateAssessment::class)
            ->set('data.assessment_type_id', $type->id)
            ->set('data.learning_module_id', (string) Str::uuid())
            ->set('data.code', 'A')->set('data.name', 'Assessment')->set('data.passing_mark', 75)->set('data.badge_id', null)
            ->set('data.content', $this->content())
            ->call('create')->assertHasErrors(['data.learning_module_id']);
        self::assertSame(0, Assessment::query()->count());
    }

    public function test_changed_workflow_is_not_silently_submitted(): void
    {
        $type = AssessmentType::create([
            'code' => 'T', 'name' => 'Theory', 'workflow' => AssessmentWorkflow::TheoryTest,
            'schema' => $this->template(), 'is_active' => true,
        ]);
        $page = Livewire::test(CreateAssessment::class)
            ->set('data.assessment_type_id', $type->id)
            ->set('data.code', 'A')->set('data.name', 'Assessment')->set('data.passing_mark', 75)->set('data.badge_id', null)
            ->set('data.content', $this->content());
        $type->update(['workflow' => AssessmentWorkflow::GageRR]);
        $page->call('create')->assertHasErrors(['data.assessment_type_id']);
        self::assertSame(0, Assessment::query()->count());
    }

    public function test_workflow_migration_preserves_existing_assessments_and_attempts(): void
    {
        $type = AssessmentType::create(['code' => 'T', 'name' => 'Type', 'schema' => $this->template()]);
        $assessment = Assessment::create([
            'assessment_type_id' => $type->id, 'code' => 'A', 'name' => 'Assessment',
            'passing_mark' => 75, 'validity_months' => 12, 'schema' => $this->template(), 'content' => $this->content(),
        ]);
        $attempt = AssessmentAttempt::create([
            'assessment_id' => $assessment->id, 'participant' => 'Legacy', 'data' => ['q1' => 'a'],
            'schema' => $this->template(), 'content' => $this->content(), 'passing_mark' => 75, 'validity_months' => 12, 'score' => 50, 'result' => false,
        ]);
        $migration = require dirname(__DIR__, 2).'/database/migrations/2026_01_01_000002_add_workflows_and_learning_modules.php';
        $migration->down();
        $migration->up();
        self::assertSame(AssessmentWorkflow::LegacyMultipleChoice, $type->fresh()->workflow);
        self::assertSame(AssessmentWorkflow::LegacyMultipleChoice, $assessment->fresh()->workflow);
        self::assertNull($assessment->fresh()->learning_module_id);
        self::assertSame(AssessmentWorkflow::LegacyMultipleChoice, $attempt->fresh()->workflow);
        self::assertSame('50.00', $attempt->fresh()->score);
    }

    public function test_score_counts_exact_answers_and_rejects_missing_or_unknown_answers(): void
    {
        $service = new AssessmentSchemaService;
        $result = $service->score($this->template(), $this->content(), ['q1' => 'a', 'q2' => ['a']]);
        self::assertSame(1, $result['total']);
        self::assertSame(2, $result['max']);
        $this->expectException(InvalidArgumentException::class);
        $service->score($this->template(), $this->content(), ['q1' => 'a', 'q2' => ['a', 'unknown']]);
    }

    public function test_assessment_can_be_edited_using_its_snapshot_after_type_is_deactivated(): void
    {
        $type = AssessmentType::create(['code' => 'QUIZ', 'name' => 'Quiz', 'schema' => $this->template(), 'is_active' => true]);
        $assessment = Assessment::create([
            'assessment_type_id' => $type->id, 'code' => 'A', 'name' => 'Original',
            'passing_mark' => 75, 'validity_months' => 12, 'is_active' => true, 'schema' => $this->template(), 'content' => $this->content(),
        ]);
        $type->update(['schema' => [['type' => 'questions', 'data' => ['name' => 'new', 'label' => 'New']]], 'is_active' => false]);
        Livewire::test(EditAssessment::class, ['record' => $assessment->id])
            ->set('data.name', 'Updated')
            ->set('data.content.intro', 'Updated introduction')
            ->call('save')->assertHasNoErrors();
        self::assertSame('Updated introduction', $assessment->fresh()->content['intro']);
        self::assertSame($this->template(), $assessment->fresh()->schema);
        self::assertSame($type->id, $assessment->fresh()->assessment_type_id);
    }

    public function test_type_requires_questions_and_content_must_follow_template(): void
    {
        $service = new AssessmentSchemaService;
        try {
            $service->validateContent($this->template(), array_merge($this->content(), ['unexpected' => 'value']));
            self::fail('Unexpected content should be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('unknown field', $exception->getMessage());
        }
        $this->expectException(InvalidArgumentException::class);
        $service->validateTemplate([['type' => 'text', 'data' => ['name' => 'intro', 'label' => 'Intro']]]);
    }

    public function test_long_text_and_image_template_fields_render_in_an_attempt(): void
    {
        $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'assessment-maker-'.Str::random(20);
        $disk = Storage::build(['driver' => 'local', 'root' => $root, 'url' => '/storage']);
        Storage::set('public', $disk);
        $disk->put('media/example.png', 'image');
        $media = Media::query()->create([
            'caption' => 'Example illustration', 'disk' => 'public',
            'path' => 'media/example.png', 'mime_type' => 'image/png',
        ]);
        try {
            $template = $this->template();
            array_splice($template, 1, 0, [
                ['type' => 'textarea', 'data' => ['name' => 'instructions', 'label' => 'Instructions', 'required' => true]],
                ['type' => 'image', 'data' => ['name' => 'illustration', 'label' => 'Illustration', 'required' => true]],
            ]);
            $content = array_merge($this->content(), ['instructions' => 'Follow these instructions', 'illustration' => (string) $media->getKey()]);
            app(AssessmentSchemaService::class)->validateContent($template, $content);
            $type = AssessmentType::create(['code' => 'QUIZ', 'name' => 'Quiz', 'schema' => $template, 'is_active' => true]);
            $assessment = Assessment::create([
                'assessment_type_id' => $type->id, 'code' => 'A', 'name' => 'Assessment',
                'passing_mark' => 75, 'validity_months' => 12, 'is_active' => true, 'schema' => $template, 'content' => $content,
            ]);
            $this->useStaffPanel();
            Livewire::test(CreateAssessmentAttempt::class)
                ->set('data.assessment_id', $assessment->id)
                ->assertSee('Follow these instructions')
                ->assertSee('Illustration')
                ->assertSee('media/example.png', false);
        } finally {
            $disk->delete('media/example.png');
            $disk->deleteDirectory('media');
            rmdir($root);
        }
    }

    public function test_inactive_type_and_assessment_cannot_be_used(): void
    {
        $type = AssessmentType::create(['code' => 'OFF', 'name' => 'Inactive', 'schema' => $this->template(), 'is_active' => false]);
        try {
            (new TestCreateAssessment)->prepare(['assessment_type_id' => $type->id, 'content' => $this->content()]);
            self::fail('Inactive types should be rejected.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('data.assessment_type_id', $exception->errors());
        }
        $assessment = Assessment::create([
            'assessment_type_id' => $type->id, 'code' => 'OFF', 'name' => 'Inactive',
            'passing_mark' => 75, 'validity_months' => 12, 'is_active' => false, 'schema' => $this->template(), 'content' => $this->content(),
        ]);
        $this->expectException(ValidationException::class);
        (new TestCreateAssessmentAttempt)->prepare(['assessment_id' => $assessment->id]);
    }

    public function test_changed_type_or_assessment_is_not_silently_submitted(): void
    {
        $type = AssessmentType::create(['code' => 'QUIZ', 'name' => 'Quiz', 'schema' => $this->template(), 'is_active' => true]);
        $page = Livewire::test(CreateAssessment::class)
            ->set('data.assessment_type_id', $type->id)
            ->set('data.code', 'A')->set('data.name', 'Assessment')->set('data.passing_mark', 75)->set('data.badge_id', null)
            ->set('data.content', $this->content());
        $changedTemplate = $this->template();
        $changedTemplate[0]['data']['label'] = 'Changed';
        $type->update(['schema' => $changedTemplate]);
        $page->call('create')->assertHasErrors(['data.assessment_type_id']);
        self::assertSame(0, Assessment::query()->count());
        $assessment = Assessment::create([
            'assessment_type_id' => $type->id, 'code' => 'A', 'name' => 'Assessment',
            'passing_mark' => 75, 'validity_months' => 12, 'is_active' => true, 'schema' => $this->template(), 'content' => $this->content(),
        ]);
        $this->useStaffPanel();
        $page = Livewire::test(CreateAssessmentAttempt::class)
            ->set('data.assessment_id', $assessment->id)
            ->set('data.data.q1', 'a')->set('data.data.q2', ['a', 'b']);
        $assessment->update(['passing_mark' => 100]);
        $page->call('create')->assertHasErrors(['data.assessment_id']);
        self::assertSame(0, AssessmentAttempt::query()->count());
    }

    public function test_null_metadata_is_saved_safely_and_cannot_be_overridden_by_staff(): void
    {
        $type = AssessmentType::create(['code' => 'T', 'name' => 'Type', 'schema' => $this->template()]);
        $assessment = Assessment::create([
            'assessment_type_id' => $type->id, 'code' => 'CERT', 'name' => 'Cert',
            'passing_mark' => 75, 'validity_months' => 3, 'is_active' => true,
            'schema' => $this->template(), 'content' => $this->content(), 'metadata' => null,
        ]);
        $prepared = (new TestCreateAssessmentAttempt)->prepare([
            'assessment_id' => $assessment->id, 'metadata' => ['forged' => true],
            'data' => ['q1' => 'a', 'q2' => ['a', 'b']],
            'assessment_fingerprint' => app(AssessmentSchemaService::class)->fingerprint([
                $assessment->schema, $assessment->content, $assessment->passing_mark, $assessment->workflow->value, $assessment->badge_id, $assessment->badge?->validity_months, $assessment->code,
            ]),
        ]);
        self::assertSame([], $prepared['metadata']);
        $attempt = AssessmentAttempt::create($prepared);
        self::assertSame([], $attempt->fresh()->metadata);
        $attempt->update(['metadata' => null]);
        self::assertSame([], $attempt->fresh()->metadata);
    }

    public function test_badge_awarded_only_after_pass_and_renewed_on_next_pass(): void
    {
        $type = AssessmentType::create(['code' => 'T', 'name' => 'Type', 'schema' => $this->template()]);
        $definition = Badge::create(['code' => 'CERT', 'name' => 'Credential', 'validity_months' => 1, 'is_active' => true]);
        $assessment = Assessment::create([
            'assessment_type_id' => $type->id, 'code' => 'CERT', 'name' => 'Cert',
            'passing_mark' => 75, 'badge_id' => $definition->id, 'validity_months' => 1, 'is_active' => true,
            'schema' => $this->template(), 'content' => $this->content(),
        ]);
        $this->useStaffPanel();
        Livewire::test(CreateAssessmentAttempt::class)
            ->set('data.assessment_id', $assessment->id)
            ->set('data.data.q1', 'a')->set('data.data.q2', ['a'])
            ->call('create')->assertHasNoErrors();
        self::assertSame(0, StaffBadge::query()->count());
        Livewire::test(CreateAssessmentAttempt::class)
            ->set('data.assessment_id', $assessment->id)
            ->set('data.data.q1', 'a')->set('data.data.q2', ['a', 'b'])
            ->call('create')->assertHasNoErrors();
        $badge = StaffBadge::query()->sole();
        $firstAttempt = $badge->assessment_attempt_id;
        self::assertSame($definition->id, $badge->badge_id);
        self::assertSame(1, $badge->events()->where('event_type', 'awarded')->count());
        self::assertSame($badge->issued_at->addMonthsNoOverflow(1)->timestamp, $badge->expires_at->timestamp);
        Livewire::test(CreateAssessmentAttempt::class)
            ->set('data.assessment_id', $assessment->id)
            ->set('data.data.q1', 'a')->set('data.data.q2', ['a', 'b'])
            ->call('create')->assertHasNoErrors();
        self::assertSame(1, StaffBadge::query()->count());
        self::assertNotSame($firstAttempt, $badge->fresh()->assessment_attempt_id);
        self::assertSame(3, AssessmentAttempt::query()->count());
        self::assertSame(1, $badge->events()->where('event_type', 'renewed')->count());
    }

    public function test_multiple_assessments_award_one_badge_idempotently_and_never_shorten_expiry(): void
    {
        $type = AssessmentType::create(['code' => 'T', 'name' => 'Type', 'schema' => $this->template()]);
        $definition = Badge::create(['code' => 'SAFETY', 'name' => 'Safety', 'validity_months' => 12, 'is_active' => true]);
        foreach (['THEORY', 'PRACTICAL'] as $code) {
            $assessment = Assessment::create([
                'assessment_type_id' => $type->id, 'code' => $code, 'name' => $code,
                'passing_mark' => 75, 'badge_id' => $definition->id,
                'schema' => $this->template(), 'content' => $this->content(),
            ]);
            $attempt = AssessmentAttempt::create([
                'assessment_id' => $assessment->id, 'badge_id' => $definition->id,
                'staff_id' => 1, 'participant' => 'Example staff', 'data' => ['q1' => 'a'],
                'schema' => $this->template(), 'content' => $this->content(),
                'passing_mark' => 75, 'score' => 100, 'validity_months' => 12, 'result' => true,
            ]);
            app(BadgeAwardService::class)->award($attempt);
            app(BadgeAwardService::class)->award($attempt);
        }
        self::assertSame(1, StaffBadge::count());
        $staffBadge = StaffBadge::query()->sole();
        self::assertSame($definition->id, $staffBadge->badge_id);
        self::assertSame(2, $staffBadge->events()->count());
        self::assertSame(1, $staffBadge->events()->where('event_type', 'renewed')->count());
        self::assertTrue($staffBadge->expires_at->greaterThanOrEqualTo($staffBadge->issued_at));
    }

    public function test_optional_badge_and_badge_validity_snapshot(): void
    {
        $type = AssessmentType::create(['code' => 'T', 'name' => 'Type', 'schema' => $this->template()]);
        $assessment = Assessment::create([
            'assessment_type_id' => $type->id, 'code' => 'CERT', 'name' => 'Cert',
            'passing_mark' => 75, 'is_active' => true,
            'schema' => $this->template(), 'content' => $this->content(),
        ]);
        $this->useStaffPanel();
        Livewire::test(CreateAssessmentAttempt::class)
            ->set('data.assessment_id', $assessment->id)
            ->set('data.data.q1', 'a')->set('data.data.q2', ['a', 'b'])
            ->call('create')->assertHasNoErrors();
        self::assertSame(0, StaffBadge::count());
        self::assertNull(AssessmentAttempt::query()->sole()->badge_id);
        $definition = Badge::create(['code' => 'CERT', 'name' => 'Credential', 'validity_months' => 2, 'is_active' => true]);
        // Attempt snapshots remain independent even if a future assessment awards a different badge.
        $second = Assessment::create([
            'assessment_type_id' => $type->id, 'code' => 'CERT-NEW', 'name' => 'Credential assessment',
            'passing_mark' => 75, 'badge_id' => $definition->id, 'is_active' => true,
            'schema' => $this->template(), 'content' => $this->content(),
        ]);
        Livewire::test(CreateAssessmentAttempt::class)
            ->set('data.assessment_id', $second->id)
            ->set('data.data.q1', 'a')->set('data.data.q2', ['a', 'b'])
            ->call('create')->assertHasNoErrors();
        $attempt = AssessmentAttempt::query()->where('assessment_id', $second->id)->sole();
        self::assertSame($definition->id, $attempt->badge_id);
        self::assertSame(2, $attempt->validity_months);
        $definition->update(['validity_months' => 8]);
        self::assertSame(2, $attempt->fresh()->validity_months);
        $badge = StaffBadge::query()->sole();
        self::assertSame($badge->issued_at->addMonthsNoOverflow(2)->timestamp, $badge->expires_at->timestamp);
    }

    public function test_staff_only_sees_own_badges(): void
    {
        $type = AssessmentType::create(['code' => 'T', 'name' => 'Type', 'schema' => $this->template()]);
        $definition = Badge::create(['code' => 'CERT', 'name' => 'Credential', 'validity_months' => 6, 'is_active' => true]);
        $assessment = Assessment::create([
            'assessment_type_id' => $type->id, 'code' => 'CERT', 'name' => 'Cert',
            'passing_mark' => 75, 'badge_id' => $definition->id, 'validity_months' => 6,
            'schema' => $this->template(), 'content' => $this->content(),
        ]);
        $other = TestStaff::query()->create(['user_id' => 102, 'name' => 'Other staff']);
        foreach ([1, $other->getKey()] as $staffId) {
            $attempt = AssessmentAttempt::create([
                'assessment_id' => $assessment->id, 'badge_id' => $definition->id, 'staff_id' => $staffId, 'participant' => 'User',
                'data' => ['q1' => 'a'], 'schema' => $this->template(), 'content' => $this->content(),
                'passing_mark' => 75, 'validity_months' => 6, 'score' => 100, 'result' => true,
            ]);
            app(BadgeAwardService::class)->award($attempt);
        }
        $this->useStaffPanel();
        self::assertSame([1], StaffBadgeResource::getEloquentQuery()->pluck('staff_id')->all());
        $this->actingAs(new GenericUser(['id' => 102]));
        self::assertSame([$other->getKey()], StaffBadgeResource::getEloquentQuery()->pluck('staff_id')->all());
    }
}
class TestCreateAssessment extends CreateAssessment
{
    public function prepare(array $data): array
    {
        return $this->mutateFormDataBeforeCreate($data);
    }
}
class TestCreateAssessmentAttempt extends CreateAssessmentAttempt
{
    public function prepare(array $data): array
    {
        return $this->mutateFormDataBeforeCreate($data);
    }
}
