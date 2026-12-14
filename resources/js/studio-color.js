// ---------------------------------------------------------
// Studio colour picker
// ---------------------------------------------------------
// Fully in-app: curated swatches, a saturation/brightness square, a hue rail
// and a hex field. Everything writes through one hidden [data-path] input, so
// the schema serialiser and autosave stay untouched.

const clamp = (value) => Math.min(1, Math.max(0, value));

const hexToRgb = (hex) => [
    parseInt(hex.slice(1, 3), 16),
    parseInt(hex.slice(3, 5), 16),
    parseInt(hex.slice(5, 7), 16),
];

const rgbToHex = ([r, g, b]) => `#${[r, g, b]
    .map((channel) => Math.round(Math.min(255, Math.max(0, channel))).toString(16).padStart(2, '0'))
    .join('')}`;

const rgbToHsv = ([r, g, b]) => {
    const rr = r / 255;
    const gg = g / 255;
    const bb = b / 255;
    const max = Math.max(rr, gg, bb);
    const min = Math.min(rr, gg, bb);
    const delta = max - min;

    let h = 0;

    if (delta !== 0) {
        if (max === rr) h = 60 * (((gg - bb) / delta) % 6);
        else if (max === gg) h = 60 * ((bb - rr) / delta + 2);
        else h = 60 * ((rr - gg) / delta + 4);
    }

    if (h < 0) h += 360;

    return { h, s: max === 0 ? 0 : delta / max, v: max };
};

const hsvToRgb = (h, s, v) => {
    const c = v * s;
    const x = c * (1 - Math.abs(((h / 60) % 2) - 1));
    const m = v - c;

    let rgb;

    if (h < 60) rgb = [c, x, 0];
    else if (h < 120) rgb = [x, c, 0];
    else if (h < 180) rgb = [0, c, x];
    else if (h < 240) rgb = [0, x, c];
    else if (h < 300) rgb = [x, 0, c];
    else rgb = [c, 0, x];

    return rgb.map((channel) => (channel + m) * 255);
};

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

// Visible area a popover may occupy: the viewport minus any sticky/fixed chrome
// (the workspace topbar), so the panel never slides underneath it.
const visibleBounds = () => {
    const bounds = { top: 0, right: window.innerWidth, bottom: window.innerHeight, left: 0 };

    document
        .querySelectorAll('header, footer, [role="banner"], .sticky, .fixed')
        .forEach((node) => {
            const style = getComputedStyle(node);

            if (style.position !== 'sticky' && style.position !== 'fixed') return;
            if (style.display === 'none' || style.visibility === 'hidden') return;

            const rect = node.getBoundingClientRect();

            if (rect.width < 1 || rect.height > window.innerHeight * 0.6) return;

            if (rect.top <= 8 && rect.bottom > 0) {
                bounds.top = Math.max(bounds.top, rect.bottom);
            } else if (rect.bottom >= window.innerHeight - 8 && rect.top < window.innerHeight) {
                bounds.bottom = Math.min(bounds.bottom, rect.top);
            }
        });

    return bounds;
};

const fields = new Map();

