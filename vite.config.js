import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/css/design-system.css', 'resources/js/app.js',
                    'resources/js/user-tickets.js',
                    'resources/js/staff-dashboards.js',
                    'resources/js/barangay-messages.js',
                    'resources/css/barangay-activities-db.css',
                    'resources/css/barangay-dash.css',
                    'resources/css/barangay-drive-review.css',
                    'resources/css/barangay-messages.css',
                    'resources/css/barangay-pages.css',
                    'resources/css/custom.css',
                    'resources/css/login.css',
                    'resources/css/report-workflow.css',
                    'resources/css/staff-dashboards.css',
                    'resources/css/user-cleanup-drives.css',
                    'resources/css/user-collection-schedule.css',
                    'resources/css/user-dash.css',
                    'resources/css/user-my-reports.css',
                    'resources/css/user-profile.css',
                    'resources/css/user-report.css',
                    'resources/css/user-tickets.css',
                    'resources/css/volunteer.css',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
