(() => {
    const shell = document.getElementById('bmShell');
    if (!shell) return;

    const $ = (id) => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const url = (key, id = '') => shell.dataset[key].replace('__ID__', id);
    const currentUserId = Number(shell.dataset.currentUserId);
    const state = { conversations: [], contacts: [], activeId: null, messages: [], hasMore: false, loading: false, query: '' };

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char]));
    const initials = (name) => String(name || 'BL').trim().split(/\s+/).slice(0, 2).map((part) => part.charAt(0)).join('').toUpperCase() || 'BL';
    const date = (value) => value ? new Date(value) : null;
    const timeLabel = (value) => {
        const parsed = date(value);
        if (!parsed || Number.isNaN(parsed.getTime())) return '';
        const today = new Date();
        return parsed.toDateString() === today.toDateString()
            ? parsed.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })
            : parsed.toLocaleDateString([], { month: 'short', day: 'numeric' });
    };
    const fullTime = (value) => {
        const parsed = date(value);
        return parsed && !Number.isNaN(parsed.getTime()) ? parsed.toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' }) : '';
    };
    const activeConversation = () => state.conversations.find((item) => Number(item.id) === Number(state.activeId));

    async function request(endpoint, options = {}) {
        const response = await fetch(endpoint, {
            ...options,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                ...(options.headers || {}),
            },
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            const firstError = payload.errors ? Object.values(payload.errors).flat()[0] : null;
            throw new Error(firstError || payload.message || 'The request could not be completed.');
        }
        return payload;
    }

    function renderList() {
        const list = $('bmConversationList');
        const query = state.query.toLowerCase();
        const rows = [...state.conversations].sort((a, b) => {
            if (a.type === 'group') return -1;
            if (b.type === 'group') return 1;
            return new Date(b.updated_at || 0) - new Date(a.updated_at || 0);
        }).filter((item) => `${item.title} ${item.last_message?.body || ''}`.toLowerCase().includes(query));

        if (!rows.length) {
            list.innerHTML = '<div class="bm-no-results">No conversations found.</div>';
            return;
        }

        list.innerHTML = rows.map((item) => {
            const preview = item.last_message
                ? `${Number(item.last_message.sender_id) === currentUserId ? 'You: ' : item.type === 'group' && item.last_message.sender_name ? `${escapeHtml(item.last_message.sender_name)}: ` : ''}${escapeHtml(item.last_message.body || 'Message deleted')}`
                : 'Start the conversation';
            const unread = Number(item.unread_count || 0);
            return `<button type="button" class="bm-conversation ${Number(item.id) === Number(state.activeId) ? 'is-active' : ''} ${unread ? 'is-unread' : ''}" data-open="${item.id}">
                <span class="bm-avatar ${item.type === 'group' ? 'group' : ''}">${escapeHtml(item.initials || initials(item.title))}</span>
                <span class="bm-conversation-main"><span class="bm-conversation-top"><span class="bm-conversation-name">${escapeHtml(item.title)}</span><span class="bm-conversation-time">${timeLabel(item.updated_at)}</span></span>
                <span class="bm-conversation-preview">${preview}${unread ? `<span class="bm-unread">${unread > 99 ? '99+' : unread}</span>` : ''}</span></span>
            </button>`;
        }).join('');
    }

    function renderMessages(keepPosition = false) {
        const body = $('bmChatBody');
        if (!body) return;
        const oldHeight = body.scrollHeight;
        const oldTop = body.scrollTop;
        const atBottom = oldHeight - body.clientHeight - oldTop < 70;
        const conversation = activeConversation();
        const messagesHtml = state.messages.map((message) => {
            const mine = !!message.is_mine;
            const actions = mine && !message.is_deleted
                ? `<span class="bm-message-actions"><button type="button" data-edit="${message.id}" title="Edit message" aria-label="Edit message"><i class="fa-solid fa-pen"></i></button><button type="button" data-delete="${message.id}" title="Delete message" aria-label="Delete message"><i class="fa-regular fa-trash-can"></i></button></span>`
                : '';
            const sender = conversation?.type === 'group' && !mine ? `<span class="bm-sender">${escapeHtml(message.sender_name)}</span>` : '';
            return `<article class="bm-message-row ${mine ? 'mine' : ''}" data-message-id="${message.id}">${sender}
                <div class="bm-bubble ${message.is_deleted ? 'deleted' : ''}">${message.is_deleted ? 'This message was deleted.' : escapeHtml(message.body).replace(/\n/g, '<br>')}</div>
                <div class="bm-message-meta"><time title="${escapeHtml(fullTime(message.created_at))}">${escapeHtml(message.time_label || fullTime(message.created_at))}</time>${message.is_edited ? '<span>· edited</span>' : ''}${actions}</div>
            </article>`;
        }).join('');
        body.innerHTML = `${state.hasMore ? '<button class="bm-load-older" type="button" id="bmLoadOlder">Load older messages</button>' : ''}${messagesHtml || '<div class="bm-no-results">No messages yet. Send the first message.</div>'}`;

        if (!keepPosition || atBottom) body.scrollTop = body.scrollHeight;
        else body.scrollTop = body.scrollHeight - oldHeight + oldTop;
    }

    function renderChat() {
        const chat = $('bmChat');
        const conversation = activeConversation();
        if (!conversation) {
            chat.innerHTML = `<div class="bm-empty-state"><div class="bm-empty-icon"><i class="fa-regular fa-comments"></i></div><h2>Your barangay conversations</h2><p>Choose the Barangay Leaders Group or start a private conversation with another leader in your barangay.</p></div>`;
            return;
        }

        chat.innerHTML = `<header class="bm-chat-header"><button class="bm-back" type="button" id="bmBack" aria-label="Back to conversations"><i class="fa-solid fa-chevron-left"></i></button><span class="bm-avatar ${conversation.type === 'group' ? 'group' : ''}">${escapeHtml(conversation.initials || initials(conversation.title))}</span><div class="bm-chat-heading"><h2>${escapeHtml(conversation.title)}</h2><p>${escapeHtml(conversation.subtitle || 'Barangay Leader conversation')}</p></div></header>
            <div class="bm-chat-body" id="bmChatBody"><div class="bm-loading"><i class="fa-solid fa-spinner fa-spin"></i> Loading messages…</div></div>
            <form class="bm-composer" id="bmComposer"><textarea id="bmMessageInput" rows="1" maxlength="5000" placeholder="Write a message…" aria-label="Write a message"></textarea><button class="bm-send" id="bmSend" type="submit" aria-label="Send message"><i class="fa-solid fa-paper-plane"></i></button></form>`;
    }

    async function refreshData() {
        const data = await request(url('listUrl'));
        state.conversations = data.conversations || [];
        state.contacts = data.contacts || [];
        renderList();
        if (!state.activeId && state.conversations.length) {
            state.activeId = Number(shell.dataset.groupId || data.group_conversation_id);
            await openConversation(state.activeId);
        }
    }

    async function loadMessages(before = null, preserve = false) {
        if (!state.activeId || state.loading) return;
        state.loading = true;
        try {
            const endpoint = url('messageUrl', state.activeId) + (before ? `?before=${before}` : '');
            const data = await request(endpoint);
            const incoming = data.messages || [];
            state.hasMore = !!data.has_more;
            if (before) state.messages = [...incoming, ...state.messages];
            else state.messages = incoming;
            renderMessages(preserve);
        } finally {
            state.loading = false;
        }
    }

    async function openConversation(id) {
        state.activeId = Number(id);
        renderList();
        renderChat();
        shell.classList.add('show-chat');
        await loadMessages();
        await request(url('readUrl', state.activeId), { method: 'POST', body: '{}' });
        const current = state.conversations.find((item) => Number(item.id) === Number(state.activeId));
        if (current) current.unread_count = 0;
        renderList();
    }

    async function loadNewMessages() {
        if (!state.activeId || state.loading) return;
        if (!state.messages.length) {
            await loadMessages();
            await request(url('readUrl', state.activeId), { method: 'POST', body: '{}' });
            return;
        }
        state.loading = true;
        try {
            const lastId = state.messages[state.messages.length - 1].id;
            const data = await request(url('messageUrl', state.activeId) + `?after=${lastId}`);
            const incoming = data.messages || [];
            if (incoming.length) {
                state.messages = [...state.messages, ...incoming];
                renderMessages(true);
                await request(url('readUrl', state.activeId), { method: 'POST', body: '{}' });
            }
        } finally { state.loading = false; }
    }

    async function loadOlder() {
        if (!state.messages.length || !state.hasMore) return;
        const firstId = state.messages[0].id;
        await loadMessages(firstId, true);
    }

    async function sendMessage(event) {
        event.preventDefault();
        const input = $('bmMessageInput');
        const body = input.value.trim();
        if (!body || !state.activeId) return;
        const button = $('bmSend');
        button.disabled = true;
        try {
            const data = await request(url('sendUrl', state.activeId), { method: 'POST', body: JSON.stringify({ body }) });
            state.messages.push(data.message);
            input.value = '';
            input.style.height = 'auto';
            renderMessages();
            await refreshData();
            input.focus();
        } catch (error) {
            window.alert(error.message);
        } finally {
            if (button.isConnected) button.disabled = false;
        }
    }

    async function editMessage(id) {
        const message = state.messages.find((item) => Number(item.id) === Number(id));
        if (!message) return;
        const edited = window.prompt('Edit your message:', message.body || '');
        if (edited === null || !edited.trim()) return;
        try {
            const data = await request(url('editUrl', id), { method: 'PATCH', body: JSON.stringify({ body: edited.trim() }) });
            state.messages = state.messages.map((item) => Number(item.id) === Number(id) ? data.message : item);
            renderMessages(true);
            await refreshData();
        } catch (error) { window.alert(error.message); }
    }

    async function deleteMessage(id) {
        if (!window.confirm('Delete this message for everyone in the conversation?')) return;
        try {
            await request(url('deleteUrl', id), { method: 'DELETE', body: '{}' });
            state.messages = state.messages.map((item) => Number(item.id) === Number(id) ? { ...item, body: null, is_deleted: true } : item);
            renderMessages(true);
            await refreshData();
        } catch (error) { window.alert(error.message); }
    }

    function openNewChat() {
        if (!state.contacts.length) {
            window.alert('There are no other Barangay Leaders currently assigned to your barangay.');
            return;
        }
        const contacts = state.contacts.map((person) => `<button type="button" class="bm-contact-option" data-contact="${person.id}"><span class="bm-avatar">${escapeHtml(person.initials || initials(person.name))}</span><span><strong>${escapeHtml(person.name)}</strong><small>${escapeHtml(person.role)}</small></span></button>`).join('');
        BL.openModal(`<h3>New private chat</h3><p class="modal-sub">Select a Barangay Leader from your barangay.</p><div class="bm-modal-list">${contacts}</div><div class="modal-actions"><button type="button" class="btn-ghost" data-modal-close>Cancel</button></div>`);
    }

    $('bmConversationList').addEventListener('click', (event) => {
        const button = event.target.closest('[data-open]');
        if (button) openConversation(button.dataset.open).catch((error) => window.alert(error.message));
    });
    $('bmSearch').addEventListener('input', (event) => { state.query = event.target.value.trim(); renderList(); });
    $('bmNewChat').addEventListener('click', openNewChat);
    $('bmChat').addEventListener('submit', (event) => { if (event.target.id === 'bmComposer') sendMessage(event); });
    $('bmChat').addEventListener('click', (event) => {
        const edit = event.target.closest('[data-edit]');
        const remove = event.target.closest('[data-delete]');
        if (edit) editMessage(edit.dataset.edit);
        if (remove) deleteMessage(remove.dataset.delete);
        if (event.target.closest('#bmLoadOlder')) loadOlder().catch((error) => window.alert(error.message));
        if (event.target.closest('#bmBack')) shell.classList.remove('show-chat');
    });
    $('bmChat').addEventListener('keydown', (event) => {
        if (event.target.id === 'bmMessageInput' && event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault(); $('bmComposer').requestSubmit();
        }
    });
    $('bmChat').addEventListener('input', (event) => {
        if (event.target.id === 'bmMessageInput') {
            event.target.style.height = 'auto';
            event.target.style.height = `${Math.min(event.target.scrollHeight, 130)}px`;
        }
    });
    $('modalDialog').addEventListener('click', async (event) => {
        const option = event.target.closest('[data-contact]');
        if (!option) return;
        try {
            const data = await request(url('directUrl'), { method: 'POST', body: JSON.stringify({ recipient_id: Number(option.dataset.contact) }) });
            BL.closeModal();
            await refreshData();
            await openConversation(data.conversation_id);
        } catch (error) { window.alert(error.message); }
    });

    async function poll() {
        try {
            await refreshData();
            if (state.activeId) await loadNewMessages();
        } catch (_) { /* A temporary connection issue should not interrupt composing. */ }
    }

    refreshData().catch((error) => {
        $('bmConversationList').innerHTML = `<div class="bm-error">${escapeHtml(error.message)}</div>`;
    });
    window.setInterval(poll, 15000);
})();
