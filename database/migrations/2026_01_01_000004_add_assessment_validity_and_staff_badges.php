<?php

declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_maker_assessments', function (Blueprint $table): void {
            // Existing assessments require a deliberate validity decision before further submissions.
            $table->unsignedInteger('validity_months')->nullable();
        });
        Schema::table('assessment_maker_assessment_attempts', function (Blueprint $table): void {
            $table->unsignedInteger('validity_months')->nullable();
        });
        Schema::create('assessment_maker_staff_badges', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('staff_id')->index();
            $table->string('assessment_code');
            $table->foreignId('assessment_attempt_id')->nullable()
                ->constrained('assessment_maker_assessment_attempts')->nullOnDelete();
            $table->timestamp('issued_at');
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->unique(['staff_id', 'assessment_code'], 'assessment_staff_badge_unique');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_maker_staff_badges');
        Schema::table('assessment_maker_assessment_attempts', fn (Blueprint $table) => $table->dropColumn('validity_months'));
        Schema::table('assessment_maker_assessments', fn (Blueprint $table) => $table->dropColumn('validity_months'));
    }
};
