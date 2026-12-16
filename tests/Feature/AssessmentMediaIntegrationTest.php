<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Tests\Feature;

use InvalidArgumentException;
use Rimba\AssessmentMaker\Services\AssessmentMediaResolver;
use Rimba\AssessmentMaker\Tests\TestCase;

class AssessmentMediaIntegrationTest extends TestCase
{
    public function test_non_uuid_assessment_media_reference_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        app(AssessmentMediaResolver::class)->validateImage('assessments/old-upload.png');
    }
}
