// ---------------------------------------------------------
// Artisan chat: floating messenger dock + full Messages pages
// ---------------------------------------------------------
(() => {
    const MAX_FILES = 3;
    const MAX_SIZE = 10 * 1024 * 1024;
    const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    const formatSize = (bytes) => {
        const n = Math.max(0, Number(bytes) || 0);
        if (n >= 1048576) return `${(n / 1048576).toFixed(1)} MB`;
        if (n >= 1024) return `${Math.round(n / 1024)} KB`;
        return `${n} B`;
    };

    const showFormError = (form, message) => {
        const el = form?.querySelector('[data-chat-form-error]');
        if (!el) return;
        el.textContent = message || '';
        el.classList.toggle('hidden', !message);
    };

    const getSelectedFiles = (form) => {
        const input = form?.querySelector('[data-chat-file-input]');
        return input && input.files ? Array.from(input.files) : [];
    };

    const validateComposer = (form) => {
        if (!form) return 'Message form not found.';
        const body = (form.querySelector('[data-chat-body]')?.value || '').trim();
        const files = getSelectedFiles(form);

        if (body.length > 4000) return 'Messages can be at most 4,000 characters.';
        if (body === '' && files.length === 0) return 'Please write a message or attach a file.';
        if (files.length > MAX_FILES) return 'Attach at most 3 files per message.';

        for (const file of files) {
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (!ALLOWED_EXTENSIONS.includes(ext)) {
                return 'Attachments must be JPG, PNG, WebP or PDF files.';
            }
            if (file.size > MAX_SIZE) {
                return 'Each attachment can be at most 10 MB.';
            }
        }

        return null;
    };

    const renderAttachmentChips = (form) => {
        const wrap = form?.querySelector('[data-chat-attachment-chips]');
        const input = form?.querySelector('[data-chat-file-input]');
        if (!wrap || !input) return;

        const files = input.files ? Array.from(input.files) : [];
        wrap.innerHTML = '';
        wrap.classList.toggle('hidden', files.length === 0);

        files.forEach((file, index) => {
            const chip = document.createElement('span');
            chip.className = 'inline-flex max-w-full items-center gap-1.5 rounded-lg border border-line bg-white px-2 py-1 text-[10px] font-medium text-muted';

            const name = document.createElement('span');
            name.className = 'max-w-[140px] truncate text-ink';
            name.textContent = file.name;

            const size = document.createElement('span');
            size.className = 'shrink-0 text-muted-2';
            size.textContent = formatSize(file.size);

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'shrink-0 text-muted transition hover:text-wine';
            remove.setAttribute('data-chat-remove-file', String(index));
            remove.setAttribute('aria-label', `Remove ${file.name}`);
            remove.textContent = '×';

            chip.append(name, size, remove);
            wrap.appendChild(chip);
        });
    };

    // Shared file / composer interactions (dock and full page)
    document.addEventListener('change', (e) => {
        const input = e.target.closest?.('[data-chat-file-input]');
        if (!input) return;
        const form = input.closest('[data-chat-form]');
        if (!form) return;

        renderAttachmentChips(form);
        const error = validateComposer(form);
        // Do not show "write a message" before the user has typed while picking files.
        if (error && error !== 'Please write a message or attach a file.') {
            showFormError(form, error);
        } else {
            showFormError(form, '');
        }
    });

    document.addEventListener('click', (e) => {
        const remove = e.target.closest?.('[data-chat-remove-file]');
        if (!remove) return;
        e.preventDefault();
        const form = remove.closest('[data-chat-form]');
        const input = form?.querySelector('[data-chat-file-input]');
        if (!form || !input) return;

        const index = parseInt(remove.getAttribute('data-chat-remove-file') || '-1', 10);
        try {
            const dt = new DataTransfer();
            Array.from(input.files || []).forEach((file, i) => {
                if (i !== index) dt.items.add(file);
            });
            input.files = dt.files;
            renderAttachmentChips(form);
            showFormError(form, '');
        } catch (error) {
            input.value = '';
            renderAttachmentChips(form);
        }
    });

    document.addEventListener('input', (e) => {
        const textarea = e.target.closest?.('[data-chat-body]');
        if (!textarea) return;
        textarea.style.height = 'auto';
        textarea.style.height = `${Math.min(textarea.scrollHeight, 112)}px`;
        const form = textarea.closest('[data-chat-form]');
        if (form) showFormError(form, '');
    });

    document.addEventListener('keydown', (e) => {
        const textarea = e.target.closest?.('[data-chat-body]');
        if (!textarea || e.key !== 'Enter' || e.shiftKey || e.isComposing) return;
        const form = textarea.closest('[data-chat-form]');
        if (!form) return;
        e.preventDefault();
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        }
    });

    document.addEventListener('submit', (e) => {
        const form = e.target.closest?.('[data-chat-form]');
        if (!form || form.closest('[data-chat-dock]')) return;
        const error = validateComposer(form);
        if (error) {
            e.preventDefault();
            showFormError(form, error);
        }
    });

    const chatUrlFor = (template, id) => String(template || '').replace('__ID__', encodeURIComponent(String(id)));

    const chatFetchJson = async (url, options = {}) => {
        const { headers: optionHeaders, ...rest } = options;

        const response = await fetch(url, {
            credentials: 'same-origin',
            cache: 'no-store',
            ...rest,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(optionHeaders || {}),
            },
        });

        let data = null;
        try {
            data = await response.json();
        } catch (error) {
            data = null;
        }

        return { response, data };
    };

    // Full Messages pages: search, async sending and live polling
    document.querySelectorAll('[data-chat-page]').forEach((page) => {
        const search = page.querySelector('[data-chat-page-search]');
        const list = page.querySelector('[data-chat-page-list]');

        const applyListSearch = () => {
            if (!list) return;
            const q = (search?.value || '').trim().toLowerCase();
            list.querySelectorAll('[data-chat-conversation]').forEach((row) => {
                const haystack = row.getAttribute('data-chat-search') || row.textContent.toLowerCase();
                row.classList.toggle('hidden', q !== '' && !haystack.includes(q));
            });
        };

        if (search && list) {
            search.addEventListener('input', applyListSearch);
        }

        page.querySelectorAll('[data-chat-messages]').forEach((box) => {
            box.scrollTop = box.scrollHeight;
        });

        const csrf = page.dataset.csrf || '';
        const liveUrl = page.dataset.liveUrl || '';
        const listUrl = page.dataset.listUrl || '';
        const threadTemplate = page.dataset.threadUrlTemplate || '';
        const readTemplate = page.dataset.readUrlTemplate || '';
        const initialConversationId = parseInt(page.dataset.conversationId, 10) || 0;

        const state = {
            conversationId: initialConversationId || null,
            latestMessageId: parseInt(page.dataset.latestMessageId, 10) || 0,
        };

        const totalBadge = page.querySelector('[data-chat-page-total]');

        const applyTotal = (count) => {
            if (!totalBadge || typeof count !== 'number') return;
            totalBadge.textContent = String(Math.max(0, count));
        };

        const applyUnread = (unread, countLabel) => {
            const count = Math.max(0, parseInt(unread, 10) || 0);
            const label = countLabel || (count > 99 ? '99+' : String(count));

            document.querySelectorAll('[data-chat-nav-badge]').forEach((el) => {
                el.textContent = label;
                el.classList.toggle('hidden', count === 0);
            });
        };

        const applyListHtml = (html) => {
            if (!list || typeof html !== 'string') return;
            list.innerHTML = html;
            applyListSearch();
        };

        let listInFlight = false;
        const refreshList = async () => {
            if (!listUrl || document.hidden || listInFlight || state.conversationId) return;
            listInFlight = true;
            try {
                const { response, data } = await chatFetchJson(listUrl);
                if (!response.ok || !data) return;
                applyListHtml(data.html);
                applyUnread(data.unread, data.count_label);
                applyTotal(data.count);
            } catch (error) {
                // Non-fatal; next tick retries.
            } finally {
                listInFlight = false;
            }
        };

        let readInFlight = false;
        const markRead = async (id) => {
            if (!readTemplate || readInFlight) return;
            readInFlight = true;
            try {
                const { response, data } = await chatFetchJson(chatUrlFor(readTemplate, id), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf },
                });
                if (!response.ok || !data) return;
                applyUnread(data.unread, data.count_label);
                applyTotal(data.count);
                if (data.list_html) applyListHtml(data.list_html);
            } catch (error) {
                // Non-fatal.
            } finally {
                readInFlight = false;
            }
        };

        let threadInFlight = false;
        const refreshThread = async () => {
            if (!threadTemplate || !state.conversationId || document.hidden || threadInFlight) return;
            const id = state.conversationId;
            threadInFlight = true;
            try {
                const { response, data } = await chatFetchJson(chatUrlFor(threadTemplate, id));
                if (!response.ok || !data) return;
                if (state.conversationId !== id) return;

                const latest = parseInt(data.latest_message_id, 10) || 0;
                const box = page.querySelector('[data-chat-messages]');

                if (latest !== Number(state.latestMessageId || 0)) {
                    const stick = box ? (box.scrollHeight - box.scrollTop - box.clientHeight < 80) : false;
                    if (box) box.innerHTML = data.messages_html || '';
                    state.latestMessageId = latest;
                    page.dataset.latestMessageId = String(latest);
                    if (box && stick) box.scrollTop = box.scrollHeight;
                } else {
                    state.latestMessageId = Math.max(state.latestMessageId, latest);
                }

                applyUnread(data.unread, data.count_label);
                applyTotal(data.count);
                if (data.list_html) applyListHtml(data.list_html);

                if (Number(data.unread_in_conversation || 0) > 0) {
                    markRead(id);
                }
            } catch (error) {
                // Non-fatal; next tick retries.
            } finally {
                threadInFlight = false;
            }
        };

        let liveInFlight = false;
        const pollLive = async () => {
            if (!liveUrl || document.hidden || liveInFlight) return;
            liveInFlight = true;
            try {
                const { response, data } = await chatFetchJson(liveUrl);
                if (response.ok && data) applyUnread(data.unread, data.count_label);
            } catch (error) {
                // Non-fatal.
            } finally {
                liveInFlight = false;
            }
        };

        // Async message sending keeps the active thread fresh without a reload.
        let sending = false;
        page.addEventListener('submit', async (e) => {
            const form = e.target.closest?.('[data-chat-form]');
            if (!form || !page.contains(form) || form.closest('[data-chat-dock]')) return;
            e.preventDefault();
            if (sending) return;

            const error = validateComposer(form);
            if (error) {
                showFormError(form, error);
                return;
            }
            showFormError(form, '');

            const isDraft = Boolean(form.closest('[data-chat-draft]'));
            const submitButton = form.querySelector('[data-chat-submit]');
            if (submitButton) submitButton.disabled = true;
            sending = true;

            try {
                const formData = new FormData(form);
                const action = form.getAttribute('action') || '';
                const { response, data } = await chatFetchJson(action, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-CSRF-TOKEN': csrf },
                });

                if (response.status === 422) {
                    let message = data?.message || 'Please check your message.';
                    const errors = data?.errors || {};
                    const firstKey = Object.keys(errors)[0];
                    if (firstKey && Array.isArray(errors[firstKey]) && errors[firstKey][0]) {
                        message = errors[firstKey][0];
                    }
                    showFormError(form, message);
                    if (submitButton) submitButton.disabled = false;
                    return;
                }

                if (!response.ok || !data) {
                    showFormError(form, data?.message || 'Could not send your message. Please try again.');
                    if (submitButton) submitButton.disabled = false;
                    return;
                }

                const conversationId = parseInt(data.conversation_id, 10) || 0;

                if (isDraft) {
                    const url = new URL(window.location.href);
                    ['vendor', 'couple', 'inquiry', 'booking'].forEach((key) => url.searchParams.delete(key));
                    url.searchParams.set('conversation', String(conversationId));
                    window.location.assign(url.toString());
                    return;
                }

                const box = page.querySelector('[data-chat-messages]');
                if (box && data.messages_html) box.innerHTML = data.messages_html;

                state.latestMessageId = parseInt(data.latest_message_id, 10) || state.latestMessageId;
                page.dataset.latestMessageId = String(state.latestMessageId);

                if (data.list_html) applyListHtml(data.list_html);
                applyUnread(data.unread, data.count_label);
                applyTotal(data.count);

                form.reset();
                renderAttachmentChips(form);
                showFormError(form, '');
                const textarea = form.querySelector('[data-chat-body]');
                if (textarea) textarea.style.height = '';
                if (box) box.scrollTop = box.scrollHeight;
                textarea?.focus();
            } catch (error) {
                showFormError(form, 'Could not send your message. Please try again.');
            } finally {
                sending = false;
                if (submitButton) submitButton.disabled = false;
            }
        });

        // Active thread 4s, list 10s, unread total 30s. Paused while hidden.
        setInterval(pollLive, 30000);
        setInterval(() => {
            if (state.conversationId) {
                refreshThread();
            } else {
                refreshList();
            }
        }, state.conversationId ? 4000 : 10000);

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) return;
            pollLive();
            if (state.conversationId) {
                refreshThread();
            } else {
                refreshList();
            }
        });
        window.addEventListener('focus', () => {
            if (document.hidden) return;
            if (state.conversationId) {
                refreshThread();
            } else {
                refreshList();
            }
        });
    });

    // Floating dock (one popup, switches views inside the same panel)
    document.querySelectorAll('[data-chat-dock]').forEach((dock) => {
        const panel = dock.querySelector('[data-chat-dock-panel]');
        const launcher = dock.querySelector('[data-chat-dock-launcher]');
        const closeButton = dock.querySelector('[data-chat-dock-close]');
        const listView = dock.querySelector('[data-chat-dock-list-view]');
        const threadView = dock.querySelector('[data-chat-dock-thread-view]');
        const listContainer = listView?.querySelector('[data-chat-list]');
        const searchInput = dock.querySelector('[data-chat-dock-search]');
        const badge = launcher?.querySelector('[data-chat-dock-badge]');
        const totalBadge = dock.querySelector('[data-chat-dock-total]');

        if (!panel || !launcher || !listView || !threadView) return;

        const portal = dock.dataset.portal || 'couple';
        const csrf = dock.dataset.csrf || '';
        const liveUrl = dock.dataset.liveUrl || '';
        const listUrl = dock.dataset.listUrl || '';
        const threadTemplate = dock.dataset.threadUrlTemplate || '';
        const draftUrl = dock.dataset.draftUrl || '';
        const readTemplate = dock.dataset.readUrlTemplate || '';
        const storageKey = `ws_chat_dock_${portal}`;

        const urlFor = (template, id) => template.replace('__ID__', encodeURIComponent(String(id)));

        const state = {
            open: false,
            mode: 'list',
            conversationId: null,
            draft: null,
            latestMessageId: 0,
        };

        try {
            const raw = sessionStorage.getItem(storageKey);
            if (raw) {
                const saved = JSON.parse(raw);
                if (saved && typeof saved === 'object') {
                    state.open = Boolean(saved.open);
                    state.mode = ['list', 'thread', 'draft'].includes(saved.mode) ? saved.mode : 'list';
                    state.conversationId = saved.conversationId ? parseInt(saved.conversationId, 10) || null : null;
                    state.draft = saved.draft && typeof saved.draft === 'object' ? saved.draft : null;
                }
            }
        } catch (error) {
            // Storage may be unavailable; continue with in-memory state.
        }

        const persist = () => {
            try {
                sessionStorage.setItem(storageKey, JSON.stringify({
                    open: state.open,
                    mode: state.mode,
                    conversationId: state.conversationId,
                    draft: state.draft,
                }));
            } catch (error) {
                // Ignore storage failures.
            }
        };

        const fetchJson = chatFetchJson;

        const applyUnread = (unread, countLabel) => {
            const count = Math.max(0, parseInt(unread, 10) || 0);
            const label = countLabel || (count > 99 ? '99+' : String(count));

            if (badge) {
                badge.textContent = label;
                badge.classList.toggle('hidden', count === 0);
            }

            document.querySelectorAll('[data-chat-nav-badge]').forEach((el) => {
                el.textContent = label;
                el.classList.toggle('hidden', count === 0);
            });

            launcher.setAttribute(
                'aria-label',
                count > 0 ? `Open messages (${count} unread)` : 'Open messages'
            );
        };

        const applyTotal = (count) => {
            if (!totalBadge || typeof count !== 'number') return;
            totalBadge.textContent = String(count);
            totalBadge.classList.toggle('hidden', count <= 0);
        };

        const applyListSearch = () => {
            if (!listContainer) return;
            const q = (searchInput?.value || '').trim().toLowerCase();
            listContainer.querySelectorAll('[data-chat-conversation]').forEach((row) => {
                const haystack = row.getAttribute('data-chat-search') || row.textContent.toLowerCase();
                row.classList.toggle('hidden', q !== '' && !haystack.includes(q));
            });
        };

        const applyListHtml = (html) => {
            if (!listContainer || typeof html !== 'string') return;
            listContainer.innerHTML = html;
            applyListSearch();
        };

        const setModeVisual = (mode) => {
            const isList = mode === 'list';
            listView.classList.toggle('hidden', !isList);
            listView.classList.toggle('flex', isList);
            threadView.classList.toggle('hidden', isList);
            threadView.classList.toggle('flex', !isList);
        };

        const setOpen = (open) => {
            state.open = Boolean(open);
            panel.classList.toggle('hidden', !state.open);
            panel.classList.toggle('flex', state.open);
            launcher.classList.toggle('hidden', state.open);
            launcher.setAttribute('aria-expanded', String(state.open));
            persist();
        };

        const showNotice = (message) => {
            const text = message || 'That action could not be completed.';
            if (typeof window.showToast === 'function') {
                window.showToast(text, 'info');
            } else {
                window.alert(text);
            }
        };

        const scrollMessages = () => {
            const box = threadView.querySelector('[data-chat-messages]');
            if (box) box.scrollTop = box.scrollHeight;
        };

        let listInFlight = false;
        const refreshList = async () => {
            if (!listUrl || !state.open || state.mode !== 'list' || document.hidden || listInFlight) return;
            listInFlight = true;
            try {
                const { response, data } = await fetchJson(listUrl);
                if (!response.ok || !data) return;
                applyListHtml(data.html);
                applyUnread(data.unread, data.count_label);
                applyTotal(parseInt(data.count, 10) || 0);
            } catch (error) {
                // Non-fatal; next poll retries.
            } finally {
                listInFlight = false;
            }
        };

        let readInFlight = false;
        const markRead = async (id) => {
            if (!readTemplate || readInFlight) return;
            readInFlight = true;
            try {
                const { response, data } = await fetchJson(urlFor(readTemplate, id), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf },
                });
                if (!response.ok || !data) return;
                applyUnread(data.unread, data.count_label);
                applyTotal(data.count);
                if (data.list_html && Number(state.conversationId) === Number(id)) {
                    applyListHtml(data.list_html);
                }
            } catch (error) {
                // Non-fatal.
            } finally {
                readInFlight = false;
            }
        };

        let threadLoading = false;
        const loadThread = async (id, { initial = true } = {}) => {
            if (!threadTemplate || id === null || id === undefined) return;
            if (!initial) {
                if (!state.open || state.mode !== 'thread' || Number(state.conversationId) !== Number(id) || document.hidden || threadLoading) {
                    return;
                }
            }

            if (initial) {
                state.mode = 'thread';
                state.conversationId = parseInt(id, 10) || null;
                state.draft = null;
                state.latestMessageId = 0;
                setModeVisual('thread');
                threadView.innerHTML = '<div class="flex h-full items-center justify-center gap-2 text-[11.5px] text-muted"><span class="size-2 animate-pulse rounded-full bg-wine"></span> Loading conversation...</div>';
                persist();
            }

            threadLoading = true;
            try {
                const { response, data } = await fetchJson(urlFor(threadTemplate, id));
                if (!response.ok || !data) {
                    if (initial) {
                        showNotice(data?.message || 'Unable to open that conversation.');
                        showList();
                    }
                    return;
                }

                if (Number(state.conversationId) !== Number(id) || state.mode !== 'thread') return;

                const latest = parseInt(data.latest_message_id, 10) || 0;

                if (initial) {
                    threadView.innerHTML = data.html || '';
                } else if (latest !== Number(state.latestMessageId || 0)) {
                    const box = threadView.querySelector('[data-chat-messages]');
                    if (box) {
                        const stick = box.scrollHeight - box.scrollTop - box.clientHeight < 80;
                        box.innerHTML = data.messages_html || '';
                        if (stick) box.scrollTop = box.scrollHeight;
                    }
                }

                state.latestMessageId = Math.max(state.latestMessageId, latest);
                applyUnread(data.unread, data.count_label);
                applyTotal(data.count);
                if (data.list_html) applyListHtml(data.list_html);
                if (initial) scrollMessages();

                if (Number(data.unread_in_conversation || 0) > 0) {
                    markRead(id);
                }
            } catch (error) {
                if (initial) {
                    showNotice('Unable to open that conversation.');
                    showList();
                }
            } finally {
                threadLoading = false;
            }
        };

        const openDraft = async (params) => {
            if (!draftUrl) return;

            setOpen(true);
            state.mode = 'draft';
            state.conversationId = null;
            state.draft = { ...params };
            state.latestMessageId = 0;
            setModeVisual('thread');
            threadView.innerHTML = '<div class="flex h-full items-center justify-center gap-2 text-[11.5px] text-muted"><span class="size-2 animate-pulse rounded-full bg-wine"></span> Starting conversation...</div>';
            persist();

            const query = new URLSearchParams();
            Object.entries(params || {}).forEach(([key, value]) => {
                if (value !== null && value !== undefined && value !== '') {
                    query.set(key, value);
                }
            });

            try {
                const { response, data } = await fetchJson(`${draftUrl}?${query.toString()}`);
                if (!response.ok || !data) {
                    const message = data?.message || 'This chat cannot be started.';
                    showNotice(message);
                    showList();
                    return;
                }

                if (state.mode !== 'draft' || JSON.stringify(state.draft) !== JSON.stringify(params)) return;

                const existingConversationId = parseInt(data.conversation_id, 10) || 0;
                if (existingConversationId > 0) {
                    state.mode = 'thread';
                    state.conversationId = existingConversationId;
                    state.draft = null;
                    state.latestMessageId = parseInt(data.latest_message_id, 10) || 0;
                    threadView.innerHTML = data.html || '';
                    setModeVisual('thread');
                    if (data.list_html) applyListHtml(data.list_html);
                    applyUnread(data.unread, data.count_label);
                    applyTotal(data.count);
                    scrollMessages();
                    persist();

                    if (Number(data.unread_in_conversation || 0) > 0) {
                        markRead(existingConversationId);
                    }
                    return;
                }

                threadView.innerHTML = data.html || '';
            } catch (error) {
                showNotice('This chat cannot be started.');
                showList();
            }
        };

        const showList = ({ refresh = true } = {}) => {
            state.mode = 'list';
            state.conversationId = null;
            state.draft = null;
            state.latestMessageId = 0;
            setModeVisual('list');
            persist();
            if (refresh) refreshList();
        };

        // Launcher always opens the Chats list.
        launcher.addEventListener('click', (e) => {
            e.preventDefault();
            showList({ refresh: false });
            setOpen(true);
            refreshList();
        });

        closeButton?.addEventListener('click', () => {
            setOpen(false);
        });

        dock.addEventListener('click', (e) => {
            if (e.target.closest('[data-chat-back]')) {
                e.preventDefault();
                showList();
                return;
            }

            const conversationLink = e.target.closest('[data-chat-conversation]');
            if (conversationLink && dock.contains(conversationLink)) {
                e.preventDefault();
                loadThread(conversationLink.getAttribute('data-chat-conversation'));
            }
        });

        searchInput?.addEventListener('input', applyListSearch);

        let sending = false;
        dock.addEventListener('submit', async (e) => {
            const form = e.target.closest?.('[data-chat-form]');
            if (!form || !dock.contains(form)) return;
            e.preventDefault();
            if (sending) return;

            const error = validateComposer(form);
            if (error) {
                showFormError(form, error);
                return;
            }
            showFormError(form, '');

            const submitButton = form.querySelector('[data-chat-submit]');
            if (submitButton) submitButton.disabled = true;
            sending = true;

            try {
                const formData = new FormData(form);
                const action = form.getAttribute('action') || '';
                const { response, data } = await fetchJson(action, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-CSRF-TOKEN': csrf },
                });

                if (response.status === 422) {
                    let message = data?.message || 'Please check your message.';
                    const errors = data?.errors || {};
                    const firstKey = Object.keys(errors)[0];
                    if (firstKey && Array.isArray(errors[firstKey]) && errors[firstKey][0]) {
                        message = errors[firstKey][0];
                    }
                    showFormError(form, message);
                    if (submitButton) submitButton.disabled = false;
                    return;
                }

                if (!response.ok || !data) {
                    showFormError(form, data?.message || 'Could not send your message. Please try again.');
                    if (submitButton) submitButton.disabled = false;
                    return;
                }

                const conversationId = parseInt(data.conversation_id, 10) || 0;
                state.mode = 'thread';
                state.conversationId = conversationId || state.conversationId;
                state.draft = null;
                state.latestMessageId = parseInt(data.latest_message_id, 10) || 0;

                if (data.html) {
                    threadView.innerHTML = data.html;
                } else if (data.messages_html) {
                    const box = threadView.querySelector('[data-chat-messages]');
                    if (box) box.innerHTML = data.messages_html;
                }

                setModeVisual('thread');
                if (data.list_html) applyListHtml(data.list_html);
                applyUnread(data.unread, data.count_label);
                applyTotal(data.count);
                scrollMessages();
                persist();
                threadView.querySelector('[data-chat-body]')?.focus();
            } catch (error) {
                showFormError(form, 'Could not send your message. Please try again.');
                if (submitButton) submitButton.disabled = false;
            } finally {
                sending = false;
            }
        });

        // Polling: unread total 30s, list 15s, active thread 4s. Paused while hidden.
        let liveInFlight = false;
        const pollLive = async () => {
            if (!liveUrl || document.hidden || liveInFlight) return;
            liveInFlight = true;
            try {
                const { response, data } = await fetchJson(liveUrl);
                if (response.ok && data) applyUnread(data.unread, data.count_label);
            } catch (error) {
                // Ignore; next tick retries.
            } finally {
                liveInFlight = false;
            }
        };

        const refreshCurrent = () => {
            if (document.hidden) return;
            pollLive();
            if (!state.open) return;
            if (state.mode === 'list') {
                refreshList();
            } else if (state.mode === 'thread' && state.conversationId) {
                loadThread(state.conversationId, { initial: false });
            }
        };

        setInterval(pollLive, 30000);
        setInterval(() => {
            if (state.open && state.mode === 'list') refreshList();
        }, 15000);
        setInterval(() => {
            if (state.open && state.mode === 'thread' && state.conversationId) {
                loadThread(state.conversationId, { initial: false });
            }
        }, 4000);

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) refreshCurrent();
        });
        window.addEventListener('focus', refreshCurrent);

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && state.open) {
                setOpen(false);
                launcher.focus();
            }
        });

        // Entry points elsewhere in the portals (vendor profile / vendor inquiries).
        document.addEventListener('click', (e) => {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

            const vendorTrigger = e.target.closest?.('[data-chat-open-vendor]');
            if (vendorTrigger) {
                e.preventDefault();
                openDraft({ vendor: vendorTrigger.getAttribute('data-chat-open-vendor') });
                return;
            }

            const coupleTrigger = e.target.closest?.('[data-chat-open-couple]');
            if (coupleTrigger) {
                e.preventDefault();
                const params = { couple: coupleTrigger.getAttribute('data-chat-open-couple') };
                const bookingId = coupleTrigger.getAttribute('data-chat-open-booking');
                const inquiryId = coupleTrigger.getAttribute('data-chat-open-inquiry');
                if (bookingId) params.booking = bookingId;
                if (inquiryId) params.inquiry = inquiryId;
                openDraft(params);
            }
        });

        // Restore open state / active chat for this browser session.
        if (state.open) {
            setOpen(true);
            if (state.mode === 'thread' && state.conversationId) {
                setModeVisual('thread');
                loadThread(state.conversationId, { initial: true });
            } else if (state.mode === 'draft' && state.draft) {
                openDraft(state.draft);
            } else {
                showList();
            }
        } else {
            setModeVisual('list');
            setOpen(false);
        }
    });
})();
