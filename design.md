# Design Guidelines — Bantay Basura

## 1. Design direction

Create a simple, professional, approachable interface that helps residents, volunteers, and barangay staff complete tasks quickly.

- Prioritize clarity, consistency, accessibility, and easy navigation.
- Keep layouts calm and uncluttered. Use clear page titles, short descriptions, predictable actions, and consistent spacing.
- Retain the application's existing green, orange, and warm yellow identity rather than introducing an unrelated palette.
- Prefer familiar interface patterns over decorative effects.
- **Use icons instead of decorative images or illustrations.** Use a consistent icon set (the project already uses icon elements in several styles). Icons should clarify meaning, not merely decorate. Use text labels alongside important navigation and action icons.
- **Do not use gradients anywhere.** Use solid colors for backgrounds, buttons, banners, overlays, and accent areas. Replace existing gradient treatments with solid-color surfaces.
- Avoid unnecessary animation, visual clutter, oversized decorative elements, and excessive shadows.

## 2. Existing visual identity

The current stylesheets establish a forest-green and warm-orange palette, with yellow used for contrast and highlights. Preserve these recognizable colors.

### Core colors

| Purpose | Existing value | Guidance |
|---|---|---|
| Primary green | `rgb(30, 58, 23)` / `#1E3A17` | Main brand color, sidebar, primary navigation, important headings and primary buttons |
| Dark green text | `rgb(17, 46, 17)` / `#112E11` | Main text on light backgrounds |
| Secondary orange | `rgb(216, 119, 39)` / `#D87727` | Primary actions, active indicators, links, highlights and selected states |
| Light contrast yellow | `rgb(255, 249, 162)` / `#FFF9A2` | Text or restrained highlight surfaces against dark green; avoid large areas that reduce readability |
| Light yellow | `rgb(243, 202, 67)` / `#F3CA43` | Small accents and icon emphasis |
| White | `#FFFFFF` | Cards, forms, tables and content surfaces |
| Muted text | Existing dashboard token: `rgba(17, 46, 17, 0.7)` | Secondary descriptions, metadata and helper text |
| Subtle border | Existing dashboard token: `rgba(30, 58, 23, 0.15)` | Card, input, divider and table borders |
| Light page surface | Existing dashboard token: `rgba(255, 249, 162, 0.2)` | Very subtle page background tint |

Use the existing CSS custom properties where possible: `--primary-color`, `--secondary-color`, `--light-contrast`, `--light-text`, `--dark-text`, `--bg-main`, `--card-bg`, `--text-muted`, and `--border-color`.

Do not introduce many new accent colors. Status colors may be used when they communicate a real state (for example, success, warning, error, or information), but they should remain restrained and consistent across the application.

## 3. Typography

The project currently uses **Arial, Helvetica, sans-serif** in the public-facing stylesheet and **Inter, sans-serif** in the dashboard stylesheet. The dashboard also uses a range of clear, compact font weights.

- Prefer **Inter** as the consistent interface font where it is already available in the project.
- If Inter is not loaded in a particular page, use the existing Arial/Helvetica sans-serif fallback rather than adding a decorative font.
- Use a clear hierarchy:
  - Page title: 1.5–1.8rem, bold.
  - Section heading: 1.05–1.2rem, semibold or bold.
  - Body text: 0.9–1rem, regular.
  - Labels and metadata: 0.75–0.875rem, medium.
- Keep paragraphs comfortably readable with a line-height around 1.45–1.6.
- Avoid using bold for every line. Reserve heavier weights for titles, labels, important values, and actions.
- Keep text color contrast strong, especially on green and orange surfaces.

## 4. Layout and navigation

### General layout
- Use a consistent content container and alignment across pages.
- Give page content comfortable padding; dashboard pages currently use approximately 28–32px on larger screens.
- Use a consistent spacing scale (for example, 4, 8, 12, 16, 20, 24, and 32px).
- Group related information into clearly titled sections.
- Keep the most important information and primary action near the top of each page.
- Avoid horizontal overflow. Tables and dense content should scroll within their own container on small screens.

