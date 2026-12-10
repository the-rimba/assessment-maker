# Assessment Maker

Assessment Maker provides type-driven assessment authoring and multiple-choice attempts for Laravel and Filament.

Register `AssessmentMakerPlugin` in a Filament panel and run the package migrations. Create an assessment type with an ordered template of text, long text, image, and multiple-choice question fields. Each type must include at least one questions field. Create an assessment using an active type and fill its template; each question needs at least two options and one correct answer.

An assessment stores a snapshot of its type's template, so subsequent changes to the type do not change existing assessments. The type cannot be changed after creation. An attempt stores the assessment template, content, passing mark, answers, and score as they were when submitted. A question scores one point only when all and only its correct options are selected.

If the selected type changes during assessment authoring, or an assessment changes during an attempt, select it again and restart the form.

This package currently supports multiple-choice scoring only. The original Quiz classes and database tables are not retained; use a fresh database for this development version.

## Sample data

The sample catalogue contains fictional multiple-choice and scenario-based assessment types and assessments. The questions are examples, not approved operational training. Install Assessment Maker in the host, run its migrations, and use the host's `rimba/asas` JSON seeder with the current `*_@code` relation lookup support:

```powershell
php artisan rimba:seed-json rimba\assessment-maker\database\seeds\catalogue
```

Ensure `bites.model_scan_paths` includes the Assessment Maker models. Rerunning the catalogue updates sample records by code, including overwriting edits to them. To add the four sample attempts separately, run the following **once** after the catalogue:

```powershell
php artisan rimba:seed-json rimba\assessment-maker\database\seeds\attempts
```

Attempts have no unique seed key, so rerunning that command appends duplicates. Their schema, content, passing mark, answers and results are fixed example snapshots.

Run package tests with `composer test`.
