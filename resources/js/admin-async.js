/**
 * Shared progressive-enhancement async loader for WeddingSphere Admin views.
 *
 * Reuses the repository's existing Fetch + DOMParser + AbortController +
 * History API pattern (see resources/js/explore-vendors.js) without adding
 * any frontend framework, dependency, API endpoint, or backend duplication.
 *
 * Loaded deterministically as its own Vite entry on the Admin layout and
 * initialised once per page. Pages without `[data-admin-async]` (e.g.
 * Analytics) are ignored and keep normal navigation.
 *
 * Opt-in contract:
 *   - Root container:        [data-admin-async]
 *   - Swapped HTML regions:  [data-async-region="unique-key"]
 *   - Loading visual targets:[data-async-loading] (or default results/feed/panel)
 *   - Synced single elements:[data-async-sync="unique-key"]
 *       Copies `href` on <a>, `value` on <input>/<select>/<textarea>,
 *       `aria-selected`/`aria-pressed`/`data-export-*`/`title`, or text on
 *       elements with `data-async-sync-text`.
 *   - Intercepted GET links: a[data-async-link], or <a> inside [data-async-links]
 *       Optional [data-async-targets="key1,key2"] limits swaps & loading state
 *       to those declared region/sync keys (popstate still syncs all regions).
 *       Optional [data-async-no-window-scroll] skips whole-page scroll on pager.
 *       Optional [data-async-scroll-reset] resets scrollTop on swapped region.
 *       Optional [data-async-focus="#selector"] restores focus after the swap.
 *   - Recoverable error slot:[data-async-error-slot] (optional inline alert on
 *       non-redirect fetch failures instead of forcing a full reload).
 *   - Intercepted GET forms: form[data-async-form]
 *       Add [data-async-autosubmit] to submit on select / date input changes.
 *       Add [data-async-debounce="ms"] on search inputs for debounced live search.
 *   - Explicit async POST forms: form[data-async-order-form] (category ordering only).
 *   - Flash banners: [data-async-flash] (cleared/replaced after successful async GET).
 *   - Primary scroll target: [data-async-scroll] (falls back to "results" region)
 */

const INIT_FLAG = '__weddingSphereAdminAsyncInitialized';

if (!window[INIT_FLAG]) {
    window[INIT_FLAG] = true;
    bootAdminAsync();
}