### Navigation
- Keep navigation labels clear and familiar.
- Use the existing dark-green sidebar pattern for authenticated dashboard areas.
- Highlight the current page with a clear active state using the existing orange accent.
- Use icons with text labels for primary navigation. Do not make users guess what an icon means.
- Keep navigation order consistent between related user and staff pages.
- On smaller screens, provide a compact, usable navigation pattern without hiding essential destinations.

### Page structure
A typical internal page should follow this order:
1. Page title and a short explanatory sentence.
2. Primary action(s), if applicable.
3. Key summary information, when useful.
4. Main content (cards, lists, tables, forms, or map).
5. Secondary information and supporting actions.

Do not add summary cards or dashboard widgets when they do not help the user's task.

## 5. Cards, boxes, borders, and surfaces

The existing dashboard uses white cards, thin green-tinted borders, modest corner radii, and light shadows. Keep this restrained visual language.

- Main cards: white background, `1px solid var(--border-color)`, and approximately `12px` corner radius (`--radius-md`).
- Smaller controls and compact boxes: approximately `8px` corner radius (`--radius-sm`).
- Larger grouped panels: approximately `16px` corner radius (`--radius-lg`).
- Use a thin border to define card edges. Do not use thick decorative outlines.
- Use subtle shadows only to establish hierarchy (the existing `--shadow-sm` and `--shadow-md` are suitable). Avoid heavy or colored shadows.
- Use consistent internal padding, generally 16–24px depending on the component.
- Separate content within cards with spacing or thin dividers rather than multiple nested boxes.
- Use accent borders sparingly, such as the existing orange left-border treatment for a highlighted notice or item.
- Inputs, selects, tabs, and buttons should have consistent border thickness, radius, height, and focus treatment.
- Avoid placing a border around every individual text element. Box only content that forms a meaningful group.

Existing radius tokens:
- `--radius-sm: 8px`
- `--radius-md: 12px`
- `--radius-lg: 16px`
- `--radius-full: 9999px` (use for pills, tags, and circular controls only)

## 6. Buttons and interactive elements

- Use solid primary green for primary actions when the action is the main page action.
- Use solid secondary orange for selected states, high-visibility calls to action, or important accent actions. Do not make every button orange.
- Use white or transparent backgrounds with a subtle border for secondary actions.
- Use text labels for important actions; an icon-only button is appropriate only for universally recognizable actions and must have an accessible name.
- Keep button sizes and corner radii consistent.
- Provide visible hover, pressed, disabled, and keyboard-focus states.
- Use a clear confirmation step for destructive actions such as deleting or archiving records.
- Do not communicate status through color alone; include a text label or icon where appropriate.

## 7. Forms and data entry

- Place a visible label above every input. Do not rely on placeholder text as the only label.
- Group related fields and use a logical top-to-bottom order.
- Keep field widths appropriate to their content; avoid unnecessarily wide forms.
- Use consistent input height, padding, border, and corner radius.
- Provide concise helper text and clear validation messages near the relevant field.
- Make required fields identifiable.
- Keep submit and cancel actions easy to distinguish.
- Ensure focus states are visible and keyboard navigation works.

## 8. Tables, lists, and status indicators

- Use tables for genuinely tabular information and lists/cards for content that is easier to scan as individual records.
- Use clear column headings, adequate cell padding, and thin horizontal dividers.
- Keep row actions aligned and visually consistent.
- Use a subtle row hover state without making the table visually busy.
- On narrow screens, place tables in a horizontally scrollable wrapper or use a readable stacked layout.
- Use compact status badges with consistent padding and rounded pill styling.
- Keep status colors consistent throughout the app and pair them with readable status text.

## 9. Icons and imagery

- **Prefer icons instead of images** for interface decoration, feature tiles, dashboard summaries, empty states, and navigation.
- Use one consistent icon library and consistent stroke/weight/size throughout the app. The existing styles already use icon elements, so continue that approach rather than mixing unrelated icon styles.
- Use icons that are immediately understandable (for example: home, user, calendar, map pin, message, report, check, alert, settings).
- Pair icons with text when the meaning or action is not obvious.
- Do not use emoji as a substitute for interface icons.
- Avoid decorative stock photos, illustrations, and image thumbnails in the interface. If a real image is essential to the underlying feature or user-submitted content, display it only where it provides necessary information; the interface itself should remain icon-led.
- Keep icons aligned to text and use the brand colors or neutral text colors.

