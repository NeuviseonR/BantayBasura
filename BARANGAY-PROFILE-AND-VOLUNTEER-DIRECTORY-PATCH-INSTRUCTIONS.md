# Barangay Leader Profile and Volunteer Directory Patch

This patch is based on the project ZIP uploaded on December 13, 2026. It adds only the Barangay Leader Profile and Volunteer Directory work requested for this batch. It does not implement Collection Schedule Management or Ticket Forwarding/Handling.

## Before installing

1. Make a backup copy of your current project folder.
2. Back up your database, especially before running the new migration.
3. Confirm that you are applying this patch to the project version that already contains the Account Manager Dashboard and Account Review patches.

## Install

1. Extract this ZIP into the Laravel project root (the folder containing `artisan`).
2. Allow the folders to merge and replace the listed files when prompted.
3. Open the terminal in the project root and run:

```bash
php artisan migrate
php artisan optimize:clear
npm run dev
```

No `migrate:fresh` command is needed or recommended. The migration only creates `barangay_leader_service_requests`; it does not delete or rewrite existing user, volunteer, cleanup-drive, report, or ticket records.

## What changes

- Barangay Leader Profile now loads the authenticated leader's database record.
- Leaders can update personal information, profile photo, and password using the same profile design and validation conventions as the resident/volunteer profile.
- The assigned barangay is read-only on the profile. Leaders cannot directly change their assignment.
- Leaders can submit a barangay transfer request or resignation request with a required explanation. Requests are stored as `pending`, and only one pending request per leader is allowed. Submitting a request does not change the leader's role or barangay.
- The profile displays recent request history and leadership activity counts.
- Volunteer Directory is database-connected and only lists users whose role is `volunteer` and whose `barangay_id` matches the logged-in leader's assignment.
- Volunteer Directory includes search, tier and email-verification filters, pagination, and a filtered CSV export.
- The Volunteer Directory link is added to the Barangay Leader sidebar.
- The profile uses the shared profile CSS. The volunteer directory reuses the Account Manager Account Directory layout and table styling.

## Important scope note

The transfer/resignation request submission and history are implemented. The Administrator-side review/approval/rejection screen for these requests is not part of this patch yet. Until that workflow is built and a request is approved, the leader's current role and barangay assignment remain unchanged.

Volunteer applications, volunteer points, account verification, and account-access changes remain under the Account & Support Manager. The Barangay Leader directory is read-only.

## Files included

- `app/Http/Controllers/BarangayLeaderProfileController.php`
- `app/Http/Controllers/BarangayVolunteerDirectoryController.php`
- `app/Models/BarangayLeaderServiceRequest.php`
- `database/migrations/2026_12_13_000001_create_barangay_leader_service_requests_table.php`
- `routes/web.php`
- `resources/views/barangay-profile.blade.php`
- `resources/views/barangay-volunteers.blade.php`
- `resources/views/layouts/barangay.blade.php`
- `resources/views/partials/barangay-sidebar.blade.php`
- `resources/css/user-profile.css`
- `resources/css/staff-dashboards.css`
- `design.md`

## After installation: manual checks

1. Log in with a Barangay Leader account.
2. Open Profile from the sidebar and confirm the name, email, mobile number, current barangay, and profile photo are loaded from that account.
3. Update a personal field and save. Test profile-photo upload and password change separately.
4. Submit a transfer request to another barangay. Confirm the request appears as Pending and the leader's barangay does not change.
5. Try submitting a second request while the first is pending. The system should prevent it.
6. Submit a resignation request using a test leader account if appropriate. Confirm that it is recorded only as a pending request and does not immediately disable the account.
7. Open Volunteer Directory. Confirm that only volunteers assigned to the logged-in leader's barangay appear.
8. Test search, tier filter, email-verification filter, pagination, and CSV export.
9. Log in as a leader assigned to a different barangay and confirm that the first barangay's volunteers are not visible.

## Verification notes

PHP syntax checks and Laravel route registration checks were run for the changed backend files. The changed Blade files were compiled directly with Laravel's Blade compiler. Full `php artisan view:cache` could not run in this environment because the PHP `DOMDocument` extension is missing. The Vite build could not run in this environment because the uploaded `node_modules` is missing its platform-specific Rolldown native binding. The database migration and live database queries still need to be tested in your local environment.
