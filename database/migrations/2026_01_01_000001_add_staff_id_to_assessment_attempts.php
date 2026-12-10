<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_maker_assessment_attempts', function (Blueprint $table): void {
            $table->foreignId('staff_id')->nullable()->index()->constrained('staff')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('assessment_maker_assessment_attempts', function (Blueprint $table): void {
            $table->dropForeign(['staff_id']);
            $table->dropIndex(['staff_id']);
            $table->dropColumn('staff_id');
        });
    }
};