## 10. Maps and location-related content

- Maps are functional content, not decoration. Give them a clear title, useful controls, and a readable legend where needed.
- Keep map containers within the same border and radius system as other cards.
- Use simple, distinct markers and status colors with labels or a legend.
- Do not add decorative map imagery or gradient overlays.

## 11. Feedback, empty states, and accessibility

- Make success, error, warning, and informational feedback concise and easy to notice.
- Empty states should explain what is missing and, when appropriate, provide one clear next action. Use a relevant icon rather than an illustration.
- Maintain sufficient color contrast for text, controls, and status indicators.
- Ensure all interactive elements can be reached and used with a keyboard.
- Use visible focus indicators; do not remove outlines without providing an accessible replacement.
- Use semantic headings, labels, buttons, and links.
- Give icon-only controls accessible names and provide alternative text for any meaningful content image that remains necessary.

## 12. Responsive behavior

- Design for desktop first only where the existing workflow requires it; all pages must remain usable on tablet and mobile.
- Collapse multi-column layouts into one column when space is limited.
- Keep buttons and form controls comfortably tappable.
- Prevent sidebars, tables, cards, and dialogs from extending beyond the viewport.
- Keep page titles, actions, and important information visible without excessive scrolling.
- Use consistent responsive breakpoints across related pages.

## 13. Do and don't

### Do
- Reuse the existing green, orange, and yellow palette.
- Use solid-color backgrounds and surfaces.
- Use Inter where already used, with the existing sans-serif fallback.
- Use thin borders, modest radii, and subtle shadows.
- Use clear labels, consistent spacing, and predictable navigation.
- Use icons instead of decorative images.
- Keep pages clean, professional, accessible, and task-focused.

### Don't
- **Do not use gradients.**
- **Do not use decorative images or illustrations where an icon can communicate the same idea.**
- Do not introduce unrelated colors or multiple competing font families.
- Do not use heavy shadows, thick borders, or excessive rounded containers.
- Do not overfill dashboards with unnecessary cards and charts.
- Do not use icon-only navigation for important destinations without labels.
- Do not sacrifice readability or accessibility for visual styling.

## 14. Implementation note

Treat the existing CSS variables and component patterns as the starting point. Reuse and consolidate them instead of creating a different visual system for every page. Where current pages conflict, prefer the shared rules in this document: a consistent sans-serif typeface, the established green/orange palette, white or softly tinted surfaces, thin borders, modest corner radii, accessible controls, icon-led UI, and **no gradients**.


## Support Ticket Workflow (Database-Connected)

### User-facing ticketing
- Residents and volunteers continue to submit tickets through the existing Support Tickets pages. Existing categories, text moderation, attachment handling, linked waste reports, volunteer penalty appeals, one-active-ticket rule, and original-submission lock are preserved.
- Every newly submitted ticket enters the Account & Support Manager queue first. Its barangay is snapshotted from the linked waste report when one is attached; otherwise it is taken from the submitter's account. Later profile changes do not silently change ticket access.
- Residents and volunteers continue their conversation in the original ticket. Staff replies, information requests, resolution summaries, and reopening remain attached to that ticket.

### Account & Support Manager
- The Ticket Center is database-connected and supports search, category/status/priority filters, ticket details, public replies, information requests, internal notes, resolution, and assignment history.
- The manager may forward a ticket to one Barangay Leader or all leaders assigned to the ticket's barangay. Forwarding requires a reason and may include instructions and priority.
- For group assignments, the manager selects a response coordinator. All assigned leaders can use the private internal discussion, while only the coordinator can send the official group response or finalize resolution.
- The manager can view private group discussion, internal notes, potential duplicate tickets, and ticket activity. Potential duplicates are suggestions only; tickets are not automatically merged.

### Barangay Leader
- A Support Tickets tab displays only tickets actively assigned to the signed-in leader. The server verifies both the ticket's barangay and the leader's active assignment for every ticket, message, discussion, and attachment request.
- Individual assignments are visible only to the selected leader. Group assignments are visible only to the leaders explicitly recorded as recipients at forwarding time.
- Group discussion is private and separate from the resident-facing ticket conversation. Leaders can request more information, add internal notes, send official responses when authorized, resolve a ticket, or return it to the manager with a reason.
- When a group response coordinator returns a ticket, an active remaining group member is promoted to coordinator.

