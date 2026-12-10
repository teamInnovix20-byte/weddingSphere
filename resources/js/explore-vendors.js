// ---------------------------------------------------------
// Curated Wedding Directory (Explore Vendors)
// Client-side search, region/date/budget/availability/rating/saved/specialty
// filters, sorting, grid/list layout toggle, compare tray & side-by-side modal,
// vendor packages quick-view modal, pagination, and toast notifications.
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

    // ---------- Toast helper ----------
    const toastEl = document.querySelector('[data-toast]');
    let toastTimer = null;
    function showToast(msg) {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('is-visible'), 2400);
    }

    // ---------- Element references ----------
    const grid = $('[data-grid]');
    const cards = $$('[data-card]', grid);
    const originalOrder = [...cards];
    const emptyState = $('[data-empty-state]');
    const chipsContainer = $('[data-chips]');
    const resultTitle = $('[data-result-title]');
    const shownCountEl = $('[data-shown-count]');
    const totalCountEl = $('[data-total]');
    const totalNounEl = $('[data-total-noun]');

    const searchForm = $('[data-search-form]');
    const queryInput = $('[data-query-input]');
    const queryClearBtn = $('[data-query-clear]');
    const regionSelect = $('[data-region-select]');
    const dateInput = $('[data-date-input]');
    const budgetSlider = $('[data-budget-slider]');
    const budgetReadout = $('[data-budget-readout]');
    const budgetPresets = $$('[data-budget-preset]');
    const availCheckbox = $('[data-avail-toggle] input');
    const ratingFilterBtn = $('[data-rating-filter]');
    const savedHeaderBtn = document.querySelector('[data-saved-filter]');
    const savedCountBadge = document.querySelector('[data-saved-count]');
    const sortSelect = $('[data-sort]');

    // ---------- Filter State ----------
    const state = {
        query: queryInput?.value || '',
        region: regionSelect?.value || 'all',
        maxBudget: 250000,
        availableOnly: false,
        topRatedOnly: false,
        savedOnly: false,
        spec: 'all',
        categoryLabel: 'Photography',
        categoryTitle: 'Photography',
        categoryCount: 218,
        sort: 'recommended',
        date: dateInput?.value || '2027-01-23',
    };

    const fmtLKR = (val) =>
        val >= 250000
            ? 'Any Budget (Up to LKR 250,000+)'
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

    function updateBudgetUI() {
        if (budgetReadout) budgetReadout.textContent = fmtLKR(state.maxBudget);
        if (budgetSlider) budgetSlider.value = String(state.maxBudget);
        budgetPresets.forEach((btn) => {
            press(btn, Number(btn.dataset.budgetPreset) === state.maxBudget);
        });
    }

    function updateSavedCount() {
        const savedCards = cards.filter(
            (c) => c.querySelector('[data-save]')?.getAttribute('aria-pressed') === 'true'
        );
        const count = savedCards.length;
        if (savedCountBadge) {
            savedCountBadge.textContent = String(count);
            savedCountBadge.hidden = count === 0;
        }
        if (savedHeaderBtn) {
            savedHeaderBtn.setAttribute('aria-label', `Saved vendors (${count})`);
            press(savedHeaderBtn, state.savedOnly);
        }
    }

    function renderChips() {
        if (!chipsContainer) return;
        const chips = [];

        if (state.query.trim()) {
            chips.push({ key: 'query', label: `"${state.query.trim()}"` });
        }
        if (state.region !== 'all' && regionSelect) {
            const opt = regionSelect.options[regionSelect.selectedIndex];
            chips.push({ key: 'region', label: opt ? opt.textContent.trim() : state.region });
        }
        if (state.maxBudget < 250000) {
            chips.push({ key: 'budget', label: `Under LKR ${state.maxBudget.toLocaleString('en-US')}` });
        }
        if (state.availableOnly) {
            chips.push({ key: 'avail', label: `Open on ${fmtDate(state.date)}` });
        }
        if (state.topRatedOnly) {
            chips.push({ key: 'rating', label: 'Rated 4.8+ Only', gold: true });
        }
        if (state.savedOnly) {
            chips.push({ key: 'saved', label: 'Saved Shortlist', gold: true });
        }
        if (state.spec !== 'all') {
            const activeSpecBtn = $(`[data-spec="${state.spec}"]`);
            chips.push({ key: 'spec', label: activeSpecBtn ? activeSpecBtn.textContent.trim() : state.spec });
        }

        chipsContainer.innerHTML = '';
        if (!chips.length) {
            chipsContainer.hidden = true;
            return;
        }

        chipsContainer.hidden = false;
        chips.forEach((chip) => {
            const span = document.createElement('span');
            span.className = chip.gold
                ? 'inline-flex items-center gap-1.5 rounded-full bg-gold-bg px-3 py-1 text-[11px] font-semibold text-gold-ink'
                : 'inline-flex items-center gap-1.5 rounded-full bg-[#f3efe9] px-3 py-1 text-[11px] font-semibold text-ink';
            span.innerHTML = `<span>${escapeHtml(chip.label)}</span>
                <button type="button" data-clear-key="${escapeHtml(chip.key)}" aria-label="Remove ${escapeHtml(chip.label)} filter" class="text-muted transition hover:text-wine">
                    <svg class="icon" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>`;
            chipsContainer.appendChild(span);
        });

        const resetBtn = document.createElement('button');
        resetBtn.type = 'button';
        resetBtn.dataset.resetAll = 'true';
        resetBtn.className = 'text-[11.5px] font-bold text-wine-dark underline underline-offset-2 transition hover:text-wine';
        resetBtn.textContent = 'Clear all';
        chipsContainer.appendChild(resetBtn);
    }

    function applyFilters() {
        const q = state.query.trim().toLowerCase();
        let visibleCount = 0;

        cards.forEach((card) => {
            const name = (card.dataset.name || '').toLowerCase();
            const desc = (card.dataset.desc || '').toLowerCase();
            const location = (card.dataset.location || '').toLowerCase();
            const tags = (card.dataset.tags || '').toLowerCase();
            const regions = (card.dataset.regions || '').split(',');
            const specs = (card.dataset.specs || '').split(',');
            const price = Number(card.dataset.price || 0);
            const rating = Number(card.dataset.rating || 0);
            const isAvailable = card.dataset.available === 'true';
            const isSaved = card.querySelector('[data-save]')?.getAttribute('aria-pressed') === 'true';

            let match = true;
            if (q && !(name.includes(q) || desc.includes(q) || location.includes(q) || tags.includes(q))) match = false;
            if (state.region !== 'all' && !regions.includes(state.region) && !regions.includes('all')) match = false;
            if (state.maxBudget < 250000 && price > state.maxBudget) match = false;
            if (state.availableOnly && !isAvailable) match = false;
            if (state.topRatedOnly && rating < 4.8) match = false;
            if (state.savedOnly && !isSaved) match = false;
            if (state.spec !== 'all' && !specs.includes(state.spec)) match = false;

            card.hidden = !match;
            if (match) visibleCount++;
        });

        // Apply sort order
        const list = [...originalOrder];
        const num = (el, key) => Number(el.dataset[key] || 0);
        if (state.sort === 'price-asc') list.sort((a, b) => num(a, 'price') - num(b, 'price'));
        else if (state.sort === 'price-desc') list.sort((a, b) => num(b, 'price') - num(a, 'price'));
        else if (state.sort === 'rating') list.sort((a, b) => num(b, 'rating') - num(a, 'rating'));
        grid.append(...list);

        if (emptyState) emptyState.hidden = visibleCount > 0;
        if (resultTitle) {
            const hasActiveFilters = Boolean(
                q ||
                    state.region !== 'all' ||
                    state.maxBudget < 250000 ||
                    state.availableOnly ||
                    state.topRatedOnly ||
                    state.savedOnly ||
                    state.spec !== 'all'
            );
            resultTitle.textContent = hasActiveFilters
                ? `${visibleCount} Matching ${state.categoryTitle} ${visibleCount === 1 ? 'Vendor' : 'Vendors'}`
                : `${state.categoryCount} ${state.categoryTitle} Vendors`;
        }
        if (shownCountEl) shownCountEl.textContent = visibleCount === 0 ? '0' : `1 - ${visibleCount}`;
        if (totalCountEl) totalCountEl.textContent = String(state.categoryCount);
        if (totalNounEl) totalNounEl.textContent = state.categoryTitle;
        if (queryClearBtn) queryClearBtn.hidden = !state.query.length;

        renderChips();
    }

    function resetAllFilters() {
        state.query = '';
        state.region = 'all';
        state.maxBudget = 250000;
        state.availableOnly = false;
        state.topRatedOnly = false;
        state.savedOnly = false;
        state.spec = 'all';

        if (queryInput) queryInput.value = '';
        if (regionSelect) regionSelect.value = 'all';
        if (availCheckbox) availCheckbox.checked = false;
        press(ratingFilterBtn, false);
        press(savedHeaderBtn, false);
        $$('[data-spec]').forEach((p) => press(p, p.dataset.spec === 'all'));
        updateBudgetUI();
        applyFilters();
    }

    // ---------- Search, Region, Date, Budget, Availability ----------
    searchForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        applyFilters();
        resultTitle?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    queryInput?.addEventListener('input', () => {
        state.query = queryInput.value;
        applyFilters();
    });

    queryClearBtn?.addEventListener('click', () => {
        state.query = '';
        if (queryInput) {
            queryInput.value = '';
            queryInput.focus();
        }
        applyFilters();
    });

    regionSelect?.addEventListener('change', () => {
        state.region = regionSelect.value;
        applyFilters();
    });

    dateInput?.addEventListener('change', () => {
        if (!dateInput.value) return;
        state.date = dateInput.value;
        const label = fmtDate(dateInput.value);
        $$('[data-date-label]').forEach((el) => (el.textContent = label));
        applyFilters();
    });

    budgetSlider?.addEventListener('input', () => {
        state.maxBudget = Number(budgetSlider.value);
        updateBudgetUI();
        applyFilters();
    });

    budgetPresets.forEach((btn) => {
        btn.addEventListener('click', () => {
            state.maxBudget = Number(btn.dataset.budgetPreset);
            updateBudgetUI();
            applyFilters();
        });
    });

    availCheckbox?.addEventListener('change', () => {
        state.availableOnly = availCheckbox.checked;
        applyFilters();
    });

    ratingFilterBtn?.addEventListener('click', () => {
        state.topRatedOnly = !state.topRatedOnly;
        press(ratingFilterBtn, state.topRatedOnly);
        applyFilters();
    });

    savedHeaderBtn?.addEventListener('click', (e) => {
        e.preventDefault();
        state.savedOnly = !state.savedOnly;
        press(savedHeaderBtn, state.savedOnly);
        applyFilters();
        if (state.savedOnly) {
            resultTitle?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            showToast('Showing your saved vendors');
        }
    });

    sortSelect?.addEventListener('change', () => {
        state.sort = sortSelect.value;
        applyFilters();
    });

    // Dynamic chip removal & reset
    root.addEventListener('click', (e) => {
        const clearBtn = e.target.closest('[data-clear-key]');
        if (clearBtn) {
            const key = clearBtn.dataset.clearKey;
            if (key === 'query') {
                state.query = '';
                if (queryInput) queryInput.value = '';
            }
            if (key === 'region') {
                state.region = 'all';
                if (regionSelect) regionSelect.value = 'all';
            }
            if (key === 'budget') {
                state.maxBudget = 250000;
                updateBudgetUI();
            }
            if (key === 'avail') {
                state.availableOnly = false;
                if (availCheckbox) availCheckbox.checked = false;
            }
            if (key === 'rating') {
                state.topRatedOnly = false;
                press(ratingFilterBtn, false);
            }
            if (key === 'saved') {
                state.savedOnly = false;
                press(savedHeaderBtn, false);
            }
            if (key === 'spec') {
                state.spec = 'all';
                $$('[data-spec]').forEach((p) => press(p, p.dataset.spec === 'all'));
            }
            applyFilters();
            return;
        }

        if (e.target.closest('[data-reset-all]')) {
            resetAllFilters();
            showToast('All filters cleared');
        }
    });

    // ---------- Categories & Expand All Toggle ----------
    const cats = $$('[data-cat]');
    const extraCats = $$('[data-cat-extra]');
    const toggleCatsBtn = $('[data-toggle-cats]');
    let catsExpanded = false;

    function setCatsExpanded(expanded) {
        catsExpanded = expanded;
        extraCats.forEach((tile) => (tile.hidden = !catsExpanded));
        toggleCatsBtn?.setAttribute('aria-expanded', String(catsExpanded));
        const labelSpan = toggleCatsBtn?.querySelector('[data-toggle-cats-label]');
        if (labelSpan) {
            labelSpan.textContent = catsExpanded ? 'Show fewer categories' : 'Show all 22 categories';
        }
    }

    function selectCategoryTile(tile) {
        cats.forEach((t) => press(t, t === tile));
        state.categoryLabel = tile.dataset.label;
        state.categoryTitle = tile.dataset.title;
        state.categoryCount = Number(tile.dataset.count || 0);
        state.spec = 'all';

        const allSpec = $('[data-spec-all]');
        if (allSpec) allSpec.textContent = `All ${state.categoryLabel} (${state.categoryCount})`;
        $$('[data-spec-only]').forEach((p) => (p.hidden = p.dataset.specOnly !== tile.dataset.cat));
        $$('[data-spec]').forEach((p) => press(p, p.dataset.spec === 'all'));
        applyFilters();
    }

    toggleCatsBtn?.addEventListener('click', () => {
        setCatsExpanded(!catsExpanded);
    });

    cats.forEach((tile) => {
        tile.addEventListener('click', () => selectCategoryTile(tile));
    });

    $$('[data-spec]').forEach((pill) => {
        pill.addEventListener('click', () => {
            state.spec = pill.dataset.spec;
            $$('[data-spec]').forEach((p) => press(p, p === pill));
            applyFilters();
        });
    });

    // ---------- Save Hearts ----------
    root.addEventListener('click', (e) => {
        const heart = e.target.closest('[data-save]');
        if (!heart) return;
        const next = heart.getAttribute('aria-pressed') !== 'true';
        press(heart, next);
        const card = heart.closest('[data-card]');
        const vName = card?.dataset.name || 'Vendor';
        updateSavedCount();
        if (state.savedOnly) applyFilters();
        showToast(next ? `Saved ${vName} to shortlist` : `Removed ${vName} from shortlist`);
    });

    // ---------- Grid / List Toggle ----------
    $$('[data-view]').forEach((btn) => {
        if (btn === grid) return;
        btn.addEventListener('click', () => {
            $$('[data-view]').forEach((b) => b !== grid && press(b, b === btn));
            if (grid) grid.dataset.view = btn.dataset.view;
        });
    });

    // ---------- Compare Tray + Modal ----------
    const tray = $('[data-compare-tray]');
    const compareModal = document.querySelector('[data-compare-modal]');
    const compareBody = document.querySelector('[data-compare-body]');
    const MAX = 4;

    function renderTray() {
        if (!tray) return;
        const ticked = $$('[data-compare]:checked');
        tray.hidden = ticked.length === 0;
        if (!ticked.length) return;

        const noun = tray.dataset.noun || 'Vendors';
        $('[data-tray-title]', tray).textContent = `${ticked.length} ${ticked.length === 1 ? noun.replace(/s$/, '') : noun} Selected`;
        $('[data-tray-count]', tray).textContent = `${ticked.length} of ${MAX} Max`;
        $('[data-tray-names]', tray).textContent = ticked.map((c) => c.dataset.name).join(' • ');
        $('[data-tray-n]', tray).textContent = String(ticked.length);
        $('[data-tray-go]', tray).disabled = ticked.length < 2;

        const avatars = $('[data-tray-avatars]', tray);
        avatars.replaceChildren(
            ...ticked.map((c) => {
                const dot = document.createElement('span');
                dot.className =
                    'inline-flex size-9 items-center justify-center rounded-full border-2 border-white text-[11px] font-bold text-white shadow-sm';
                dot.style.background = c.dataset.bg;
                dot.textContent = c.dataset.name.trim().charAt(0);
                return dot;
            })
        );
    }

    root.addEventListener('change', (e) => {
        const box = e.target.closest('[data-compare]');
        if (!box) return;
        if (box.checked && $$('[data-compare]:checked').length > MAX) {
            box.checked = false;
            showToast(`You can compare up to ${MAX} vendors at a time`);
        }
        renderTray();
    });

    $('[data-tray-clear]', tray ?? root)?.addEventListener('click', () => {
        $$('[data-compare]').forEach((c) => (c.checked = false));
        renderTray();
    });

    $('[data-tray-go]', tray ?? root)?.addEventListener('click', () => {
        const ticked = $$('[data-compare]:checked');
        if (ticked.length < 2 || !compareModal || !compareBody) return;
        const selectedCards = ticked.map((c) => c.closest('[data-card]')).filter(Boolean);

        const headers = selectedCards
            .map((c) => `<td class="font-serif text-[16px] font-semibold text-wine-dark">${escapeHtml(c.dataset.name)}</td>`)
            .join('');
        const prices = selectedCards
            .map((c) => `<td class="font-semibold text-ink">LKR ${Number(c.dataset.price).toLocaleString('en-US')}</td>`)
            .join('');
        const ratings = selectedCards
            .map(
                (c) =>
                    `<td><strong class="text-ink">★ ${escapeHtml(c.dataset.rating)}</strong> <span class="text-muted">(${escapeHtml(c.dataset.reviews)} reviews)</span></td>`
            )
            .join('');
        const locs = selectedCards
            .map((c) => `<td class="text-muted">${escapeHtml(c.dataset.location)}</td>`)
            .join('');
        const avail = selectedCards
            .map(
                (c) =>
                    `<td>${c.dataset.available === 'true' ? `Open on ${escapeHtml(fmtDate(state.date))}` : 'Limited — 1 slot left'}</td>`
            )
            .join('');
        const tags = selectedCards
            .map((c) => `<td class="text-muted">${escapeHtml((c.dataset.tags || '').split(',').join(', '))}</td>`)
            .join('');

        compareBody.innerHTML = `
            <div class="overflow-x-auto">
                <table class="ux-compare-table">
                    <tbody>
                        <tr><th>Vendor</th>${headers}</tr>
                        <tr><th>Starting Price</th>${prices}</tr>
                        <tr><th>Rating</th>${ratings}</tr>
                        <tr><th>Coverage Area</th>${locs}</tr>
                        <tr><th>Availability</th>${avail}</tr>
                        <tr><th>Specialties</th>${tags}</tr>
                    </tbody>
                </table>
            </div>`;
        compareModal.hidden = false;
    });

    // ---------- Vendor Quick View Modal ----------
    const previewModal = document.querySelector('[data-preview-modal]');
    const previewBody = document.querySelector('[data-preview-body]');

    root.addEventListener('click', (e) => {
        const viewBtn = e.target.closest('[data-view-vendor]');
        if (!viewBtn || !previewModal || !previewBody) return;
        e.preventDefault();
        const card = viewBtn.closest('[data-card]');
        if (!card) return;

        const basePrice = Number(card.dataset.price || 85000);
        const fullPkg = Math.round((basePrice * 1.45) / 5000) * 5000;
        const royalPkg = Math.round((basePrice * 2.1) / 5000) * 5000;
        const tagPills = (card.dataset.tags || '')
            .split(',')
            .map(
                (t) =>
                    `<span class="rounded-md bg-[#f3efe9] px-2.5 py-1 text-[11px] font-medium text-[#5b4a4f]">${escapeHtml(t.trim())}</span>`
            )
            .join('');

        previewBody.innerHTML = `
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-[11.5px] font-semibold text-gold-ink">${escapeHtml(card.dataset.location)}</p>
                    <h3 class="mt-1 font-serif text-[22px] font-bold text-wine-dark">${escapeHtml(card.dataset.name)}</h3>
                </div>
                <span class="inline-flex items-center gap-1 rounded-lg bg-gold-bg/70 px-2.5 py-1 text-[12px] font-bold text-ink">
                    ★ ${escapeHtml(card.dataset.rating)} <span class="font-medium text-muted">(${escapeHtml(card.dataset.reviews)})</span>
                </span>
            </div>
            <p class="mt-3 text-[13px] leading-relaxed text-muted">${escapeHtml(card.dataset.desc)}</p>
            <div class="mt-4 flex flex-wrap gap-2">${tagPills}</div>
            <div class="ux-pkg-box">
                <h4 class="text-[12px] font-bold uppercase tracking-[.05em] text-wine-dark">Estimated Packages</h4>
                <div class="mt-3 grid gap-2.5 sm:grid-cols-3">
                    <div class="rounded-lg bg-white p-3 shadow-xs">
                        <span class="block text-[11px] font-semibold text-muted">Essential</span>
                        <strong class="mt-1 block font-serif text-[16px] text-wine-dark">LKR ${basePrice.toLocaleString('en-US')}</strong>
                        <span class="mt-1 block text-[11px] text-muted">Half-day coverage + digital gallery</span>
                    </div>
                    <div class="rounded-lg bg-white p-3 shadow-xs ux-pkg-featured">
                        <span class="block text-[11px] font-semibold text-wine">Signature</span>
                        <strong class="mt-1 block font-serif text-[16px] text-wine-dark">LKR ${fullPkg.toLocaleString('en-US')}</strong>
                        <span class="mt-1 block text-[11px] text-muted">Full wedding day + album &amp; highlights</span>
                    </div>
                    <div class="rounded-lg bg-white p-3 shadow-xs">
                        <span class="block text-[11px] font-semibold text-muted">Complete</span>
                        <strong class="mt-1 block font-serif text-[16px] text-wine-dark">LKR ${royalPkg.toLocaleString('en-US')}</strong>
                        <span class="mt-1 block text-[11px] text-muted">Pre-shoot, Poruwa &amp; homecoming</span>
                    </div>
                </div>
            </div>
            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                <span class="text-[12px] text-muted">${
                    card.dataset.available === 'true'
                        ? `Available for ${escapeHtml(fmtDate(state.date))}`
                        : 'Limited availability — inquire early'
                }</span>
                <button type="button" data-inquire-btn data-vendor-name="${escapeHtml(card.dataset.name)}"
                        class="inline-flex h-10 items-center rounded-full bg-wine-dark px-5 text-[12.5px] font-semibold text-white transition hover:bg-wine">
                    Request Availability &amp; Quote
                </button>
            </div>`;
        previewModal.hidden = false;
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
            return;
        }
        const inquire = e.target.closest('[data-inquire-btn]');
        if (inquire) {
            if (previewModal) previewModal.hidden = true;
            showToast(`Inquiry preview opened for ${inquire.dataset.vendorName}`);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (compareModal) compareModal.hidden = true;
            if (previewModal) previewModal.hidden = true;
        }
    });

    // ---------- Pagination (visual) ----------
    const pager = $('[data-pager]');
    pager?.addEventListener('click', (e) => {
        const page = e.target.closest('[data-page]');
        if (!page) return;
        $$('[data-page]', pager).forEach((b) => press(b, b === page));
        const first = Number(page.dataset.page) === 1;
        const prev = $('[data-prev]', pager);
        if (prev) prev.disabled = first;
    });

    // ---------- Apply URL query parameters if navigated from landing page / header ----------
    const params = new URLSearchParams(window.location.search);
    const categoryAliases = {
        venues: 'halls',
        decoration: 'floral',
        beauty: 'makeup',
        bridal: 'dressing',
        music: 'bands',
        cakes: 'cake',
        transport: 'cars',
    };
    const requestedCat = params.get('category');
    if (requestedCat) {
        const mapped = categoryAliases[requestedCat] || requestedCat;
        const targetTile = $(`[data-cat="${CSS.escape(mapped)}"]`);
        if (targetTile) {
            if (targetTile.hasAttribute('data-cat-extra')) {
                setCatsExpanded(true);
            }
            selectCategoryTile(targetTile);
        }
    }
    if (state.date) {
        const label = fmtDate(state.date);
        $$('[data-date-label]').forEach((el) => (el.textContent = label));
    }

    // Initial render
    updateBudgetUI();
    updateSavedCount();
    renderTray();
    applyFilters();
}
