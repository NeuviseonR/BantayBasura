# Barangay Messages — Change Log

## Replaced prototype with database-backed messaging
- Replaced hardcoded sample residents, volunteers, officials, and sample conversations with authenticated Barangay Leader conversations loaded from the database.
- Added a single shared group conversation for all current Barangay Leaders assigned to each barangay.
- Added private one-to-one conversations between leaders assigned to the same barangay.

## Database
- Added `leader_conversations` for group and private conversation records.
- Added `leader_conversation_participants` for conversation membership and each participant's last-read timestamp.
- Added `leader_messages` for persisted message content, edit timestamps, and deletion markers.
- Added Eloquent models and relationships for conversations and messages.

## Message functionality
- Added sending, editing, and deleting messages.
- Editing and deletion are restricted to the original sender.
- Deletion clears the stored message body and leaves a deleted-message marker in the conversation history.
- Added chronological history, older-message loading, latest-message previews, unread counts, and periodic refresh.
- Added conversation-list search and a private-chat contact picker.

## Security
- Moved all Barangay Messages routes under the existing `leader` middleware.
- Added server-side checks for the signed-in leader's role, barangay assignment, conversation membership, and same-barangay direct-chat recipient.
- Re-checks access for message history, sending, editing, deleting, and read-status updates.
- Prevents a leader from accessing conversations belonging to another barangay by changing a URL or request ID.

## UI and project documentation
- Kept the existing Barangay Leader layout, header, sidebar, typography, and brand palette.
- Added a responsive two-panel chat interface and mobile single-panel behavior.
- Registered the new CSS and JavaScript entries in Vite.
- Updated `design.md` with the database-backed messaging behavior and security rules.

## Not included
- No resident or volunteer messaging was added.
- No attachments, reactions, typing indicators, or online-presence system were added.
- No existing ticketing routes or ticket functionality were rebuilt or removed.
