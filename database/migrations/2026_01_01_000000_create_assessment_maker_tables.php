<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_maker_assessment_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->json('schema');
            $table->json('metadata');
            $table->timestamps();
        });

        Schema::create('assessment_maker_assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_type_id')->constrained('assessment_maker_assessment_types')->restrictOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->decimal('passing_mark', 5, 2);
            $table->unsignedInteger('validity_months')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('schema');
            $table->json('content');
            $table->json('metadata');
            $table->timestamps();
        });

        Schema::create('assessment_maker_assessment_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_id')->constrained('assessment_maker_assessments')->cascadeOnDelete();
            $table->string('participant');
            $table->json('data');
            $table->json('schema');
            $table->json('content');
            $table->decimal('passing_mark', 5, 2);
            $table->unsignedInteger('validity_months')->nullable();
            $table->boolean('result');
            $table->decimal('score', 5, 2);
            $table->json('metadata');
            $table->timestamps();
            $table->index(['assessment_id', 'participant']);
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
        Schema::dropIfExists('assessment_maker_assessment_attempts');
        Schema::dropIfExists('assessment_maker_assessments');
        Schema::dropIfExists('assessment_maker_assessment_types');
    }
};
