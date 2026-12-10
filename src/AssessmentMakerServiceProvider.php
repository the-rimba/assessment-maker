<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker;

use Illuminate\Support\ServiceProvider;

class AssessmentMakerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/assessment-maker.php', 'assessment-maker');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
