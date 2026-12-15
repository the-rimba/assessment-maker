<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['assessment_maker_assessment_types', 'assessment_maker_assessments', 'assessment_maker_assessment_attempts'] as $name) {
            $exists = Schema::hasColumn($name, 'metadata');
            Schema::table($name, function (Blueprint $table) use ($exists): void {
                $column = $table->json('metadata')->nullable();
                if ($exists) {
                    $column->change();
                }
            });
        }
    }

    public function down(): void
    {
        // Keep legacy metadata intact, including columns that predate this migration.
    }
};
