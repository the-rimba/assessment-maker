# Assessment Maker

Assessment Maker provides type-driven assessment authoring and multiple-choice attempts for Laravel and Filament.

Register `AssessmentMakerPlugin::make()` in both Filament panels and run the package migrations. The plugin registers assessment types and assessments in the `team` panel, and assessment attempts in the `staff` panel; it registers no resources in other panel IDs. Panel authentication and access to the Team workspace remain the host application's responsibility.

Staff attempts are linked to the single `Rimba\People\Models\Staff` record whose `user_id` matches the authenticated panel user. Users without exactly one linked staff record cannot take or list attempts. A staff profile must have a name, and Staff can list only their own attempts. The staff model can be overridden with `assessment-maker.models.staff`; it must use the existing `staff` table and its `user_id` and `name` columns. The additive migration leaves older attempts unlinked rather than guessing their owner; those attempts, including the sample attempts, are not shown in Staff. Linked staff records cannot be deleted while attempts reference them.

In Team, create a Theory Test or Gage R&R assessment type with an ordered template of text, long text, image, and multiple-choice question fields. Each type must include at least one questions field. Create an assessment using an active type and fill its template; each question needs at least two options and one correct answer. Optionally link it to a Knowledge learning module; deleting the module clears the link.

An assessment stores a snapshot of its type's template and workflow, so subsequent changes to the type do not change existing assessments. The type cannot be changed after creation. An attempt stores the workflow, assessment template, content, passing mark, answers, and score as they were when submitted. A question scores one point only when all and only its correct options are selected. Existing records are classified as legacy multiple choice rather than guessing their workflow.

Assessment types, assessments and attempts each accept optional JSON `metadata` for legacy transformation data. Metadata remains in the database if the metadata migration is rolled back.

If the selected type changes during assessment authoring, or an assessment changes during an attempt, select it again and restart the form.

This package currently supports multiple-choice scoring only. The original Quiz classes and database tables are not retained; use a fresh database for this development version.

## Sample data

The sample catalogue contains fictional Theory Test and Gage R&R assessment types and assessments. The Gage R&R example uses multiple-choice questions, not a measurement repeatability calculation. The questions are examples, not approved operational training. Install Assessment Maker in the host, run its migrations, and use the host's `rimba/asas` JSON seeder with the current `*_@code` relation lookup support:

```powershell
php artisan rimba:seed-json rimba\assessment-maker\database\seeds\catalogue
```

Ensure `bites.model_scan_paths` includes the Assessment Maker models. Rerunning the catalogue updates sample records by code, including overwriting edits to them. To add the four sample attempts separately, run the following **once** after the catalogue:

```powershell
php artisan rimba:seed-json rimba\assessment-maker\database\seeds\attempts
```

Attempts have no unique seed key, so rerunning that command appends duplicates. Their schema, content, passing mark, answers and results are fixed example snapshots.

Run package tests with `composer test`.
