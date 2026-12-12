@extends('layouts.barangay')

@section('title', 'Messages')

@push('head')
    @vite(['resources/css/barangay-messages.css'])
@endpush

@section('content')
    <div class="pl-title-row bm-title-row">
        <div class="page-title">
            <h1>Barangay Messages</h1>
            <p>Coordinate privately with Barangay Leaders assigned to {{ $leader['barangay'] }}.</p>
        </div>
        <button type="button" class="btn-primary" id="bmNewChat">
            <i class="fa-solid fa-pen-to-square"></i> New private chat
        </button>
    </div>

    <section class="bm-shell" id="bmShell"
        data-list-url="{{ route('barangay-messages.data') }}"
        data-direct-url="{{ route('barangay-messages.direct') }}"
        data-message-url="{{ route('barangay-messages.messages', ['conversation' => '__ID__']) }}"
        data-send-url="{{ route('barangay-messages.send', ['conversation' => '__ID__']) }}"
        data-read-url="{{ route('barangay-messages.read', ['conversation' => '__ID__']) }}"
        data-edit-url="{{ route('barangay-messages.edit', ['message' => '__ID__']) }}"
        data-delete-url="{{ route('barangay-messages.delete', ['message' => '__ID__']) }}"
        data-group-id="{{ $groupConversationId }}"
        data-current-user-id="{{ auth()->id() }}">
        <aside class="bm-list pg-card">
            <div class="bm-list-header">
                <div class="bm-list-heading">
                    <div>
                        <h2>Chats</h2>
                        <p>{{ $leader['barangay'] }}</p>
                    </div>
                    <span class="bm-lock" title="Barangay-restricted conversations"><i class="fa-solid fa-lock"></i></span>
                </div>
                <label class="bm-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input id="bmSearch" type="search" placeholder="Search leaders or messages" autocomplete="off">
                </label>
            </div>
            <div class="bm-conversation-list" id="bmConversationList" aria-live="polite">
                <div class="bm-loading"><i class="fa-solid fa-spinner fa-spin"></i> Loading conversations…</div>
            </div>
            <div class="bm-list-foot"><i class="fa-solid fa-shield-halved"></i> Only leaders in your barangay can appear here.</div>
        </aside>

        <section class="bm-chat pg-card" id="bmChat" aria-label="Conversation">
            <div class="bm-empty-state">
                <div class="bm-empty-icon"><i class="fa-regular fa-comments"></i></div>
                <h2>Your barangay conversations</h2>
                <p>Choose the Barangay Leaders Group or start a private conversation with another leader in your barangay.</p>
            </div>
        </section>
    </section>
@endsection

@push('scripts')
    @vite(['resources/js/barangay-messages.js'])
@endpush
