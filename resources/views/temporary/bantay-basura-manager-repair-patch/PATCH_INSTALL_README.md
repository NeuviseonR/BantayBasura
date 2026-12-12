# Bantay Basura — Manager Navigation and Volunteer Point Appeals Repair

This patch is built for the latest uploaded `my-laravel-app(3).zip` source.

## What this fixes

- Restores the Manager **Account Directory** routes and sidebar link. The Account Directory controller and its two Blade views already exist in the source ZIP; this patch reconnects them.
- Keeps **Account Directory** separate from **Account Verification**.
- Keeps **Volunteer Point Disputes & Appeals** immediately after **Volunteer Records & Points** in the Manager sidebar and connects it to a database-backed appeal queue and review page.
- Adds the Manager appeal actions: mark under review, request more information through the existing Support Ticket conversation, approve, partially approve, or deny with a required reason.
- Preserves the original violation and deduction transaction. Approved points are recorded as a separate `appeal_reversal` transaction, and a review-history row records the Manager, decision, reason, timestamp, and restored points.
- Requires a linked volunteer violation when a volunteer submits a Support Ticket under the Volunteer Points / Penalty Appeal category.
- Links future no-show penalty transactions to their violation and retains a fallback lookup for older records that only have a registration link.
- Runs the existing volunteer certificate award check if an appeal restoration moves the volunteer into a tier.
- Adds the missing Barangay Leader evidence-photo route used by the existing cleanup-drive detail view.
- Preserves the existing `auth` and `account.manager` middleware boundaries. Administrator **Account Ban Appeals** remains separate.

## Install

1. Back up your project and database.
2. Extract this ZIP into the Laravel project root, preserving the folder paths, and allow it to replace the listed existing files.
3. Run `php artisan migrate` to create `volunteer_point_appeal_reviews`.
4. Clear cached routes and views:
   - `php artisan route:clear`
   - `php artisan view:clear`
5. Test with a volunteer account that has a recorded penalty: submit a Volunteer Points / Penalty Appeal Support Ticket, then review it from the Manager sidebar.

Do not delete existing tables or records to install this patch. The migration creates only the new appeal review-history table. If an earlier pending migration in your local database fails, resolve that migration state separately before proceeding.

## Files included

- `routes/web.php`
- `resources/views/layouts/staff.blade.php`
- `resources/views/staff/manager/points.blade.php`
- `resources/views/staff/manager/appeal-show.blade.php`
- `app/Http/Controllers/AccountManagerAppealController.php`
- `app/Http/Controllers/ResidentTicketController.php`
- `app/Http/Controllers/VolunteerController.php`
- `app/Models/VolunteerViolation.php`
- `database/migrations/2026_12_07_000002_create_volunteer_point_appeal_reviews_table.php`

## Validation performed

- PHP syntax checks passed for the changed PHP files.
- Laravel route listing confirmed the Account Directory and appeal routes are registered.
- All 71 Blade templates compiled successfully using Laravel's Blade compiler.
- PHPUnit and the Artisan view-cache command could not run in this environment because the PHP runtime is missing the `dom`, `mbstring`, and `xmlwriter` extensions. Database migrations and email delivery were not run or claimed as tested.
