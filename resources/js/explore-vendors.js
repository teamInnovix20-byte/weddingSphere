// ---------------------------------------------------------
// Curated Wedding Directory (Explore Vendors) - Backend Connected
// Progressive enhancement over real Laravel server-side filtering, search,
// sorting, pagination, persistent shortlist saving, side-by-side comparison,
// and live quote/availability inquiry submission.
// ---------------------------------------------------------
const root = document.querySelector('[data-directory]');
if (root) {
    initDirectory(root);
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function initDirectory(root) {
    const $ = (sel, scope = root) => scope.querySelector(sel);
    const $$ = (sel, scope = root) => [...scope.querySelectorAll(sel)];
    const press = (btn, on) => btn && btn.setAttribute('aria-pressed', String(on));

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const baseUrl = root.dataset.baseUrl || '/vendors';
    const compareUrl = root.dataset.compareUrl || '/vendors/compare';
    const budgetMax = Number(root.dataset.budgetMax || 1000000);

    // ---------- Toast helper ----------
    const toastEl = document.querySelector('[data-toast]');
    let toastTimer = null;
    function showToast(msg) {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('is-visible'), 2600);
    }

    // ---------- Persistent UI state across server refreshes ----------
    let currentView = 'grid';
    const compareMap = new Map(); // vendorId (string) => { id, name, bg }
    const MAX_COMPARE = 4;
    let activeAbort = null;

    // ---------- Form & control references ----------
    const form = $('[data-search-form]');
    const queryInput = $('[data-query-input]');
    const queryClearBtn = $('[data-query-clear]');
    const regionSelect = $('[data-region-select]');
    const dateInput = $('[data-date-input]');
    const budgetSlider = $('[data-budget-slider]');
    const budgetReadout = $('[data-budget-readout]');
    const budgetPresets = $$('[data-budget-preset]');
    const availCheckbox = $('[data-avail-toggle] input');
    const hiddenCategory = $('[data-hidden-category]');
    const hiddenSpecialty = $('[data-hidden-specialty]');
    const hiddenTopRated = $('[data-hidden-top-rated]');
    const hiddenSavedOnly = $('[data-hidden-saved-only]');
    const hiddenSort = $('[data-hidden-sort]');

    const savedHeaderBtn = document.querySelector('[data-saved-filter]');
    const savedCountBadge = document.querySelector('[data-saved-count]');
    const tray = $('[data-compare-tray]');
    const compareModal = document.querySelector('[data-compare-modal]');
    const compareBody = document.querySelector('[data-compare-body]');
    const previewModal = document.querySelector('[data-preview-modal]');
    const previewBody = document.querySelector('[data-preview-body]');

    const fmtLKR = (val) =>
        val >= budgetMax
            ? `Any Budget (Up to LKR ${budgetMax.toLocaleString('en-US')}+)`
            : `Up to LKR ${Number(val).toLocaleString('en-US')}`;

    const fmtDate = (iso) => {
        if (!iso) return 'Selected Date';
        const [y, m, d] = iso.split('-').map(Number);
        return new Date(y, m - 1, d).toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
        });
    };

    function updateBudgetUI(val) {
        const num = Number(val);
        if (budgetReadout) budgetReadout.textContent = fmtLKR(num);
        if (budgetSlider) budgetSlider.value = String(num);
        budgetPresets.forEach((btn) => {
            press(btn, Number(btn.dataset.budgetPreset) === num);
        });
    }

    function updateDateLabels() {
        const val = dateInput?.value || '';
        const text = val ? fmtDate(val) : 'Selected Date';
        $$('[data-date-label]').forEach((el) => (el.textContent = text));
    }

    function buildQueryUrl(page = null) {
        const params = new URLSearchParams();
        const q = (queryInput?.value || '').trim();
        const location = regionSelect?.value || 'all';
        const date = dateInput?.value || '';
        const maxBudget = Number(budgetSlider?.value || budgetMax);
        const category = (hiddenCategory?.value || '').trim();
        const specialty = (hiddenSpecialty?.value || '').trim();
        const topRated = hiddenTopRated?.value === '1';
        const savedOnly = hiddenSavedOnly?.value === '1';
        const sort = (hiddenSort?.value || '').trim();
        const availableOnly = Boolean(availCheckbox?.checked);

        if (q) params.set('q', q);
        if (category) params.set('category', category);
        if (location && location !== 'all') params.set('location', location);
        if (date) params.set('date', date);
        if (maxBudget < budgetMax) params.set('max_budget', String(maxBudget));
        if (availableOnly && date) params.set('available_only', '1');
        if (topRated) params.set('top_rated', '1');
        if (savedOnly) params.set('saved_only', '1');
        if (specialty) params.set('specialty', specialty);
        if (sort && sort !== 'recommended') params.set('sort', sort);
        if (page && Number(page) > 1) params.set('page', String(page));

        const qs = params.toString();
        return qs ? `${baseUrl}?${qs}` : baseUrl;
    }

    function syncControlsFromUrl(urlString) {
        const url = new URL(urlString, window.location.origin);
        const p = url.searchParams;

        if (queryInput) queryInput.value = p.get('q') || '';
        if (queryClearBtn) queryClearBtn.hidden = !(queryInput?.value || '').length;
        if (regionSelect) regionSelect.value = p.get('location') || 'all';
        if (dateInput) dateInput.value = p.get('date') || '';
        updateDateLabels();

        const mb = p.get('max_budget') ? Number(p.get('max_budget')) : budgetMax;
        updateBudgetUI(mb);

        if (availCheckbox) availCheckbox.checked = p.get('available_only') === '1';
        if (hiddenCategory) hiddenCategory.value = p.get('category') || '';
        if (hiddenSpecialty) hiddenSpecialty.value = p.get('specialty') || '';
        if (hiddenTopRated) hiddenTopRated.value = p.get('top_rated') === '1' ? '1' : '';
        if (hiddenSavedOnly) hiddenSavedOnly.value = p.get('saved_only') === '1' ? '1' : '';
        if (hiddenSort) hiddenSort.value = p.get('sort') || '';

        const activeCat = hiddenCategory?.value || '';
        $$('[data-cat]').forEach((tile) => {
            if (tile.dataset.cat !== '') {
                press(tile, tile.dataset.cat === activeCat);
            }
        });

        press(savedHeaderBtn, hiddenSavedOnly?.value === '1');
    }

    function restoreGridViewAndCompareCheckboxes() {
        const grid = $('[data-grid]');
        if (grid) {
            grid.dataset.view = currentView;
        }
        $$('[data-view]').forEach((btn) => {
            if (btn !== grid) press(btn, btn.dataset.view === currentView);
        });
        $$('[data-compare]').forEach((box) => {
            box.checked = compareMap.has(box.dataset.compare);
        });
    }

    async function loadDirectoryUrl(urlString, { scrollToResults = false, pushHistory = false } = {}) {
        const resultsRegion = $('[data-results-region]');
        const specialtiesRegion = $('[data-specialties-region]');
        if (!resultsRegion) {
            window.location.href = urlString;
            return;
        }

        if (activeAbort) activeAbort.abort();
        activeAbort = new AbortController();

        resultsRegion.style.opacity = '0.55';
        resultsRegion.style.transition = 'opacity 150ms ease';

        try {
            const response = await fetch(urlString, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                signal: activeAbort.signal,
            });
            if (!response.ok) throw new Error('Failed to load directory');

            const html = await response.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');

            const nextResults = doc.querySelector('[data-results-region]');
            const nextSpecialties = doc.querySelector('[data-specialties-region]');
            const nextBreadcrumb = doc.querySelector('nav[aria-label="Breadcrumb"]');
            const currentBreadcrumb = document.querySelector('nav[aria-label="Breadcrumb"]');

            if (nextResults) {
                resultsRegion.innerHTML = nextResults.innerHTML;
            }
            if (specialtiesRegion && nextSpecialties) {
                specialtiesRegion.innerHTML = nextSpecialties.innerHTML;
            }
            if (currentBreadcrumb && nextBreadcrumb) {
                currentBreadcrumb.innerHTML = nextBreadcrumb.innerHTML;
            }

            if (pushHistory) {
                window.history.pushState({}, '', urlString);
            } else {
                window.history.replaceState({}, '', urlString);
            }

            syncControlsFromUrl(urlString);
            restoreGridViewAndCompareCheckboxes();

            if (scrollToResults) {
                resultsRegion.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        } catch (err) {
            if (err.name !== 'AbortError') {
                window.location.href = urlString;
            }
        } finally {
            resultsRegion.style.opacity = '1';
        }
    }

    // ---------- Debounced search & slider handlers ----------
    let searchTimer = null;
    queryInput?.addEventListener('input', () => {
        if (queryClearBtn) queryClearBtn.hidden = !queryInput.value.length;
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            loadDirectoryUrl(buildQueryUrl());
        }, 300);
    });

    queryClearBtn?.addEventListener('click', () => {
        if (queryInput) {
            queryInput.value = '';
            queryInput.focus();
        }
        queryClearBtn.hidden = true;
        loadDirectoryUrl(buildQueryUrl());
    });

    form?.addEventListener('submit', (e) => {
        e.preventDefault();
        loadDirectoryUrl(buildQueryUrl(), { scrollToResults: true, pushHistory: true });
    });

    regionSelect?.addEventListener('change', () => {
        loadDirectoryUrl(buildQueryUrl(), { pushHistory: true });
    });

    dateInput?.addEventListener('change', () => {
        updateDateLabels();
        loadDirectoryUrl(buildQueryUrl(), { pushHistory: true });
    });

    let budgetTimer = null;
    budgetSlider?.addEventListener('input', () => {
        updateBudgetUI(budgetSlider.value);
        clearTimeout(budgetTimer);
        budgetTimer = setTimeout(() => {
            loadDirectoryUrl(buildQueryUrl());
        }, 250);
    });

    budgetPresets.forEach((btn) => {
        btn.addEventListener('click', () => {
            updateBudgetUI(btn.dataset.budgetPreset);
            loadDirectoryUrl(buildQueryUrl(), { pushHistory: true });
        });
    });

    availCheckbox?.addEventListener('change', () => {
        if (availCheckbox.checked && !dateInput?.value) {
            availCheckbox.checked = false;
            dateInput?.focus();
            showToast('Please select a wedding date first to filter availability');
            return;
        }
        loadDirectoryUrl(buildQueryUrl(), { pushHistory: true });
    });

    // ---------- Category expand toggle & category selection ----------
    const toggleCatsBtn = $('[data-toggle-cats]');
    const extraCats = $$('[data-cat-extra]');
    let catsExpanded = toggleCatsBtn?.getAttribute('aria-expanded') === 'true';

    toggleCatsBtn?.addEventListener('click', () => {
        catsExpanded = !catsExpanded;
        extraCats.forEach((tile) => (tile.hidden = !catsExpanded));
        toggleCatsBtn.setAttribute('aria-expanded', String(catsExpanded));
        const labelSpan = toggleCatsBtn.querySelector('[data-toggle-cats-label]');
        if (labelSpan) {
            labelSpan.textContent = catsExpanded ? 'Show fewer categories' : 'Show all 22 categories';
        }
    });

    root.addEventListener('click', (e) => {
        // Category tile click (toggle off if clicking already active category)
        const catBtn = e.target.closest('[data-cat]');
        if (catBtn) {
            const clicked = catBtn.dataset.cat;
            const current = hiddenCategory?.value || '';
            if (hiddenCategory) hiddenCategory.value = clicked === current ? '' : clicked;
            if (hiddenSpecialty) hiddenSpecialty.value = '';
            loadDirectoryUrl(buildQueryUrl(), { pushHistory: true });
            return;
        }

        // Specialty pill click
        const specBtn = e.target.closest('[data-spec]');
        if (specBtn) {
            if (hiddenSpecialty) hiddenSpecialty.value = specBtn.dataset.spec || '';
            loadDirectoryUrl(buildQueryUrl(), { pushHistory: true });
            return;
        }

        // 4.8+ Rated toggle
        const ratingBtn = e.target.closest('[data-rating-filter]');
        if (ratingBtn) {
            const next = hiddenTopRated?.value !== '1';
            if (hiddenTopRated) hiddenTopRated.value = next ? '1' : '';
            loadDirectoryUrl(buildQueryUrl(), { pushHistory: true });
            return;
        }

        // Grid / List view toggle
        const viewBtn = e.target.closest('[data-view]');
        if (viewBtn && !viewBtn.hasAttribute('data-grid')) {
            currentView = viewBtn.dataset.view;
            restoreGridViewAndCompareCheckboxes();
            return;
        }

        // Chip removal, reset links, pagination links
        const ajaxLink = e.target.closest('[data-chip-link], [data-reset-link], [data-page-link]');
        if (ajaxLink) {
            e.preventDefault();
            const isPage = ajaxLink.hasAttribute('data-page-link');
            loadDirectoryUrl(ajaxLink.href, { scrollToResults: isPage, pushHistory: true });
            return;
        }

        // Save heart toggle -> POST /vendors/{vendor}/save
        const heart = e.target.closest('[data-save]');
        if (heart) {
            handleToggleSave(heart);
            return;
        }

        // View Packages -> GET /vendors/{slug}
        const viewVendorBtn = e.target.closest('[data-view-vendor]');
        if (viewVendorBtn) {
            e.preventDefault();
            openVendorQuickView(viewVendorBtn.dataset.detailUrl);
        }
    });

    // Sort dropdown (delegated because results region refreshes)
    root.addEventListener('change', (e) => {
        const sortSel = e.target.closest('[data-sort]');
        if (sortSel) {
            if (hiddenSort) hiddenSort.value = sortSel.value === 'recommended' ? '' : sortSel.value;
            loadDirectoryUrl(buildQueryUrl(), { pushHistory: true });
            return;
        }

        // Compare checkboxes
        const box = e.target.closest('[data-compare]');
        if (box) {
            const id = box.dataset.compare;
            if (box.checked) {
                if (compareMap.size >= MAX_COMPARE) {
                    box.checked = false;
                    showToast(`You can compare up to ${MAX_COMPARE} vendors at a time`);
                    return;
                }
                compareMap.set(id, { id, name: box.dataset.name, bg: box.dataset.bg });
            } else {
                compareMap.delete(id);
            }
            renderTray();
        }
    });

    // Header Saved Shortlist filter button
    savedHeaderBtn?.addEventListener('click', (e) => {
        e.preventDefault();
        const next = hiddenSavedOnly?.value !== '1';
        if (hiddenSavedOnly) hiddenSavedOnly.value = next ? '1' : '';
        press(savedHeaderBtn, next);
        loadDirectoryUrl(buildQueryUrl(), { scrollToResults: next, pushHistory: true });
        if (next) showToast('Showing your saved vendors');
    });

    // Browser Back / Forward support
    window.addEventListener('popstate', () => {
        loadDirectoryUrl(window.location.href, { pushHistory: false });
    });

    // ---------- Persistent Save Shortlist (Backend POST) ----------
    async function handleToggleSave(heart) {
        const saveUrl = heart.dataset.saveUrl;
        if (!saveUrl) return;

        heart.disabled = true;
        try {
            const res = await fetch(saveUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!res.ok) throw new Error('Save failed');
            const data = await res.json();

            press(heart, Boolean(data.saved));

            if (savedCountBadge) {
                savedCountBadge.textContent = String(data.count);
                savedCountBadge.hidden = data.count === 0;
            }
            if (savedHeaderBtn) {
                savedHeaderBtn.setAttribute('aria-label', `Saved vendors (${data.count})`);
            }

            showToast(
                data.saved
                    ? `Saved ${data.vendor_name} to shortlist`
                    : `Removed ${data.vendor_name} from shortlist`
            );

            // If viewing saved-only shortlist and user unsaved an item, refresh list from backend
            if (!data.saved && hiddenSavedOnly?.value === '1') {
                loadDirectoryUrl(buildQueryUrl());
            }
        } catch {
            showToast('Could not update saved shortlist. Please try again.');
        } finally {
            heart.disabled = false;
        }
    }

    // ---------- Compare Tray & Backend Compare Modal ----------
    function renderTray() {
        if (!tray) return;
        const selected = [...compareMap.values()];
        tray.hidden = selected.length === 0;
        if (!selected.length) return;

        const noun = tray.dataset.noun || 'Vendors';
        $('[data-tray-title]', tray).textContent = `${selected.length} ${selected.length === 1 ? noun.replace(/s$/, '') : noun} Selected`;
        $('[data-tray-count]', tray).textContent = `${selected.length} of ${MAX_COMPARE} Max`;
        $('[data-tray-names]', tray).textContent = selected.map((v) => v.name).join(' • ');
        $('[data-tray-n]', tray).textContent = String(selected.length);
        $('[data-tray-go]', tray).disabled = selected.length < 2;

        const avatars = $('[data-tray-avatars]', tray);
        avatars.replaceChildren(
            ...selected.map((v) => {
                const dot = document.createElement('span');
                dot.className =
                    'inline-flex size-9 items-center justify-center rounded-full border-2 border-white text-[11px] font-bold text-white shadow-sm';
                dot.style.background = v.bg;
                dot.textContent = v.name.trim().charAt(0);
                return dot;
            })
        );
    }

    $('[data-tray-clear]', tray ?? root)?.addEventListener('click', () => {
        compareMap.clear();
        $$('[data-compare]').forEach((c) => (c.checked = false));
        renderTray();
    });

    $('[data-tray-go]', tray ?? root)?.addEventListener('click', async () => {
        if (compareMap.size < 2 || !compareModal || !compareBody) return;

        const ids = [...compareMap.keys()].join(',');
        const params = new URLSearchParams({ ids });
        if (dateInput?.value) params.set('date', dateInput.value);

        compareBody.innerHTML = '<p class="py-8 text-center text-[13px] text-muted">Loading live comparison data...</p>';
        compareModal.hidden = false;

        try {
            const res = await fetch(`${compareUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!res.ok) throw new Error('Compare failed');
            const { vendors } = await res.json();

            if (!vendors || vendors.length < 2) {
                compareBody.innerHTML = '<p class="py-6 text-center text-[13px] text-muted">Select at least two approved vendors to compare.</p>';
                return;
            }

            const headers = vendors
                .map((v) => `<td class="font-serif text-[16px] font-semibold text-wine-dark">${escapeHtml(v.name)}</td>`)
                .join('');
            const categories = vendors.map((v) => `<td class="text-muted">${escapeHtml(v.category)}</td>`).join('');
            const prices = vendors
                .map(
                    (v) =>
                        `<td><strong class="font-semibold text-ink">LKR ${Number(v.starting_price).toLocaleString('en-US')}</strong>${
                            v.price_note ? `<span class="mt-0.5 block text-[11px] text-muted">${escapeHtml(v.price_note)}</span>` : ''
                        }</td>`
                )
                .join('');
            const ratings = vendors
                .map(
                    (v) =>
                        `<td><strong class="text-ink">★ ${escapeHtml(v.rating)}</strong> <span class="text-muted">(${escapeHtml(v.reviews_count)} reviews)</span></td>`
                )
                .join('');
            const locs = vendors.map((v) => `<td class="text-muted">${escapeHtml(v.location)}</td>`).join('');
            const avail = vendors
                .map((v) => {
                    if (!v.checked_date) return '<td class="text-muted">Select a wedding date to check</td>';
                    return `<td>${v.is_available ? `Open on ${escapeHtml(fmtDate(v.checked_date))}` : `Booked on ${escapeHtml(fmtDate(v.checked_date))}`}</td>`;
                })
                .join('');
            const tags = vendors
                .map((v) => `<td class="text-muted">${escapeHtml((v.tags || []).join(', ') || '—')}</td>`)
                .join('');

            compareBody.innerHTML = `
                <div class="overflow-x-auto">
                    <table class="ux-compare-table">
                        <tbody>
                            <tr><th>Vendor</th>${headers}</tr>
                            <tr><th>Category</th>${categories}</tr>
                            <tr><th>Starting Price</th>${prices}</tr>
                            <tr><th>Rating</th>${ratings}</tr>
                            <tr><th>Coverage Area</th>${locs}</tr>
                            <tr><th>Availability</th>${avail}</tr>
                            <tr><th>Specialties</th>${tags}</tr>
                        </tbody>
                    </table>
                </div>`;
        } catch {
            compareBody.innerHTML = '<p class="py-6 text-center text-[13px] text-[#b3303f]">Unable to load comparison right now. Please try again.</p>';
        }
    });

    // ---------- Quick-View Vendor Modal & Real Quote Inquiry Form ----------
    async function openVendorQuickView(detailUrl) {
        if (!detailUrl || !previewModal || !previewBody) return;

        const url = new URL(detailUrl, window.location.origin);
        if (dateInput?.value) url.searchParams.set('date', dateInput.value);

        previewBody.innerHTML = '<p class="py-10 text-center text-[13px] text-muted">Loading vendor packages...</p>';
        previewModal.hidden = false;

        try {
            const res = await fetch(url.toString(), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!res.ok) throw new Error('Load failed');
            const v = await res.json();

            const tagPills = (v.tags || [])
                .map(
                    (t) =>
                        `<span class="rounded-md bg-[#f3efe9] px-2.5 py-1 text-[11px] font-medium text-[#5b4a4f]">${escapeHtml(t)}</span>`
                )
                .join('');

            const packageCards = (v.packages || [])
                .map(
                    (pkg) => `
                    <div class="rounded-lg bg-white p-3 shadow-xs ${pkg.featured ? 'ux-pkg-featured' : ''}">
                        <span class="block text-[11px] font-semibold ${pkg.featured ? 'text-wine' : 'text-muted'}">${escapeHtml(pkg.tier)}</span>
                        <strong class="mt-1 block font-serif text-[16px] text-wine-dark">LKR ${Number(pkg.price).toLocaleString('en-US')}</strong>
                        <span class="mt-1 block text-[11px] text-muted">${escapeHtml(pkg.summary)}</span>
                    </div>`
                )
                .join('');

            const availText = v.checked_date
                ? v.is_available
                    ? `Available for ${escapeHtml(fmtDate(v.checked_date))}`
                    : `Booked on ${escapeHtml(fmtDate(v.checked_date))} — ask about alternate dates`
                : 'Select a wedding date to verify live availability';

            const defaultName = escapeHtml(root.dataset.userName || '');
            const defaultEmail = escapeHtml(root.dataset.userEmail || '');
            const defaultPhone = escapeHtml(root.dataset.userPhone || '');
            const defaultDate = escapeHtml(v.checked_date || dateInput?.value || '');

            const bannerHtml = v.cover_image_url
                ? `<div class="relative mb-4 h-[176px] overflow-hidden rounded-xl" style="background:${escapeHtml(v.card_gradient || '')}">
                        <img src="${escapeHtml(v.cover_image_url)}" alt="${escapeHtml(v.name)}" class="size-full object-cover object-center">
                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/45 via-transparent to-transparent"></div>
                        <span class="absolute bottom-3 left-3 rounded-full bg-white/92 px-2.5 py-1 text-[10px] font-bold uppercase tracking-[.05em] text-wine-dark shadow-xs">${escapeHtml(v.category)}</span>
                   </div>`
                : '';

            previewBody.innerHTML = `
                ${bannerHtml}
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-[11.5px] font-semibold text-gold-ink">${escapeHtml(v.category)} • ${escapeHtml(v.location)}</p>
                        <h3 class="mt-1 font-serif text-[22px] font-bold text-wine-dark">${escapeHtml(v.name)}</h3>
                    </div>
                    <span class="inline-flex items-center gap-1 rounded-lg bg-gold-bg/70 px-2.5 py-1 text-[12px] font-bold text-ink">
                        ★ ${escapeHtml(v.rating)} <span class="font-medium text-muted">(${escapeHtml(v.reviews_count)})</span>
                    </span>
                </div>
                <p class="mt-3 text-[13px] leading-relaxed text-muted">${escapeHtml(v.description || '')}</p>
                ${tagPills ? `<div class="mt-4 flex flex-wrap gap-2">${tagPills}</div>` : ''}
                <div class="ux-pkg-box">
                    <h4 class="text-[12px] font-bold uppercase tracking-[.05em] text-wine-dark">Packages &amp; Pricing</h4>
                    <div class="mt-3 grid gap-2.5 sm:grid-cols-3">${packageCards}</div>
                </div>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-[12px] text-muted">
                    <span>${availText}</span>
                    ${v.contact_phone ? `<span class="font-medium text-ink">${escapeHtml(v.contact_phone)}</span>` : ''}
                </div>
                <form data-inquiry-form action="${escapeHtml(v.inquire_url)}" method="POST" class="mt-5 space-y-3 border-t border-line pt-4">
                    <h4 class="text-[13px] font-bold text-wine-dark">Request Availability &amp; Quote</h4>
                    <div data-inquiry-error hidden class="rounded-lg bg-[#fde3e3] px-3 py-2 text-[12px] font-medium text-[#b3303f]"></div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <input type="text" name="couple_name" value="${defaultName}" required placeholder="Your name (e.g. Amaya & Kavinda)"
                               class="h-10 rounded-lg bg-[#f6f2ee] px-3 text-[12.5px] text-ink outline-none focus:ring-[3px] focus:ring-wine/15">
                        <input type="email" name="email" value="${defaultEmail}" required placeholder="Email address"
                               class="h-10 rounded-lg bg-[#f6f2ee] px-3 text-[12.5px] text-ink outline-none focus:ring-[3px] focus:ring-wine/15">
                    </div>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <input type="tel" name="phone" value="${defaultPhone}" required placeholder="Phone / WhatsApp"
                               class="h-10 rounded-lg bg-[#f6f2ee] px-3 text-[12.5px] text-ink outline-none focus:ring-[3px] focus:ring-wine/15">
                        <input type="date" name="wedding_date" value="${defaultDate}"
                               class="h-10 rounded-lg bg-[#f6f2ee] px-3 text-[12.5px] text-ink outline-none focus:ring-[3px] focus:ring-wine/15">
                        <select name="package_tier" class="h-10 rounded-lg bg-[#f6f2ee] px-3 text-[12.5px] text-ink outline-none focus:ring-[3px] focus:ring-wine/15">
                            <option value="Essential">Essential Tier</option>
                            <option value="Signature" selected>Signature Tier</option>
                            <option value="Complete">Complete Tier</option>
                        </select>
                    </div>
                    <textarea name="message" rows="3" required minlength="10"
                              placeholder="Share your venue, guest count, ceremony type, and any questions..."
                              class="w-full rounded-lg bg-[#f6f2ee] p-3 text-[12.5px] text-ink outline-none focus:ring-[3px] focus:ring-wine/15"></textarea>
                    <div class="flex items-center justify-end gap-2">
                        <button type="button" data-modal-close class="h-10 rounded-full bg-chip px-4 text-[12px] font-semibold text-wine-dark hover:bg-[#ead8d4]">Cancel</button>
                        <button type="submit" data-inquiry-submit
                                class="inline-flex h-10 items-center rounded-full bg-wine-dark px-5 text-[12.5px] font-semibold text-white transition hover:bg-wine disabled:opacity-60">
                            Send Inquiry
                        </button>
                    </div>
                </form>`;
        } catch {
            previewBody.innerHTML = '<p class="py-8 text-center text-[13px] text-[#b3303f]">Unable to load vendor details. Please try again.</p>';
        }
    }

    // Submit real quote inquiry -> POST /vendors/{vendor}/inquire
    document.addEventListener('submit', async (e) => {
        const inqForm = e.target.closest('[data-inquiry-form]');
        if (!inqForm) return;
        e.preventDefault();

        const submitBtn = inqForm.querySelector('[data-inquiry-submit]');
        const errBox = inqForm.querySelector('[data-inquiry-error]');
        if (errBox) errBox.hidden = true;
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Sending...';
        }

        try {
            const formData = new FormData(inqForm);
            const res = await fetch(inqForm.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });

            const data = await res.json();
            if (!res.ok) {
                const firstErr = data.errors
                    ? Object.values(data.errors).flat()[0]
                    : data.message || 'Please check the form fields.';
                if (errBox) {
                    errBox.textContent = firstErr;
                    errBox.hidden = false;
                }
                return;
            }

            if (previewModal) previewModal.hidden = true;
            showToast(data.message || 'Inquiry sent successfully!');
        } catch {
            if (errBox) {
                errBox.textContent = 'Network error. Please try again.';
                errBox.hidden = false;
            }
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Send Inquiry';
            }
        }
    });

    // Close modals on backdrop, close button, or Escape
    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-modal-close]')) {
            const backdrop = e.target.closest('.ux-modal-backdrop');
            if (backdrop) backdrop.hidden = true;
            return;
        }
        if (e.target.classList.contains('ux-modal-backdrop')) {
            e.target.hidden = true;
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (compareModal) compareModal.hidden = true;
            if (previewModal) previewModal.hidden = true;
        }
    });

    // Initial UI sync
    updateBudgetUI(budgetSlider?.value || budgetMax);
    updateDateLabels();
    renderTray();
}
