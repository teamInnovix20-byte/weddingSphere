// ---------------------------------------------------------
// Studio colour picker
// ---------------------------------------------------------
// Curated swatches + hex field + native picker, all writing through a single
// hidden [data-path] input so the schema serialiser and autosave stay untouched.

const normalizeHex = (raw) => {
    let value = String(raw ?? '').trim().toLowerCase();

    if (/^[0-9a-f]{6}$/.test(value)) value = `#${value}`;

    if (/^#[0-9a-f]{3}$/.test(value)) {
        value = `#${value[1]}${value[1]}${value[2]}${value[2]}${value[3]}${value[3]}`;
    }

    return /^#[0-9a-f]{6}$/.test(value) ? value : null;
};

const closeAll = (except) => {
    document.querySelectorAll('[data-color-field]').forEach((field) => {
        if (field === except) return;
        const popover = field.querySelector('[data-color-popover]');
        const trigger = field.querySelector('[data-color-trigger]');
        if (popover) popover.hidden = true;
        trigger?.setAttribute('aria-expanded', 'false');
    });
};

const fields = new Map();

document.querySelectorAll('[data-color-field]').forEach((field) => {
    const hidden = field.querySelector('[data-color-value]');
    const trigger = field.querySelector('[data-color-trigger]');
    const popover = field.querySelector('[data-color-popover]');
    const swatch = field.querySelector('[data-color-swatch]');
    const hexLabel = field.querySelector('[data-color-hex]');
    const text = field.querySelector('[data-color-text]');
    const native = field.querySelector('[data-color-native]');

    if (!hidden || !trigger || !popover) return;

    const current = () => normalizeHex(hidden.value) || '#000000';

    const sync = (raw, { notify = true } = {}) => {
        const value = normalizeHex(raw) || current();

        hidden.value = value;
        if (swatch) swatch.style.background = value;
        if (hexLabel) hexLabel.textContent = value;
        if (native) native.value = value;
        if (text && document.activeElement !== text) text.value = value;

        // Re-use the editor's existing autosave listeners.
        if (notify) hidden.dispatchEvent(new Event('input', { bubbles: true }));
    };

    const open = (state) => {
        if (state) {
            closeAll(field);
            const rect = trigger.getBoundingClientRect();
            const flip = rect.left + 260 > window.innerWidth;
            popover.classList.toggle('right-0', flip);
            popover.classList.toggle('left-0', !flip);
        }

        popover.hidden = !state;
        trigger.setAttribute('aria-expanded', String(state));
    };

    trigger.addEventListener('click', () => open(popover.hidden));

    field.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        open(false);
        trigger.focus();
    });

    field.querySelectorAll('[data-color-option]').forEach((option) => {
        option.addEventListener('click', () => sync(option.dataset.colorOption));
    });

    text?.addEventListener('input', () => {
        const value = normalizeHex(text.value);
        if (value) sync(value, { notify: false });
    });

    text?.addEventListener('change', () => {
        sync(text.value);
        text.value = current();
    });

    text?.addEventListener('blur', () => {
        text.value = current();
    });

    native?.addEventListener('input', () => sync(native.value));
    native?.addEventListener('change', () => sync(native.value));

    fields.set(hidden.dataset.path, { sync });
});

document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-color-field]')) closeAll(null);
});

// Curated palette shortcuts in invitation-studio.js update the picker too.
window.__STUDIO_COLOR__ = {
    set(path, raw) {
        fields.get(path)?.sync(raw);
    },
};
