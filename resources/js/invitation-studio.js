// ---------------------------------------------------------
// Digital Invitation Studio — autosave and live preview
// ---------------------------------------------------------
import './studio-color.js';

(() => {
    const form = document.getElementById('studio-form');
    if (!form) return;

    const config = window.__INVITATION_STUDIO__ || {};
    const statusEl = document.getElementById('studio-save-status');
    const iframe = document.getElementById('studio-preview');
    const frameWrap = document.getElementById('preview-frame-wrap');
    const token = form.querySelector('input[name="_token"]')?.value || '';
    const saveUrl = form.dataset.draftUrl || config.draftUrl;
    const previewUrl = form.dataset.previewUrl || config.previewUrl;
    const assetsUrl = form.dataset.assetsUrl || config.assetsUrl;
    const blocksUrl = config.blocksUrl;
    const previewPartyUrl = form.dataset.previewParty || config.previewPartyUrl || '';

    let timer = null;
    let saving = false;
    let queued = false;

    const setStatus = (text, tone = 'success') => {
        if (!statusEl) return;
        const palette = {
            success: 'bg-[#eaf3ec] text-[#2f7544]',
            warning: 'bg-[#fdf1d6] text-[#7a5a14]',
            error: 'bg-[#fde3e3] text-[#a53648]',
        };
        statusEl.className = `inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[10px] font-medium ${palette[tone] || palette.success}`;
        statusEl.innerHTML = `<span class="size-1.5 rounded-full ${tone === 'error' ? 'bg-[#c43d4b]' : tone === 'warning' ? 'bg-[#d4a24a]' : 'bg-[#2f9e5b]'}"></span> ${text}`;
    };

    const setDeep = (root, parts, value) => {
        let node = root;

        parts.forEach((part, index) => {
            if (index === parts.length - 1) {
                node[part] = value;
                return;
            }

            const nextIsIndex = /^\d+$/.test(parts[index + 1]);

            if (node[part] === undefined || typeof node[part] !== 'object') {
                node[part] = nextIsIndex ? [] : {};
            }

            node = node[part];
        });
    };

    const compact = (value) => {
        if (Array.isArray(value)) {
            return value.filter((entry) => entry !== undefined && entry !== null);
        }

        if (value && typeof value === 'object') {
            return Object.keys(value)
                .sort((a, b) => Number(a) - Number(b))
                .map((key) => value[key])
                .filter((entry) => entry !== undefined && entry !== null);
        }

        return [];
    };

    const buildSchema = () => {
        const raw = {};

        form.querySelectorAll('[data-path]').forEach((element) => {
            const type = element.dataset.type || 'string';
            let value;

            if (element.type === 'checkbox') {
                value = element.checked;
            } else if (type === 'number') {
                value = element.value === '' ? null : Number(element.value);
            } else {
                value = element.value;
            }

            setDeep(raw, element.dataset.path.split('.'), value);
        });

        const blocks = [];

        document.querySelectorAll('[data-block-id]').forEach((element) => {
            const id = element.dataset.blockId;
            const entry = raw.blocks?.[id] || {};
            const props = entry.props || {};

            props.items = compact(props.items);
            props.swatches = compact(props.swatches);

            blocks.push({
                id,
                type: element.dataset.blockType,
                visible: Boolean(entry.visible),
                settings: entry.settings || {},
                props,
            });
        });

        return {
            theme: raw.theme || {},
            rsvp: raw.rsvp || {},
            blocks,
        };
    };

    const refreshPreview = (preserveScroll = true) => {
        if (!iframe || !previewUrl) return;

        // Keep the preview where the couple was looking, so autosaves don't
        // yank them back to the top of a long invitation.
        let offset = 0;

        if (preserveScroll) {
            try {
                offset = iframe.contentWindow?.scrollY || 0;
            } catch (error) {
                offset = 0;
            }
        }

        iframe.addEventListener('load', () => {
            try {
                iframe.contentWindow?.scrollTo(0, offset);
            } catch (error) {
                // Preview origin unavailable — ignore.
            }
        }, { once: true });

        iframe.src = `${previewUrl}?t=${Date.now()}`;
    };

    const saveNow = async (reason = 'auto') => {
        if (saving) {
            queued = true;
            return;
        }

        saving = true;
        setStatus('Saving…', 'warning');

        try {
            const response = await fetch(saveUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify({ schema: buildSchema() }),
            });

            if (!response.ok) {
                const payload = await response.json().catch(() => ({}));
                const firstError = payload.errors ? Object.values(payload.errors).flat()[0] : payload.message;
                setStatus(firstError || 'Could not save', 'error');
                return;
            }

            const payload = await response.json();
            const savedAt = payload.saved_at ? new Date(payload.saved_at) : new Date();
            setStatus(`Saved ${savedAt.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`);
            dirty = false;
            refreshPreview();

            if (reason === 'manual' && window.showToast) {
                window.showToast('Draft saved');
            }
        } catch (error) {
            setStatus('Network error — retry', 'error');
        } finally {
            saving = false;

            if (queued) {
                queued = false;
                saveNow('auto');
            }
        }
    };

    const scheduleSave = () => {
        clearTimeout(timer);
        setStatus('Unsaved changes…', 'warning');
        timer = setTimeout(() => saveNow('auto'), 750);
    };

    form.addEventListener('input', scheduleSave);
    form.addEventListener('change', scheduleSave);
    form.addEventListener('submit', (event) => event.preventDefault());

    document.querySelector('[data-save-draft]')?.addEventListener('click', () => saveNow('manual'));
    document.querySelector('[data-refresh-preview]')?.addEventListener('click', () => refreshPreview(false));

    document.querySelector('[data-open-preview]')?.addEventListener('click', () => {
        window.open(previewPartyUrl || previewUrl, '_blank', 'noopener');
    });

    // Device preview width
    document.querySelectorAll('[data-device]').forEach((button) => {
        button.addEventListener('click', () => {
            document.querySelectorAll('[data-device]').forEach((other) => {
                const on = other === button;
                other.classList.toggle('bg-white', on);
                other.classList.toggle('text-ink', on);
                other.classList.toggle('shadow-2xs', on);
                other.classList.toggle('text-muted', !on);
            });

            if (frameWrap) {
                frameWrap.style.maxWidth = button.dataset.device === 'mobile' ? '390px' : '100%';
            }
        });
    });

    // Curated palette shortcuts
    document.querySelectorAll('[data-palette]').forEach((button) => {
        button.addEventListener('click', () => {
            let palette = {};

            try {
                palette = JSON.parse(button.dataset.palette || '{}');
            } catch (error) {
                return;
            }

            ['accent', 'ink', 'background', 'soft', 'metallic'].forEach((key) => {
                if (!palette[key]) return;

                if (window.__STUDIO_COLOR__) {
                    window.__STUDIO_COLOR__.set(`theme.palette.${key}`, palette[key]);
                } else {
                    const input = form.querySelector(`[data-path="theme.palette.${key}"]`);
                    if (input) input.value = palette[key];
                }
            });

            scheduleSave();
        });
    });

    // Repeater rows
    document.addEventListener('click', (event) => {
        const add = event.target.closest('[data-add-repeater]');

        if (add) {
            const repeater = add.closest('[data-repeater]');
            const template = repeater?.querySelector('template[data-repeater-template]');
            const items = repeater?.querySelector('[data-repeater-items]');

            if (template && items) {
                const html = template.innerHTML.replaceAll('__INDEX__', String(Date.now()));
                items.insertAdjacentHTML('beforeend', html);
                scheduleSave();
            }

            return;
        }

        const remove = event.target.closest('[data-remove-repeater]');

        if (remove) {
            remove.closest('[data-repeater-item]')?.remove();
            scheduleSave();
        }
    });

    // Image uploads inside asset fields
    document.addEventListener('change', async (event) => {
        const input = event.target.closest('[data-asset-upload]');
        if (!input || !input.files || !input.files[0]) return;

        const field = input.closest('[data-asset-field]');
        const hidden = field?.querySelector('input[type="hidden"][data-path]');
        const preview = field?.querySelector('[data-asset-preview]');

        const body = new FormData();
        body.append('image', input.files[0]);

        setStatus('Uploading image…', 'warning');

        try {
            const response = await fetch(assetsUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body,
            });

            if (!response.ok) {
                setStatus('Image upload failed', 'error');
                return;
            }

            const asset = await response.json();
            if (hidden) hidden.value = asset.id;
            if (preview) {
                preview.innerHTML = `<img src="${asset.url}" alt="" class="h-20 w-full rounded-lg object-cover">`;
            }
            scheduleSave();
        } catch (error) {
            setStatus('Image upload failed', 'error');
        }
    });

    // Server-side block + preset actions
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-action-url]');
        if (!button) return;

        event.preventDefault();

        const method = button.dataset.method || 'POST';
        const payload = button.dataset.payload ? JSON.parse(button.dataset.payload) : null;

        button.disabled = true;
        setStatus('Updating…', 'warning');

        try {
            await fetch(button.dataset.actionUrl, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: payload ? JSON.stringify(payload) : undefined,
            });

            window.location.reload();
        } catch (error) {
            setStatus('Update failed', 'error');
            button.disabled = false;
        }
    });

    // Add block
    document.querySelector('[data-add-block]')?.addEventListener('click', async () => {
        const select = document.getElementById('add-block-type');
        if (!select || !blocksUrl) return;

        setStatus('Adding block…', 'warning');

        try {
            await fetch(blocksUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify({ type: select.value }),
            });

            window.location.reload();
        } catch (error) {
            setStatus('Could not add block', 'error');
        }
    });

    // Collapsible block cards — the open/closed state is remembered per block.
    const COLLAPSE_KEY = 'ws-studio-collapsed-blocks';
    let collapsedBlocks = [];

    try {
        collapsedBlocks = JSON.parse(localStorage.getItem(COLLAPSE_KEY) || '[]');
    } catch (error) {
        collapsedBlocks = [];
    }

    if (!Array.isArray(collapsedBlocks)) collapsedBlocks = [];

    const applyBlockState = (button, collapsed) => {
        const card = button.closest('[data-block-id]');
        if (!card) return;

        card.querySelector('[data-block-body]')?.classList.toggle('hidden', collapsed);
        card.querySelector('[data-block-chevron]')?.classList.toggle('-rotate-90', collapsed);
        button.setAttribute('aria-expanded', String(!collapsed));
    };

    const rememberBlockState = (card, collapsed) => {
        const id = card?.dataset.blockId;
        if (!id) return;

        collapsedBlocks = collapsedBlocks.filter((entry) => entry !== id);
        if (collapsed) collapsedBlocks.push(id);

        try {
            localStorage.setItem(COLLAPSE_KEY, JSON.stringify(collapsedBlocks));
        } catch (error) {
            // Storage unavailable — collapsing still works for this session.
        }
    };

    document.querySelectorAll('[data-block-toggle]').forEach((button) => {
        const card = button.closest('[data-block-id]');

        if (card?.dataset.blockId && collapsedBlocks.includes(card.dataset.blockId)) {
            applyBlockState(button, true);
        }

        button.addEventListener('click', () => {
            const collapsed = !card?.querySelector('[data-block-body]')?.classList.contains('hidden');
            applyBlockState(button, collapsed);
            rememberBlockState(card, collapsed);
        });
    });

    // Warning before leaving with unsaved edits
    let dirty = false;
    form.addEventListener('input', () => { dirty = true; });
    form.addEventListener('change', () => { dirty = true; });

    window.addEventListener('beforeunload', (event) => {
        if (!dirty || saving) return;
        event.preventDefault();
        event.returnValue = '';
    });

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-save-draft]')) dirty = false;
    });
})();
