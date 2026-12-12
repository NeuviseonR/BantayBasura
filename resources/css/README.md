# Bantay Basura - restyled stylesheets

Drop these files over the ones in your project (same names, same classes - no HTML changes needed).

## Which file does what
| File | Used by |
|---|---|
| `user-dash.css` | **Core design system.** Load it first on every page with the left sidebar (resident, volunteer, barangay leader). Tokens, sidebar/top bar, buttons, badges, cards, forms, tables, modals, drawers. |
| `user-my-reports`, `user-report`, `user-profile`, `user-tickets`, `user-cleanup-drives`, `user-collection-schedule`, `volunteer` | Resident / volunteer pages (load after `user-dash.css`) |
| `barangay-dash`, `barangay-pages`, `barangay-messages`, `barangay-activities-db`, `barangay-drive-review`, `report-workflow` | Barangay leader pages (load after `user-dash.css`) |
| `staff-dashboards.css` | Staff workspace. Self-contained. |
| `app.css`, `login.css` | Public site and sign in / sign up. Self-contained. |
| `custom.css` | Empty, for your own overrides. |

## System rules
- Font: Inter (loaded by the CSS itself), Arial as fallback.
- Orange = the one main action on a page. Green = standard actions, selected filters, navigation.
- Solid colours only, no gradients, no photos or illustrations (icons only).
- Breakpoint for the mobile top-bar navigation: 900px.