### Status, resolution, and records
- Ticket statuses include Open, Under Review, Forwarded, In Progress, Waiting for Resident, Resolved, and Closed.
- A resolution summary is included in the public ticket conversation. The ticket owner can confirm closure or reopen the ticket within three days. Resolved tickets that remain unconfirmed are automatically closed by the scheduled task after that period.
- Assignment records, internal messages, internal notes, and activity logs are stored separately from the public conversation. Private content is never rendered in the resident/volunteer ticket view.
- The existing volunteer penalty appeal workflow remains separate and continues to use the original support ticket conversation and review process.

### Visual consistency
- Staff ticket pages use the existing staff dashboard layout and typography. Barangay Leader ticket pages use the existing barangay dashboard layout and the established ticket component styles. No existing dashboard header or sidebar structure is replaced.


## Barangay Leader Messaging (Database-Connected)

- Barangay Leader Messages is a private coordination space for accounts with the `leader` or `barangay_leader` role and an assigned barangay.
- The system provides one shared Barangay Leaders Group conversation per barangay and one-to-one conversations between leaders in that same barangay.
- The server validates the signed-in leader's barangay and conversation membership for every conversation, message, edit, delete, and read-status request. A leader cannot discover or access another barangay's leaders or conversations.
- Messages are stored in the `leader_messages` table. Users may edit or delete only messages they sent. Deletion replaces the message body with a deleted-message marker while retaining the conversation history.
- Conversation membership and per-user read timestamps are stored in `leader_conversation_participants`; unread counts are calculated from messages received after the participant's last-read timestamp.
- The interface supports searching the conversation list, opening private chats, loading older messages, sending with Enter (Shift+Enter creates a line break), and periodic refresh for new messages.
- The messaging interface uses the established Barangay Leader dashboard palette, Inter typography, white card surfaces, restrained borders, and responsive mobile layout.
- This is database-backed polling, not WebSocket/live presence. Messages refresh periodically while the page is open.


## 14. Shared actor profile pages

- Resident, volunteer, and Barangay Leader profile pages should reuse the same profile visual language: `pf-banner`, `pf-layout`, `pf-card`, `pf-grid`, and `pf-*` form components.
- Keep profile photos, initials fallback, personal information, password changes, and account details visually consistent across actors.
- Role-specific information belongs in supporting cards, not in a completely different profile layout.
- Barangay Leaders must not directly edit their assigned barangay from the personal profile. Transfers and resignations are requests that require administrative review.

## 15. Barangay volunteer directory

- The Barangay Leader Volunteer Directory should follow the Account Manager Account Directory table and filter layout.
- The directory must show only accounts with the `volunteer` role assigned to the logged-in leader's barangay.
- Keep search, filters, pagination, status labels, and CSV export consistent with the staff directory patterns.
- Do not expose account-review decisions or allow leaders to approve volunteer applications, adjust points, or change account access from this directory. Those actions belong to the Account & Support Manager.

## Collection Schedule Management (Database-Connected)
- Barangay Leaders manage recurring collection schedules for their assigned barangay only.
- A schedule includes title, waste categories, weekly collection days, start/end times, effective date range, accepted/rejected items, set-out instructions, contact information, and a mapped collection route.
- Routes are drawn with Leaflet by adding ordered map points. At least a start and endpoint are required.
- Leaders can publish, pause, edit, and archive schedules. Paused and archived schedules are not shown on resident/volunteer pages.
- Leaders can publish one-off cancellation or rescheduling notices for holidays, severe weather, or service interruptions.
- Resident and volunteer schedule pages share the same barangay-specific published schedules and Leaflet routes.
- Preserve the existing week/month calendar, event detail panel, browser reminder preferences, and moving current-time indicator. These interface elements are populated from database records rather than sample arrays.
- Do not reintroduce zones, collection teams, garbage-men assignments, or vehicle assignments. Collection schedules are scoped to barangays.
- Use OpenStreetMap tiles through Leaflet with visible attribution. Map routes are user-entered coordinates; do not imply live vehicle tracking.
- Keep the existing Inter typography, compact cards, borders, spacing, green/orange palette, and existing actor header/sidebar layouts.
