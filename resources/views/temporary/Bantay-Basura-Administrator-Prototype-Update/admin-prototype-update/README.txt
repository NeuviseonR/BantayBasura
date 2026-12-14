BANTAY BASURA - ADMINISTRATOR PROTOTYPE UPDATE

This patch updates only the Administrator prototype experience and shared staff layout behavior.
It does NOT connect these pages to the database and does NOT change migrations, models, or database records.

INSTALLATION
1. Make a backup copy of your current project folder.
2. Extract this ZIP into the root of your existing Laravel project folder.
3. Allow the files to overwrite the existing files when prompted.
4. From the project folder, run:

   npm run build
   php artisan view:clear
   php artisan optimize:clear

5. Refresh the Administrator workspace in your browser.

WHAT CHANGED
- Administrator dashboard: clearer oversight metrics, review queue, governance reminders, quick links, and explicit sample-data notice.
- Manager Account & Permission Management: Manage buttons open detailed sample records; Add manager opens a local preview form.
- All Registered Accounts: View buttons open detailed read-only sample account summaries.
- Account Suspensions & Bans: Review buttons open evidence summaries, review checklists, and preview-only decision controls.
- Account Ban Appeals: Review opens the appeal details and independent-review checklist.
- System-Wide Activity Logs: expanded illustrative audit examples and read-only guidance.
- System Configuration & Security: each policy opens a detailed explanation.
- Shared staff layout: reusable modal dialog for Administrator prototype details.
- Staff dashboard JavaScript/CSS: modal open/close, Escape key support, preview-only feedback, and responsive styling.

IMPORTANT
All Administrator figures, identities, cases, and activity records remain illustrative sample data. Preview actions do not create accounts, change permissions, suspend users, decide appeals, or modify system settings. No database connection was added.
