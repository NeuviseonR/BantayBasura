# Bantay Basura – Collection Schedule Management Patch

This patch is based on the project ZIP uploaded on December 13, 2026. It adds database-backed Collection Schedule Management for Barangay Leaders and connects the existing resident/volunteer schedule calendar to published barangay schedules.

## Included features

- Barangay Leaders can create, edit, publish, pause, and archive recurring collection schedules for their assigned barangay.
- Each schedule stores a title, waste categories, weekly days, start/end times, effective date range, route name/description, ordered route points, accepted/rejected materials, resident set-out instructions, and contact information.
- Leaflet route editor: click the map to add ordered stops, rename stops, remove stops, and clear/rebuild the route. At least two points are required.
- One-off cancellation and rescheduling notices for holidays, severe weather, and service interruptions.
- Residents and volunteers see only published schedules for their own barangay.
- Resident/volunteer calendar uses live database data and displays each schedule's route on a Leaflet map.
- The existing week/month scheduler, event details, reminder preferences, and moving current-time indicator are retained. The week time range expands automatically when a schedule falls outside the original 5 AM–2 PM range.
- The old hardcoded sample schedules, Zone/patrol-area cards, Zone labels, collection team names, and vehicle/crew assignments are removed from this schedule page.
- No live vehicle tracking is implied; route lines represent the planned collection path entered by the Barangay Leader.

## Installation

1. Back up the entire Laravel project folder and database.
2. Extract this ZIP into the folder containing `artisan`.
3. Merge the folders and replace the existing files when prompted.
4. Run:

```bash
php artisan migrate
php artisan optimize:clear
npm run dev
```

Do **not** run `php artisan migrate:fresh`.

## Map requirements

Leaflet and OpenStreetMap tiles are loaded from public CDNs. The map editor and route display therefore require an internet connection. OpenStreetMap attribution is displayed on the map. No Google Maps API key is required.

## How to use it

1. Log in using a Barangay Leader account that has a `barangay_id` assigned.
2. Open **Collection Schedule** in the Barangay Leader sidebar.
3. Create a schedule and select at least one waste category and collection day.
4. Set the collection start/end times and effective date range.
5. Click the map to add at least two ordered route points. Rename stops if useful.
6. Add accepted/rejected items and set-out instructions, then publish.
7. Log in as a resident or volunteer assigned to the same barangay and open **Collection Schedule**. The published schedule appears in the existing week/month calendar; select it to view the route.
8. Use **Schedule exceptions** to cancel a regular collection date or reschedule it. Residents and volunteers see the public advisory on their schedule page.

## Authorization and data scope

- A leader can manage only schedules attached to their own `barangay_id`.
- Residents and volunteers can only read published schedules for their own `barangay_id`.
- Paused and archived schedules are hidden from resident/volunteer views.
- Route point coordinates are validated to geographic latitude/longitude bounds.
- Exception dates must fall on one of the schedule's regular days and within its effective date range.

## Ticketing checklist clarification

The uploaded source project already contains the Barangay Leader ticket list/detail routes and controller actions for public replies, information requests, internal discussion, internal notes, resolution, attachment access, and returning tickets to the Account & Support Manager. This patch does not modify ticketing. Test the complete manager-forward → leader-handling → resident-response flow before marking it fully tested.

## Verification performed for this patch

- PHP syntax checks: passed for the new controller, models, migration, and routes.
- Laravel route registration: passed for all seven collection schedule routes and the nine Barangay Leader ticket routes.
- Blade compilation: passed for the updated resident/volunteer schedule page, new leader schedule page, and shared Barangay Leader layout.
- JavaScript syntax checks: passed for both Leaflet page scripts.
- Database migration execution: not performed in this validation environment because no PDO database driver is available. Run the migration against your local database after backing it up.
- `php artisan view:cache` could not complete in this environment because PHP's `DOMDocument` extension is missing. Direct Blade compilation succeeded.
- The full browser workflow and Leaflet tile loading still need to be tested on your local machine with internet access.
