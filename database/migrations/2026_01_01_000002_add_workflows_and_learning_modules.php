<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Rimba\AssessmentMaker\Enums\AssessmentWorkflow;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_maker_assessment_types', function (Blueprint $table): void {
            $table->string('workflow')->default(AssessmentWorkflow::LegacyMultipleChoice->value);
        });

        Schema::table('assessment_maker_assessments', function (Blueprint $table): void {
            $table->string('workflow')->default(AssessmentWorkflow::LegacyMultipleChoice->value);
            $table->foreignUuid('learning_module_id')->nullable()->index()->constrained('kn_learning_modules')->nullOnDelete();
        });

        Schema::table('assessment_maker_assessment_attempts', function (Blueprint $table): void {
            $table->string('workflow')->default(AssessmentWorkflow::LegacyMultipleChoice->value);
        });
    }

    public function down(): void
    {
        Schema::table('assessment_maker_assessment_attempts', function (Blueprint $table): void {
            $table->dropColumn('workflow');
        });
        Schema::table('assessment_maker_assessments', function (Blueprint $table): void {
            $table->dropIndex(['learning_module_id']);
            $table->dropConstrainedForeignId('learning_module_id');
            $table->dropColumn('workflow');
        });
        Schema::table('assessment_maker_assessment_types', function (Blueprint $table): void {
            $table->dropColumn('workflow');
        });
    }
};
