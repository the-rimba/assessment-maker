<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Tests\Feature;

use Rimba\AssessmentMaker\Models\Assessment;
use Rimba\AssessmentMaker\Models\AssessmentAttempt;
use Rimba\AssessmentMaker\Models\AssessmentType;
use Rimba\AssessmentMaker\Services\AssessmentSchemaService;
use Rimba\AssessmentMaker\Tests\TestCase;
use Rimba\Base\Support\JsonSeedThruModel;

class SampleSeedsTest extends TestCase
{
    private function seedDirectory(string $name): string
    {
        return dirname(__DIR__, 2).'/database/seeds/'.$name;
    }

    private function rows(string $file, string $table): array
    {
        $json = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);

        return $json[$table];
    }

    public function test_sample_content_and_attempt_snapshots_match_scoring_rules(): void
    {
        $types = $this->rows($this->seedDirectory('catalogue').'/010_assessment_types.json', 'assessment_maker_assessment_types');
        $assessments = $this->rows($this->seedDirectory('catalogue').'/020_assessments.json', 'assessment_maker_assessments');
        $attempts = $this->rows($this->seedDirectory('attempts').'/010_assessment_attempts.json', 'assessment_maker_assessment_attempts');
        $service = new AssessmentSchemaService;

        self::assertCount(2, $types);
        self::assertCount(3, $assessments);
        self::assertCount(4, $attempts);
        $typesByCode = collect($types)->keyBy('code');
        $assessmentsByCode = collect($assessments)->keyBy('code');

        foreach ($types as $type) {
            $service->validateTemplate($type['schema']);
        }
        foreach ($assessments as $assessment) {
            self::assertSame($typesByCode[$assessment['assessment_type_@code']]['schema'], $assessment['schema']);
            self::assertSame($typesByCode[$assessment['assessment_type_@code']]['workflow'], $assessment['workflow']);
            $service->validateContent($assessment['schema'], $assessment['content']);
        }
        foreach ($attempts as $attempt) {
            $assessment = $assessmentsByCode[$attempt['assessment_@code']];
            self::assertSame($assessment['schema'], $attempt['schema']);
            self::assertSame($assessment['content'], $attempt['content']);
            self::assertSame($assessment['passing_mark'], $attempt['passing_mark']);
            self::assertSame($assessment['workflow'], $attempt['workflow']);
            $result = $service->score($attempt['schema'], $attempt['content'], $attempt['data']);
            $percentage = round($result['total'] / $result['max'] * 100, 2);
            self::assertEquals($percentage, $attempt['score']);
            self::assertSame($percentage >= $attempt['passing_mark'], $attempt['result']);
        }
    }

    public function test_json_helper_seeds_and_reseeds_the_catalogue_and_separately_seeds_attempts(): void
    {
        if (! class_exists(JsonSeedThruModel::class)) {
            self::markTestSkipped('Install rimba/asas in the host to run the JSON helper integration test.');
        }

        config()->set('bites.model_scan_paths', [dirname(__DIR__, 2).'/src/Models']);
        (new JsonSeedThruModel($this->seedDirectory('catalogue')))->run();
        (new JsonSeedThruModel($this->seedDirectory('catalogue')))->run();

        self::assertSame(2, AssessmentType::query()->count());
        self::assertSame(3, Assessment::query()->count());
        self::assertSame(0, AssessmentAttempt::query()->count());
        self::assertSame('SAMPLE-SCENARIO', Assessment::query()->where('code', 'SAMPLE-SCENARIO-001')->sole()->assessmentType->code);

        (new JsonSeedThruModel($this->seedDirectory('attempts')))->run();
        self::assertSame(4, AssessmentAttempt::query()->count());
        self::assertSame(2, Assessment::query()->where('code', 'SAMPLE-INDUCTION-001')->sole()->attempts()->count());
        (new JsonSeedThruModel($this->seedDirectory('attempts')))->run();
        self::assertSame(8, AssessmentAttempt::query()->count());
    }
}