document.querySelectorAll('[data-color-field]').forEach((field) => {
    const hidden = field.querySelector('[data-color-value]');
    const trigger = field.querySelector('[data-color-trigger]');
    const popover = field.querySelector('[data-color-popover]');
    const swatch = field.querySelector('[data-color-swatch]');
    const hexLabel = field.querySelector('[data-color-hex]');
    const text = field.querySelector('[data-color-text]');
    const sv = field.querySelector('[data-color-sv]');
    const svDot = field.querySelector('[data-color-sv-dot]');
    const hue = field.querySelector('[data-color-hue]');
    const hueDot = field.querySelector('[data-color-hue-dot]');

    if (!hidden || !trigger || !popover) return;

    const state = { h: 0, s: 0, v: 0 };
    let touched = false;

    const paintPicker = () => {
        if (sv) {
            sv.style.background = `linear-gradient(to top, #000, transparent), linear-gradient(to right, #fff, hsl(${state.h} 100% 50%))`;
            sv.setAttribute('aria-valuetext', hidden.value.toUpperCase());
        }

        if (svDot) {
            svDot.style.left = `${state.s * 100}%`;
            svDot.style.top = `${(1 - state.v) * 100}%`;
        }

        if (hueDot) hueDot.style.left = `${(state.h / 360) * 100}%`;
        if (hue) hue.setAttribute('aria-valuenow', String(Math.round(state.h)));
    };

    const write = (hex, { notify = true, syncText = true } = {}) => {
        hidden.value = hex;
        if (swatch) swatch.style.background = hex;
        if (hexLabel) hexLabel.textContent = hex;
        if (text && (syncText || document.activeElement !== text)) text.value = hex;
        if (notify) hidden.dispatchEvent(new Event('input', { bubbles: true }));
    };

    const fromHsv = ({ notify = true } = {}) => {
        paintPicker();
        write(rgbToHex(hsvToRgb(state.h, state.s, state.v)), { notify });
    };

    const fromHex = (raw, { notify = true, syncText = true } = {}) => {
        const hex = normalizeHex(raw);
        if (!hex) return false;

        const hsv = rgbToHsv(hexToRgb(hex));

        // Keep the last hue when the new colour is a grey, so the rail and
        // square don't snap back to red when brightness hits zero.
        if (hsv.s > 0) state.h = hsv.h;
        state.s = hsv.s;
        state.v = hsv.v;

        paintPicker();
        write(hex, { notify, syncText });

        return true;
    };

    // ---- saturation / brightness square ----
    const trackSv = (event) => {
        const rect = sv.getBoundingClientRect();
        state.s = clamp((event.clientX - rect.left) / rect.width);
        state.v = 1 - clamp((event.clientY - rect.top) / rect.height);
        touched = true;
        fromHsv({ notify: false });
    };

    // ---- hue rail ----
    const trackHue = (event) => {
        const rect = hue.getBoundingClientRect();
        state.h = clamp((event.clientX - rect.left) / rect.width) * 359.999;
        touched = true;
        fromHsv({ notify: false });
    };

    // Pointer capture is an enhancement: synthetic and older pointer events
    // still drag through the active-pointer bookkeeping.
    const bindDragSurface = (surface, track) => {
        if (!surface) return;

        let active = null;

        surface.addEventListener('pointerdown', (event) => {
            active = event.pointerId;
            touched = false;

            try {
                surface.setPointerCapture(event.pointerId);
            } catch (error) {
                // Capture unavailable (synthetic events) — dragging still works.
            }

            track(event);
        });

        surface.addEventListener('pointermove', (event) => {
            if (active !== event.pointerId) return;
            track(event);
        });

        surface.addEventListener('pointerup', (event) => {
            if (active !== event.pointerId) return;
            active = null;

            try {
                surface.releasePointerCapture(event.pointerId);
            } catch (error) {
                // Not captured.
            }

            if (touched) hidden.dispatchEvent(new Event('input', { bubbles: true }));
            touched = false;
        });

        surface.addEventListener('pointercancel', (event) => {
            if (active !== event.pointerId) return;
            active = null;
            touched = false;
        });
    };

    bindDragSurface(sv, trackSv);
    bindDragSurface(hue, trackHue);

    if (sv) {
        sv.addEventListener('keydown', (event) => {
            const step = event.shiftKey ? 0.1 : 0.02;
            const moves = {
                ArrowLeft: [-step, 0],
                ArrowRight: [step, 0],
                ArrowUp: [0, step],
                ArrowDown: [0, -step],
            };

            const move = moves[event.key];
            if (!move) return;

            event.preventDefault();
            state.s = clamp(state.s + move[0]);
            state.v = clamp(state.v + move[1]);
            fromHsv();
        });
    }

    if (hue) {
        hue.addEventListener('keydown', (event) => {
            if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;

            event.preventDefault();
            state.h = (state.h + (event.key === 'ArrowRight' ? 2 : -2) + 360) % 360;
            fromHsv();
        });
    }

    // ---- curated swatches ----
    field.querySelectorAll('[data-color-option]').forEach((option) => {
        option.addEventListener('click', () => fromHex(option.dataset.colorOption));
    });

    // ---- hex field ----
    text?.addEventListener('input', () => {
        fromHex(text.value, { notify: false, syncText: false });
    });

    text?.addEventListener('change', () => {
        if (!fromHex(text.value)) text.value = hidden.value;
        hidden.dispatchEvent(new Event('input', { bubbles: true }));
    });

    text?.addEventListener('blur', () => {
        text.value = hidden.value;
    });

    // ---- popover ----
    const open = (shouldOpen) => {
        if (!shouldOpen) {
            popover.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
            return;
        }

        closeAll(field);
        popover.hidden = false;

        // Measure the natural size before constraining it.
        popover.style.maxHeight = '';
        popover.style.overflowY = '';
        popover.style.overscrollBehavior = '';

        const rect = trigger.getBoundingClientRect();
        const fieldRect = field.getBoundingClientRect();
        const bounds = visibleBounds();
        const popWidth = popover.offsetWidth || 224;
        const natural = popover.scrollHeight || popover.offsetHeight;
        const gap = 12;

        // Horizontal: keep the whole popover inside the visible area.
        let alignRight = false;

        if (fieldRect.left + popWidth > bounds.right - 8) {
            alignRight = fieldRect.right - popWidth >= bounds.left + 8;
        }

        popover.classList.toggle('right-0', alignRight);
        popover.classList.toggle('left-0', !alignRight);

        // Vertical: open on the roomier side, then cap the height so the
        // popover scrolls inside itself instead of being clipped.
        const spaceBelow = bounds.bottom - rect.bottom - gap;
        const spaceAbove = fieldRect.top - bounds.top - gap;
        const openBelow = spaceBelow >= Math.min(natural, 320) || spaceBelow >= spaceAbove;

        popover.classList.toggle('bottom-full', !openBelow);
        popover.classList.toggle('mb-1', !openBelow);
        popover.classList.toggle('mt-1', openBelow);

        const room = Math.max(180, Math.min(natural, openBelow ? spaceBelow : spaceAbove));

        popover.style.maxHeight = `${room}px`;

        if (natural > room) {
            popover.style.overflowY = 'auto';
            popover.style.overscrollBehavior = 'contain';
        }

        trigger.setAttribute('aria-expanded', 'true');
    };

    trigger.addEventListener('click', () => open(popover.hidden));

    field.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        open(false);
        trigger.focus();
    });

    fromHex(hidden.value, { notify: false });

    fields.set(hidden.dataset.path, { setFromHex: (raw) => fromHex(raw) });
});

document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-color-field]')) closeAll(null);
});

// Curated palette shortcuts in invitation-studio.js update the picker too.
window.__STUDIO_COLOR__ = {
    set(path, raw) {
        fields.get(path)?.setFromHex(raw);
    },
};
