<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

return new class extends Migration
{
    public function up(): void
    {
        // Fail before changing schema if an existing staff credential cannot be mapped.
        $unmapped = DB::table('assessment_maker_staff_badges as sb')
            ->leftJoin('assessment_maker_assessments as a', 'a.code', '=', 'sb.assessment_code')
            ->where(function ($query): void {
                $query->whereNull('a.id')->orWhereNull('a.validity_months')->orWhere('a.validity_months', '<', 1);
            })->value('sb.id');
        if ($unmapped !== null) {
            throw new RuntimeException('Reconcile legacy staff badge '.$unmapped.' before migrating.');
        }
        Schema::create('assessment_maker_badges', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('validity_months');
            $table->boolean('is_active')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
        Schema::table('assessment_maker_assessments', function (Blueprint $table): void {
            $table->foreignId('badge_id')->nullable()->constrained('assessment_maker_badges')->restrictOnDelete();
        });
        Schema::table('assessment_maker_assessment_attempts', function (Blueprint $table): void {
            $table->foreignId('badge_id')->nullable()->constrained('assessment_maker_badges')->restrictOnDelete();
        });
        Schema::table('assessment_maker_staff_badges', function (Blueprint $table): void {
            $table->foreignId('badge_id')->nullable()->constrained('assessment_maker_badges')->restrictOnDelete();
        });
        Schema::create('assessment_maker_staff_badge_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_badge_id')->constrained('assessment_maker_staff_badges')->restrictOnDelete();
            $table->foreignId('assessment_attempt_id')->nullable()->constrained('assessment_maker_assessment_attempts')->nullOnDelete();
            $table->string('event_type', 32);
            $table->timestamp('previous_expires_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->unique(['staff_badge_id', 'assessment_attempt_id'], 'badge_attempt_event_unique');
        });

        // Do not assume all old assessments had the same duration. Stop instead of silently
        // overwriting credential validity for existing holders.
        DB::table('assessment_maker_assessments')->orderBy('id')->chunkById(500, function ($assessments): void {
            foreach ($assessments as $assessment) {
                if ($assessment->validity_months === null || (int) $assessment->validity_months < 1) {
                    // An unconfigured historical assessment remains non-awarding until an administrator selects a badge.
                    continue;
                }
                $id = DB::table('assessment_maker_badges')->insertGetId([
                    'code' => $assessment->code, 'name' => $assessment->name,
                    'validity_months' => $assessment->validity_months, 'is_active' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('assessment_maker_assessments')->where('id', $assessment->id)->update(['badge_id' => $id]);
            }
        });
        DB::table('assessment_maker_assessment_attempts')->orderBy('id')->chunkById(500, function ($attempts): void {
            foreach ($attempts as $attempt) {
                $badgeId = DB::table('assessment_maker_assessments')->where('id', $attempt->assessment_id)->value('badge_id');
                DB::table('assessment_maker_assessment_attempts')->where('id', $attempt->id)->update(['badge_id' => $badgeId]);
            }
        });
        DB::table('assessment_maker_staff_badges')->orderBy('id')->chunkById(500, function ($staffBadges): void {
            foreach ($staffBadges as $staffBadge) {
                $badgeId = DB::table('assessment_maker_badges')->where('code', $staffBadge->assessment_code)->value('id');
                if ($badgeId === null) {
                    throw new RuntimeException('Unmapped historical staff badge '.$staffBadge->id.' ('.$staffBadge->assessment_code.'); reconcile before migrating.');
                }
                DB::table('assessment_maker_staff_badges')->where('id', $staffBadge->id)->update(['badge_id' => $badgeId]);
                DB::table('assessment_maker_staff_badge_events')->insert([
                    'staff_badge_id' => $staffBadge->id, 'assessment_attempt_id' => $staffBadge->assessment_attempt_id,
                    'event_type' => 'migrated', 'previous_expires_at' => null,
                    'expires_at' => $staffBadge->expires_at, 'occurred_at' => now(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
        Schema::table('assessment_maker_staff_badges', function (Blueprint $table): void {
            $table->unique(['staff_id', 'badge_id'], 'assessment_staff_badge_catalogue_unique');
        });
        // Legacy assessment_code and validity_months columns remain for audit, compatibility and rollback.
    }

    public function down(): void
    {
        throw new RuntimeException('Badge catalogue migration preserves historical evidence; restore a verified database backup to roll back.');
    }
};
