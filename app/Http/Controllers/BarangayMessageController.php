<?php

namespace App\Http\Controllers;

use App\Models\LeaderConversation;
use App\Models\LeaderMessage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BarangayMessageController extends Controller
{
    private const LEADER_ROLES = ['leader', 'barangay_leader'];
    private const PAGE_SIZE = 30;

    public function index(Request $request)
    {
        $leader = $this->currentLeader($request);
        $group = $this->syncBarangayGroup($leader);

        return view('barangay-messages', [
            'leader' => [
                'name' => $leader->name,
                'initials' => $leader->initials,
                'barangay' => $leader->barangay?->name ?? 'Barangay not assigned',
            ],
            'groupConversationId' => $group->id,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $leader = $this->currentLeader($request);
        $this->syncBarangayGroup($leader);

        $conversations = LeaderConversation::query()
            ->where('barangay_id', $leader->barangay_id)
            ->whereHas('participants', fn ($query) => $query->where('users.id', $leader->id))
            ->with(['participants:id,name,role,barangay_id', 'latestMessage.sender:id,name'])
            ->get()
            ->filter(function (LeaderConversation $conversation) use ($leader) {
                if ($conversation->type === 'group') {
                    return true;
                }

                $other = $conversation->participants->firstWhere('id', '!=', $leader->id);
                return $other && in_array($other->role, self::LEADER_ROLES, true)
                    && (int) $other->barangay_id === (int) $leader->barangay_id;
            })
            ->sortByDesc(fn (LeaderConversation $conversation) => $conversation->latestMessage?->created_at ?? $conversation->updated_at)
            ->values();

        $items = $conversations->map(function (LeaderConversation $conversation) use ($leader) {
            $other = $conversation->participants->firstWhere('id', '!=', $leader->id);
            $participant = $conversation->participants->firstWhere('id', $leader->id);
            $lastReadAt = $participant?->pivot?->last_read_at;

            $unread = $conversation->messages()
                ->where('sender_id', '!=', $leader->id)
                ->when($lastReadAt, fn ($query) => $query->where('created_at', '>', $lastReadAt))
                ->count();

            $last = $conversation->latestMessage;
            $title = $conversation->type === 'group' ? 'Barangay Leaders Group' : ($other?->name ?? 'Former leader');
            $subtitle = $conversation->type === 'group'
                ? $conversation->participants->count() . ' leaders in this barangay'
                : 'Barangay Leader';

            return [
                'id' => $conversation->id,
                'type' => $conversation->type,
                'title' => $title,
                'subtitle' => $subtitle,
                'initials' => $conversation->type === 'group' ? 'BL' : ($other?->initials ?? 'BL'),
                'other_user_id' => $other?->id,
                'last_message' => $last ? [
                    'body' => $last->deleted_at ? 'Message deleted' : $last->body,
                    'sender_id' => $last->sender_id,
                    'sender_name' => $last->sender?->name,
                    'created_at' => $last->created_at?->toISOString(),
                ] : null,
                'unread_count' => $unread,
                'updated_at' => ($last?->created_at ?? $conversation->updated_at)?->toISOString(),
            ];
        });

        $contacts = User::query()
            ->where('barangay_id', $leader->barangay_id)
            ->whereIn('role', self::LEADER_ROLES)
            ->where('id', '!=', $leader->id)
            ->orderBy('name')
            ->get(['id', 'name', 'role'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => 'Barangay Leader',
                'initials' => $user->initials,
            ])
            ->values();

        return response()->json([
            'conversations' => $items,
            'contacts' => $contacts,
            'group_conversation_id' => $this->groupIdFor($leader),
        ]);
    }

    public function messages(Request $request, LeaderConversation $conversation): JsonResponse
    {
        $leader = $this->currentLeader($request);
        $this->authorizeConversation($conversation, $leader);

        $before = $request->integer('before');
        $after = $request->integer('after');
        $query = $conversation->messages()->with('sender:id,name');

        if ($after > 0) {
            $rows = $query->where('id', '>', $after)->orderBy('id')->limit(self::PAGE_SIZE + 1)->get();
            $hasMore = $rows->count() > self::PAGE_SIZE;
            $messages = $rows->take(self::PAGE_SIZE)->values();
        } else {
            $query->orderByDesc('id');
            if ($before > 0) {
                $query->where('id', '<', $before);
            }
            $rows = $query->limit(self::PAGE_SIZE + 1)->get();
            $hasMore = $rows->count() > self::PAGE_SIZE;
            $messages = $rows->take(self::PAGE_SIZE)->reverse()->values();
        }

        return response()->json([
            'messages' => $messages->map(fn (LeaderMessage $message) => $this->messagePayload($message, $leader)),
            'has_more' => $hasMore,
        ]);
    }

    public function startDirect(Request $request): JsonResponse
    {
        $leader = $this->currentLeader($request);
        $validated = $request->validate(['recipient_id' => ['required', 'integer', 'exists:users,id']]);

        $recipient = User::query()->findOrFail($validated['recipient_id']);
        abort_if($recipient->id === $leader->id, 422, 'You cannot start a private chat with yourself.');
        abort_unless(
            in_array($recipient->role, self::LEADER_ROLES, true)
            && $recipient->barangay_id
            && (int) $recipient->barangay_id === (int) $leader->barangay_id,
            403,
            'You can only message Barangay Leaders assigned to your barangay.'
        );

        $ids = [$leader->id, $recipient->id];
        sort($ids);
        $key = $leader->barangay_id . ':' . implode(':', $ids);

        $conversation = DB::transaction(function () use ($leader, $recipient, $key, $ids) {
            $conversation = LeaderConversation::query()->firstOrCreate(
                ['direct_key' => $key],
                [
                    'barangay_id' => $leader->barangay_id,
                    'created_by' => $leader->id,
                    'type' => 'direct',
                ]
            );
            $conversation->participants()->syncWithoutDetaching($ids);
            return $conversation;
        });

        return response()->json(['conversation_id' => $conversation->id], 201);
    }

    public function send(Request $request, LeaderConversation $conversation): JsonResponse
    {
        $leader = $this->currentLeader($request);
        $this->authorizeConversation($conversation, $leader);
        $validated = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $body = trim($validated['body']);
        abort_if($body === '', 422, 'A message cannot be empty.');

        $message = DB::transaction(function () use ($conversation, $leader, $body) {
            $message = $conversation->messages()->create([
                'sender_id' => $leader->id,
                'body' => $body,
            ]);
            $conversation->touch();
            $conversation->participants()->updateExistingPivot($leader->id, ['last_read_at' => now()]);
            return $message->load('sender:id,name');
        });

        return response()->json(['message' => $this->messagePayload($message, $leader)], 201);
    }

    public function edit(Request $request, LeaderMessage $message): JsonResponse
    {
        $leader = $this->currentLeader($request);
        $this->authorizeConversation($message->conversation, $leader);
        abort_unless((int) $message->sender_id === (int) $leader->id && !$message->deleted_at, 403, 'You can only edit your own active messages.');
        $validated = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $body = trim($validated['body']);
        abort_if($body === '', 422, 'A message cannot be empty.');

        $message->update(['body' => $body, 'edited_at' => now()]);
        $message->refresh()->load('sender:id,name');

        return response()->json(['message' => $this->messagePayload($message, $leader)]);
    }

    public function delete(Request $request, LeaderMessage $message): JsonResponse
    {
        $leader = $this->currentLeader($request);
        $this->authorizeConversation($message->conversation, $leader);
        abort_unless((int) $message->sender_id === (int) $leader->id && !$message->deleted_at, 403, 'You can only delete your own active messages.');

        $message->update(['body' => null, 'deleted_at' => now()]);

        return response()->json(['message_id' => $message->id, 'deleted' => true]);
    }

    public function markRead(Request $request, LeaderConversation $conversation): JsonResponse
    {
        $leader = $this->currentLeader($request);
        $this->authorizeConversation($conversation, $leader);
        $conversation->participants()->updateExistingPivot($leader->id, ['last_read_at' => now()]);

        return response()->json(['read' => true]);
    }

    private function currentLeader(Request $request): User
    {
        $leader = $request->user();
        abort_unless($leader && in_array($leader->role, self::LEADER_ROLES, true), 403, 'Barangay Leader access required.');
        abort_unless($leader->barangay_id, 403, 'Your account must be assigned to a barangay before using leader messages.');
        return $leader->loadMissing('barangay');
    }

    private function syncBarangayGroup(User $leader): LeaderConversation
    {
        $conversation = LeaderConversation::query()->firstOrCreate(
            ['group_key' => 'barangay:' . $leader->barangay_id],
            [
                'barangay_id' => $leader->barangay_id,
                'created_by' => $leader->id,
                'type' => 'group',
            ]
        );

        $leaderIds = User::query()
            ->where('barangay_id', $leader->barangay_id)
            ->whereIn('role', self::LEADER_ROLES)
            ->pluck('id')
            ->all();

        $existingParticipantIds = $conversation->participants()->pluck('users.id')->all();
        $conversation->participants()->sync($leaderIds);
        foreach (array_diff($leaderIds, $existingParticipantIds) as $newParticipantId) {
            $conversation->participants()->updateExistingPivot($newParticipantId, ['last_read_at' => now()]);
        }

        return $conversation;
    }

    private function groupIdFor(User $leader): int
    {
        return (int) LeaderConversation::query()
            ->where('group_key', 'barangay:' . $leader->barangay_id)
            ->value('id');
    }

    private function authorizeConversation(LeaderConversation $conversation, User $leader): void
    {
        abort_unless((int) $conversation->barangay_id === (int) $leader->barangay_id, 403, 'This conversation belongs to another barangay.');
        abort_unless($conversation->participants()->where('users.id', $leader->id)->exists(), 403, 'You are not a participant in this conversation.');

        if ($conversation->type === 'direct') {
            $other = $conversation->participants()->where('users.id', '!=', $leader->id)->first();
            abort_unless($other && in_array($other->role, self::LEADER_ROLES, true)
                && (int) $other->barangay_id === (int) $leader->barangay_id, 403, 'This private conversation is no longer available.');
        }
    }

    private function messagePayload(LeaderMessage $message, User $leader): array
    {
        return [
            'id' => $message->id,
            'sender_id' => $message->sender_id,
            'sender_name' => $message->sender?->name ?? 'Former user',
            'body' => $message->deleted_at ? null : $message->body,
            'is_deleted' => (bool) $message->deleted_at,
            'is_edited' => (bool) $message->edited_at,
            'is_mine' => (int) $message->sender_id === (int) $leader->id,
            'created_at' => $message->created_at?->toISOString(),
            'time_label' => $message->created_at?->format('M j, Y · g:i A'),
        ];
    }
}