function bootAdminAsync() {
    const root = document.querySelector('[data-admin-async]');
    if (!root) return;

    let activeAbort = null;
    let requestSeq = 0;
    let orderInFlight = false;
    let orderAbort = null;
    let orderSeq = 0;
    let barHideTimer = null;
    let orderFeedbackEl = null;
    const debounceTimers = new Map();
    const loadingBar = ensureLoadingBar();

    function clearAllDebounceTimers() {
        debounceTimers.forEach((timer) => clearTimeout(timer));
        debounceTimers.clear();
    }

    function ensureLoadingBar() {
        let bar = document.getElementById('adminAsyncBar');
        if (bar) return bar;

        bar = document.createElement('div');
        bar.id = 'adminAsyncBar';
        bar.setAttribute('aria-hidden', 'true');
        bar.className = 'pointer-events-none fixed left-0 top-0 z-[80] h-[2px] w-full origin-left scale-x-0 bg-wine transition-transform duration-200 ease-out';
        document.body.appendChild(bar);
        return bar;
    }

    function parseTargetKeys(element) {
        if (!element) return null;
        const owner = element.hasAttribute('data-async-targets')
            ? element
            : element.closest('[data-async-targets]');
        if (!owner) return null;
        const keys = (owner.getAttribute('data-async-targets') || '')
            .split(',')
            .map((k) => k.trim())
            .filter(Boolean);
        return keys.length > 0 ? new Set(keys) : null;
    }

    function parseFocusSelector(element) {
        if (!element) return null;
        const owner = element.hasAttribute('data-async-focus')
            ? element
            : element.closest('[data-async-focus]');
        if (!owner) return null;
        const selector = (owner.getAttribute('data-async-focus') || '').trim();
        return selector || null;
    }

    function focusSelectorTarget(selector) {
        if (!selector) return;
        let target = null;
        try {
            target = root.querySelector(selector);
        } catch {
            return;
        }
        if (target instanceof HTMLElement) {
            try {
                target.focus({ preventScroll: true });
            } catch {
                target.focus();
            }
        }
    }

    function clearInlineError() {
        const slot = root.querySelector('[data-async-error-slot]');
        if (!slot) return;
        slot.hidden = true;
        slot.replaceChildren();
    }

    function showInlineError(failedUrl, retryOptions = {}) {
        const slot = root.querySelector('[data-async-error-slot]');
        if (!slot) return false;

        const wrap = document.createElement('div');
        wrap.className = 'mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-2.5 text-[11px] font-medium text-[#b3303f]';
        wrap.setAttribute('role', 'alert');

        const msg = document.createElement('span');
        msg.textContent = 'Could not update this view right now. Showing the last loaded data.';

        const actions = document.createElement('span');
        actions.className = 'flex shrink-0 items-center gap-2';

        const retry = document.createElement('button');
        retry.type = 'button';
        retry.className = 'rounded bg-white px-2.5 py-1 text-[10px] font-bold text-[#b3303f] shadow-sm transition hover:bg-[#fff5f5]';
        retry.textContent = 'Retry';
        retry.addEventListener('click', () => {
            loadUrl(failedUrl, {
                pushHistory: false,
                scroll: Boolean(retryOptions.scroll),
                targetKeys: retryOptions.targetKeys || null,
                resetScroll: Boolean(retryOptions.resetScroll),
                focusSelector: retryOptions.focusSelector || null,
            });
        });

        const fallback = document.createElement('a');
        fallback.href = failedUrl;
        fallback.setAttribute('data-no-async', '');
        fallback.className = 'text-[10px] font-bold underline transition hover:opacity-80';
        fallback.textContent = 'Open page normally';

        actions.append(retry, fallback);
        wrap.append(msg, actions);
        slot.replaceChildren(wrap);
        slot.hidden = false;
        return true;
    }

    function setLoading(loading, targetKeys = null) {
        const defaultTargets = Array.from(root.querySelectorAll('[data-async-region="results"], [data-async-region="feed"], [data-async-region="panel"], [data-async-loading]'));
        const targets = targetKeys
            ? defaultTargets.filter((el) => targetKeys.has(el.getAttribute('data-async-region')))
            : defaultTargets;

        defaultTargets.forEach((el) => {
            if (loading && targets.includes(el)) {
                el.setAttribute('aria-busy', 'true');
                el.style.transition = 'opacity 150ms ease';
                el.style.opacity = '0.6';
            } else {
                el.setAttribute('aria-busy', 'false');
                el.style.transition = 'opacity 150ms ease';
                el.style.opacity = '';
            }
        });

        if (loading) {
            if (barHideTimer) {
                clearTimeout(barHideTimer);
                barHideTimer = null;
            }
            loadingBar.style.opacity = '1';
            loadingBar.style.transform = 'scaleX(0.72)';
        } else {
            loadingBar.style.transform = 'scaleX(1)';
            if (barHideTimer) clearTimeout(barHideTimer);
            barHideTimer = setTimeout(() => {
                loadingBar.style.opacity = '0';
                loadingBar.style.transform = 'scaleX(0)';
                barHideTimer = null;
            }, 180);
        }
    }

    function isSafeSameOriginUrl(rawUrl) {
        if (!rawUrl || rawUrl === '#' || rawUrl.startsWith('#') || rawUrl.startsWith('javascript:')) {
            return null;
        }

        let url;
        try {
            url = new URL(rawUrl, window.location.href);
        } catch {
            return null;
        }

        if (url.origin !== window.location.origin) return null;
        if (url.protocol !== 'http:' && url.protocol !== 'https:') return null;

        return url;
    }

    function isExportLikeLink(anchor, url) {
        if (!anchor) return false;
        if (anchor.hasAttribute('download') || anchor.hasAttribute('data-export-link')) return true;
        const path = (url && url.pathname ? url.pathname : '').toLowerCase();
        return path.endsWith('/export') || path.endsWith('/export/');
    }

    function shouldInterceptLink(anchor, event) {
        if (!(anchor instanceof HTMLAnchorElement) || !root.contains(anchor)) return false;
        if (anchor.hasAttribute('data-no-async') || anchor.hasAttribute('download')) return false;
        if (event && (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey)) {
            return false;
        }

        const target = (anchor.getAttribute('target') || '').trim().toLowerCase();
        if (target !== '' && target !== '_self') return false;

        const isOptedIn = anchor.hasAttribute('data-async-link') || Boolean(anchor.closest('[data-async-links]'));
        if (!isOptedIn) return false;

        const url = isSafeSameOriginUrl(anchor.getAttribute('href'));
        if (!url) return false;
        if (isExportLikeLink(anchor, url)) return false;

        // Only same-page controls (filters, tabs, pagination) participate in
        // region replacement. Links to detail pages or other modules keep
        // normal browser navigation so unrelated pages are never partially
        // merged into the current page's regions.
        const normalizePath = (path) => path.replace(/\/+$/, '') || '/';
        if (normalizePath(url.pathname) !== normalizePath(window.location.pathname)) return false;

        return url;
    }

    function buildFormUrl(form) {
        const actionAttr = form.getAttribute('action') || window.location.pathname;
        const url = isSafeSameOriginUrl(actionAttr);
        if (!url) return null;

        const params = new URLSearchParams();
        const formData = new FormData(form);

        for (const [key, rawValue] of formData.entries()) {
            const value = typeof rawValue === 'string' ? rawValue : '';
            if (value !== '') {
                params.append(key, value);
            }
        }

        const query = params.toString();
        url.search = query ? `?${query}` : '';
        url.hash = '';

        return url.toString();
    }

    function syncElement(current, next) {
        if (current.tagName === 'A' && next.tagName === 'A') {
            const nextHref = next.getAttribute('href');
            if (nextHref !== null) current.setAttribute('href', nextHref);
        } else if (
            (current.tagName === 'INPUT' || current.tagName === 'SELECT' || current.tagName === 'TEXTAREA')
            && current.tagName === next.tagName
        ) {
            if (current.type === 'checkbox' || current.type === 'radio') {
                current.checked = Boolean(next.checked);
            } else if (current.tagName === 'SELECT' && next.value !== current.value) {
                current.value = next.value;
                if (current.value !== next.value && next.selectedIndex >= 0) {
                    current.selectedIndex = next.selectedIndex;
                }
            } else if (current.value !== next.value) {
                current.value = next.value;
            }
        }

        if (current.hasAttribute('data-async-sync-text')) {
            current.textContent = (next.textContent || '').trim();
        }

        ['aria-selected', 'aria-pressed', 'aria-current', 'title'].forEach((attr) => {
            if (next.hasAttribute(attr)) {
                current.setAttribute(attr, next.getAttribute(attr));
            } else {
                current.removeAttribute(attr);
            }
        });

        // Keep export links in sync, including data-export-* metadata such as
        // data-export-has-status and data-export-initial-q.
        const nextExportAttrs = Array.from(next.attributes).filter((attr) => attr.name.startsWith('data-export-'));
        Array.from(current.attributes)
            .filter((attr) => attr.name.startsWith('data-export-'))
            .forEach((attr) => {
                if (!next.hasAttribute(attr.name)) current.removeAttribute(attr.name);
            });
        nextExportAttrs.forEach((attr) => current.setAttribute(attr.name, attr.value));
    }

    function syncFormsFromDocument(nextRoot) {
        const nextFormsById = new Map();
        const nextFormsList = Array.from(nextRoot.querySelectorAll('form[data-async-form]'));
        nextFormsList.forEach((form) => {
            if (form.id) nextFormsById.set(form.id, form);
        });

        const currentForms = Array.from(root.querySelectorAll('form[data-async-form]'));
        currentForms.forEach((currentForm, index) => {
            const nextForm = (currentForm.id && nextFormsById.get(currentForm.id)) || nextFormsList[index];
            if (!nextForm) return;

            const nextFields = new Map();
            nextForm.querySelectorAll('[name]').forEach((field) => {
                if (!nextFields.has(field.name)) nextFields.set(field.name, field);
            });

            // If the user typed again while this request was in flight, a newer
            // debounced request is pending and its text must not be overwritten.
            const preserveTyping = Boolean(debounceTimers.get(currentForm));

            currentForm.querySelectorAll('input[name], select[name], textarea[name]').forEach((field) => {
                if (field.type === 'submit' || field.type === 'button') return;

                const activeTyping = preserveTyping && field === document.activeElement && isTextualInput(field);
                const match = nextFields.get(field.name);

                if (!match) {
                    if (activeTyping && field.value !== '') {
                        return;
                    }
                    if (field.type === 'checkbox' || field.type === 'radio') {
                        field.checked = false;
                    } else if (field.tagName === 'SELECT') {
                        if (field.options.length > 0) field.selectedIndex = 0;
                    } else {
                        field.value = '';
                    }
                    return;
                }

                if (field.type === 'checkbox' || field.type === 'radio') {
                    field.checked = Boolean(match.checked);
                    return;
                }

                if (field.value === match.value) return;

                if (activeTyping) return;

                if (field.tagName === 'SELECT') {
                    field.value = match.value;
                    if (field.value !== match.value && match.selectedIndex >= 0) {
                        field.selectedIndex = match.selectedIndex;
                    }
                } else {
                    field.value = match.value;
                }
            });
        });
    }

    function isTextualInput(field) {
        if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLTextAreaElement)) return false;
        if (field instanceof HTMLInputElement) {
            return !['checkbox', 'radio', 'button', 'submit', 'reset', 'file', 'hidden', 'range', 'color'].includes((field.type || 'text').toLowerCase());
        }
        return true;
    }

    function captureFocusState() {
        const active = document.activeElement;
        if (!(active instanceof HTMLElement) || !root.contains(active)) return null;

        if (active.id) {
            return { kind: 'id', id: active.id };
        }

        const attr = ['data-tab', 'data-profile-tab', 'data-preset', 'data-async-reset'].find((name) => active.hasAttribute(name));
        if (attr) {
            return {
                kind: 'attr',
                attr,
                value: active.getAttribute(attr),
                region: active.closest('[data-async-region]')?.getAttribute('data-async-region') || null,
            };
        }

        return null;
    }

    function restoreFocusState(state) {
        if (!state) return;

        let target = null;
        if (state.kind === 'id') {
            target = root.querySelector(`#${CSS.escape(state.id)}`);
        } else if (state.kind === 'attr') {
            const scope = state.region
                ? root.querySelector(`[data-async-region="${CSS.escape(state.region)}"]`)
                : root;
            if (scope && state.value !== null) {
                target = scope.querySelector(`[${state.attr}="${CSS.escape(state.value)}"]`);
                if (!target) {
                    target = scope.querySelector(`[${state.attr}]`);
                }
            }
        }

        if (target instanceof HTMLElement && target !== document.activeElement) {
            try {
                target.focus({ preventScroll: true });
            } catch {
                target.focus();
            }
        }
    }

    function syncFlashBanners(nextRoot) {
        const currentBanners = Array.from(root.querySelectorAll('[data-async-flash]'));
        const nextBanners = Array.from(nextRoot.querySelectorAll('[data-async-flash]'));

        if (currentBanners.length === 0) {
            if (nextBanners.length === 0) return;
            const anchor = root.querySelector('[data-async-region]') || root.firstElementChild;
            if (!anchor || !anchor.parentNode) return;
            nextBanners.forEach((banner) => {
                anchor.parentNode.insertBefore(document.importNode(banner, true), anchor);
            });
            return;
        }

        const marker = document.createComment('');
        currentBanners[0].parentNode.insertBefore(marker, currentBanners[0]);
        currentBanners.forEach((banner) => banner.remove());

        nextBanners.forEach((banner) => {
            marker.parentNode.insertBefore(document.importNode(banner, true), marker);
        });
        marker.remove();
    }

    function clearServerFlash() {
        root.querySelectorAll('[data-async-flash]:not([data-async-order-feedback])').forEach((banner) => banner.remove());
    }

    function clearOrderFeedback() {
        root.querySelectorAll('[data-async-order-feedback]').forEach((banner) => banner.remove());
        orderFeedbackEl = null;
    }

    function scrollToPrimaryRegion() {
        const target = root.querySelector('[data-async-scroll]')
            || root.querySelector('[data-async-region="results"]')
            || root.querySelector('[data-async-region="feed"]')
            || root.querySelector('[data-async-region="panel"]');

        if (!target) return;

        const rect = target.getBoundingClientRect();
        const headerOffset = 76;
        if (rect.top < headerOffset || rect.top > window.innerHeight * 0.65) {
            const top = Math.max(0, window.scrollY + rect.top - headerOffset);
            window.scrollTo({ top, behavior: 'smooth' });
        }
    }

    function abortPendingOrderForNavigation() {
        if (!orderInFlight && !orderAbort) return;
        orderSeq++;
        if (orderAbort) {
            try { orderAbort.abort(); } catch { /* ignore */ }
            orderAbort = null;
        }
        orderInFlight = false;
        setOrderButtonsBusy(false);
    }

    function cancelActiveNavigationForOrder() {
        if (activeAbort) {
            try { activeAbort.abort(); } catch { /* ignore */ }
            activeAbort = null;
        }
        requestSeq++;
        clearAllDebounceTimers();
        setLoading(false);
    }

    async function loadUrl(urlString, { pushHistory = true, scroll = false, targetKeys = null, resetScroll = false, focusSelector = null } = {}) {
        clearAllDebounceTimers();
        abortPendingOrderForNavigation();

        const safeUrl = isSafeSameOriginUrl(urlString);
        if (!safeUrl) {
            window.location.assign(urlString);
            return;
        }

        const resolvedUrl = safeUrl.toString();

        if (activeAbort) {
            try { activeAbort.abort(); } catch { /* ignore */ }
        }
        const controller = new AbortController();
        activeAbort = controller;
        const seq = ++requestSeq;

        setLoading(true, targetKeys);

        try {
            const response = await fetch(resolvedUrl, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'text/html',
                },
                credentials: 'same-origin',
                signal: controller.signal,
            });

            if (seq !== requestSeq) return;

            // Session expiry or auth redirect: let the browser handle it normally.
            if (response.redirected) {
                window.location.assign(response.url);
                return;
            }

            if (!response.ok) {
                if (showInlineError(resolvedUrl, { targetKeys, resetScroll, scroll, focusSelector })) return;
                window.location.assign(resolvedUrl);
                return;
            }

            const contentType = (response.headers.get('content-type') || '').toLowerCase();
            if (!contentType.includes('text/html')) {
                window.location.assign(resolvedUrl);
                return;
            }

            const html = await response.text();
            if (seq !== requestSeq) return;

            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nextRoot = doc.querySelector('[data-admin-async]');
            if (!nextRoot) {
                window.location.assign(resolvedUrl);
                return;
            }

            clearInlineError();

            // Old category-ordering feedback is only cleared after a later
            // successful navigation, never immediately after ordering or on
            // a failed request.
            clearOrderFeedback();

            const focusState = captureFocusState();

            // Swap declared HTML regions while keeping filter inputs intact.
            // If targetKeys is provided, limit updates to those declared keys.
            root.querySelectorAll('[data-async-region]').forEach((currentRegion) => {
                const key = currentRegion.getAttribute('data-async-region');
                if (!key) return;
                if (targetKeys && !targetKeys.has(key)) return;
                const nextRegion = nextRoot.querySelector(`[data-async-region="${CSS.escape(key)}"]`);
                if (nextRegion) {
                    currentRegion.innerHTML = nextRegion.innerHTML;
                    if (resetScroll && currentRegion.hasAttribute('data-async-scroll-reset')) {
                        currentRegion.scrollTop = 0;
                    }
                }
            });

            // Sync single attributes/hrefs/values (e.g., export links, hidden fields, range label).
            root.querySelectorAll('[data-async-sync]').forEach((currentEl) => {
                const key = currentEl.getAttribute('data-async-sync');
                if (!key) return;
                if (targetKeys && !targetKeys.has(key)) return;
                const nextEl = nextRoot.querySelector(`[data-async-sync="${CSS.escape(key)}"]`);
                if (nextEl) {
                    syncElement(currentEl, nextEl);
                }
            });

            syncFormsFromDocument(nextRoot);
            syncFlashBanners(nextRoot);

            if (doc.title) {
                document.title = doc.title;
            }

            if (pushHistory && window.location.href !== resolvedUrl) {
                window.history.pushState({ adminAsync: true }, '', resolvedUrl);
            } else if (!pushHistory && window.location.href !== resolvedUrl) {
                window.history.replaceState({ adminAsync: true }, '', resolvedUrl);
            }

            restoreFocusState(focusState);
            focusSelectorTarget(focusSelector);

            if (scroll) {
                scrollToPrimaryRegion();
            }

            document.dispatchEvent(new CustomEvent('admin:async:updated', {
                detail: { url: resolvedUrl, root, source: 'navigation' },
            }));
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            if (seq !== requestSeq) return;
            if (showInlineError(resolvedUrl, { targetKeys, resetScroll, scroll, focusSelector })) return;
            window.location.assign(resolvedUrl);
        } finally {
            if (seq === requestSeq) {
                if (activeAbort === controller) activeAbort = null;
                setLoading(false);
            }
        }
    }

    function submitFormAsync(form, { pushHistory = true } = {}) {
        const url = buildFormUrl(form);
        if (!url) return;
        loadUrl(url, { pushHistory, scroll: false });
    }

    function setOrderButtonsBusy(busy) {
        root.querySelectorAll('form[data-async-order-form] button[type="submit"]').forEach((button) => {
            if (busy) {
                if (!button.dataset.orderPrevPointerEvents) {
                    button.dataset.orderPrevPointerEvents = button.style.pointerEvents || '';
                    button.dataset.orderPrevOpacity = button.style.opacity || '';
                }
                button.style.pointerEvents = 'none';
                button.style.opacity = '0.55';
                button.setAttribute('aria-disabled', 'true');
            } else {
                button.style.pointerEvents = button.dataset.orderPrevPointerEvents || '';
                button.style.opacity = button.dataset.orderPrevOpacity || '';
                delete button.dataset.orderPrevPointerEvents;
                delete button.dataset.orderPrevOpacity;
                button.removeAttribute('aria-disabled');
            }
        });
    }

    function showOrderFeedback(message, tone) {
        const slot = root.querySelector('[data-order-feedback-slot]');
        if (!slot) return;

        if (!orderFeedbackEl || !orderFeedbackEl.isConnected) {
            orderFeedbackEl = document.createElement('div');
            orderFeedbackEl.id = 'adminOrderFeedback';
            orderFeedbackEl.setAttribute('data-async-flash', '');
            orderFeedbackEl.setAttribute('data-async-order-feedback', '');
            slot.replaceChildren(orderFeedbackEl);
        }

        const styles = {
            success: 'mt-4 rounded-xl border border-[#cfe3d4] bg-[#e8efe9] px-4 py-3 text-[11.5px] font-medium text-[#2f7544]',
            info: 'mt-4 rounded-xl border border-[#f5d9a8] bg-gold-bg px-4 py-3 text-[11.5px] font-medium text-gold-ink',
            error: 'mt-4 rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[11.5px] font-medium text-[#b3303f]',
        };

        orderFeedbackEl.className = styles[tone] || styles.info;
        orderFeedbackEl.setAttribute('role', tone === 'error' ? 'alert' : 'status');
        orderFeedbackEl.setAttribute('aria-live', tone === 'error' ? 'assertive' : 'polite');
        orderFeedbackEl.textContent = message;
    }

    function swapNodes(a, b) {
        if (!a || !b || a === b || a.parentNode !== b.parentNode) return;
        const parent = a.parentNode;
        const marker = document.createComment('');
        parent.insertBefore(marker, a);
        parent.insertBefore(a, b);
        parent.insertBefore(b, marker);
        marker.remove();
    }

    function applyOrderChanges(payload, fallbackMovedId) {
        const changes = Array.isArray(payload.changes) ? payload.changes : [];
        const rowsById = new Map();
        root.querySelectorAll('[data-category-row]').forEach((row) => {
            rowsById.set(String(row.getAttribute('data-category-row')), row);
        });

        changes.forEach((change) => {
            if (!change || typeof change !== 'object') return;
            const id = change.id ?? change.category_id;
            const sortOrder = change.sort_order;
            if (id === undefined || id === null || sortOrder === undefined || sortOrder === null) return;

            const row = rowsById.get(String(id));
            if (!row) return;

            row.setAttribute('data-sort-order', String(sortOrder));

            const orderLabel = row.querySelector('[data-category-order]');
            if (orderLabel) orderLabel.textContent = String(sortOrder);

            const editButton = row.querySelector('[data-edit-category-open]');
            if (editButton) editButton.setAttribute('data-sort-order', String(sortOrder));
        });

        const movedId = payload.moved_id ?? fallbackMovedId;
        const neighborId = payload.neighbor_id;
        const sortSelect = root.querySelector('#catSort');
        const isDisplayOrderSort = !sortSelect || sortSelect.value === 'order';
        const movedRow = movedId !== undefined && movedId !== null ? rowsById.get(String(movedId)) : null;
        const neighborRow = neighborId !== undefined && neighborId !== null ? rowsById.get(String(neighborId)) : null;

        const info = {
            orderMode: isDisplayOrderSort,
            movedVisible: Boolean(movedRow),
            neighborVisible: Boolean(neighborRow),
            swapped: false,
        };

        if (!isDisplayOrderSort || !movedRow || !neighborRow || movedRow === neighborRow) {
            return info;
        }

        const active = document.activeElement;
        const restoreFocus = active instanceof HTMLElement && movedRow.contains(active) ? active : null;

        swapNodes(movedRow, neighborRow);
        info.swapped = true;

        if (restoreFocus && restoreFocus.isConnected && document.activeElement !== restoreFocus) {
            try {
                restoreFocus.focus({ preventScroll: true });
            } catch {
                restoreFocus.focus();
            }
        }

        return info;
    }

    async function submitOrderForm(form) {
        if (orderInFlight) return;

        const action = form.getAttribute('action') || window.location.href;
        const url = isSafeSameOriginUrl(action);
        if (!url) return;

        cancelActiveNavigationForOrder();

        orderInFlight = true;
        const mySeq = ++orderSeq;
        const controller = new AbortController();
        orderAbort = controller;
        setOrderButtonsBusy(true);

        const row = form.closest('[data-category-row]');
        const fallbackMovedId = row ? row.getAttribute('data-category-row') : null;
        const tokenInput = form.querySelector('input[name="_token"]');
        const token = tokenInput ? tokenInput.value : '';

        try {
            const response = await fetch(url.toString(), {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json',
                    'X-Admin-Async-Order': '1',
                    ...(token ? { 'X-CSRF-TOKEN': token } : {}),
                },
                body: new FormData(form),
                credentials: 'same-origin',
                signal: controller.signal,
            });

            if (mySeq !== orderSeq) return;

            const contentType = (response.headers.get('content-type') || '').toLowerCase();
            let payload = null;
            if (contentType.includes('application/json')) {
                try {
                    payload = await response.json();
                } catch {
                    payload = null;
                }
            }

            if (mySeq !== orderSeq) return;

            if (!response.ok) {
                let message = 'Display order could not be updated. Please try again.';
                if (response.status === 419) {
                    message = 'Your session has expired. Refresh the page and try again.';
                } else if (response.status === 403) {
                    message = 'You are not authorised to reorder categories.';
                } else if (response.status === 422 && payload && payload.errors) {
                    const firstError = Object.values(payload.errors).flat().find((value) => typeof value === 'string' && value.trim() !== '');
                    if (firstError) message = firstError;
                    else if (typeof payload.message === 'string' && payload.message.trim() !== '') message = payload.message;
                } else if (payload && typeof payload.message === 'string' && payload.message.trim() !== '') {
                    message = payload.message;
                }
                showOrderFeedback(message, 'error');
                return;
            }

            if (!payload || typeof payload !== 'object' || typeof payload.ok !== 'boolean') {
                showOrderFeedback('The server returned an unexpected response. Refresh the page to confirm the current category order.', 'error');
                return;
            }

            clearServerFlash();
            const orderInfo = applyOrderChanges(payload, fallbackMovedId);

            const changes = Array.isArray(payload.changes) ? payload.changes : [];
            const changed = Boolean(payload.changed) || changes.length > 0;
            let message = typeof payload.message === 'string' && payload.message.trim() !== ''
                ? payload.message
                : (changed ? 'Display order updated.' : 'Display order is already at the boundary.');

            if (changed && orderInfo) {
                if (!orderInfo.orderMode) {
                    message += ' Rows stay in the selected sort order; the new order values are shown in place.';
                } else if (orderInfo.movedVisible && !orderInfo.neighborVisible) {
                    message += ' The adjacent category is outside the current view; its row will reflect the change when it is shown.';
                }
            }

            showOrderFeedback(message, changed ? 'success' : 'info');

            document.dispatchEvent(new CustomEvent('admin:async:updated', {
                detail: {
                    url: window.location.href,
                    root,
                    source: 'order',
                    changes,
                    movedId: payload.moved_id ?? fallbackMovedId,
                    neighborId: payload.neighbor_id ?? null,
                },
            }));
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            if (mySeq !== orderSeq) return;
            // Never automatically replay an ambiguous ordering request.
            showOrderFeedback('The display order could not be saved because the connection was interrupted. Check the current order before trying again.', 'error');
        } finally {
            if (mySeq === orderSeq) {
                orderInFlight = false;
                if (orderAbort === controller) orderAbort = null;
                setOrderButtonsBusy(false);
            }
        }
    }

    // Intercept opted-in same-origin GET links via event delegation.
    document.addEventListener('click', (event) => {
        const anchor = event.target instanceof Element ? event.target.closest('a') : null;
        if (!shouldInterceptLink(anchor, event)) return;

        const targetUrl = anchor.getAttribute('href');
        if (!targetUrl) return;

        const safeUrl = isSafeSameOriginUrl(targetUrl);
        if (!safeUrl) return;

        event.preventDefault();

        const isPager = Boolean(anchor.closest('nav[aria-label="Pagination"], nav[role="navigation"], [data-async-pager]'));
        const noWindowScroll = anchor.hasAttribute('data-async-no-window-scroll')
            || Boolean(anchor.closest('[data-async-no-window-scroll]'));
        const resetScroll = anchor.hasAttribute('data-async-scroll-reset')
            || Boolean(anchor.closest('[data-async-scroll-reset]'))
            || noWindowScroll;
        const targetKeys = parseTargetKeys(anchor);
        const focusSelector = parseFocusSelector(anchor);

        loadUrl(safeUrl.toString(), {
            pushHistory: true,
            scroll: isPager && !noWindowScroll,
            targetKeys,
            resetScroll,
            focusSelector,
        });
    });

    // Intercept opted-in GET forms and explicit async ordering forms only.
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !root.contains(form)) return;

        const method = (form.getAttribute('method') || 'GET').toUpperCase();

        if (form.hasAttribute('data-async-order-form') && method === 'POST') {
            const action = form.getAttribute('action') || window.location.href;
            if (!isSafeSameOriginUrl(action)) return;
            event.preventDefault();
            submitOrderForm(form);
            return;
        }

        if (!form.hasAttribute('data-async-form')) return;
        if (method !== 'GET') return;

        event.preventDefault();
        submitFormAsync(form, { pushHistory: true });
    });

    // Declarative auto-submit on <select> and date inputs.
    document.addEventListener('change', (event) => {
        const control = event.target;
        if (!(control instanceof HTMLElement)) return;

        const form = control.closest('form[data-async-form][data-async-autosubmit]');
        if (!form || !root.contains(form)) return;
        if (!control.matches('select, input[type="date"]')) return;

        const pendingTimer = debounceTimers.get(form);
        if (pendingTimer) {
            clearTimeout(pendingTimer);
            debounceTimers.delete(form);
        }

        submitFormAsync(form, { pushHistory: true });
    });

    // Declarative debounced live search.
    document.addEventListener('input', (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement)) return;

        const delayAttr = input.getAttribute('data-async-debounce');
        if (!delayAttr) return;

        const form = input.closest('form[data-async-form]');
        if (!form || !root.contains(form)) return;

        const delay = Math.max(100, parseInt(delayAttr, 10) || 350);
        const existing = debounceTimers.get(form);
        if (existing) clearTimeout(existing);

        const timer = setTimeout(() => {
            debounceTimers.delete(form);
            submitFormAsync(form, { pushHistory: false });
        }, delay);
        debounceTimers.set(form, timer);
    });

    // Browser Back / Forward navigation support.
    window.addEventListener('popstate', () => {
        loadUrl(window.location.href, {
            pushHistory: false,
            scroll: false,
            resetScroll: true,
        });
    });
}
