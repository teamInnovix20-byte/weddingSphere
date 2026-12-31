// ---------------------------------------------------------
// Vendor Profile Page (/vendors/{slug})
// Real-time availability calendar synced with booking form,
// package tier tabs & live deposit calculator, save/share actions,
// portfolio lightbox, and AJAX direct booking request submission.
// ---------------------------------------------------------
const profileRoot = document.querySelector('[data-vendor-profile]');
if (profileRoot) {
    initVendorProfile(profileRoot);
}

function initVendorProfile(root) {
    const $ = (sel, scope = root) => scope.querySelector(sel);
    const $$ = (sel, scope = root) => [...scope.querySelectorAll(sel)];
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const lockedDates = new Set(JSON.parse(root.dataset.lockedDates || '[]'));
    const pendingDates = new Set(JSON.parse(root.dataset.pendingDates || '[]'));
    const gallery = JSON.parse(root.dataset.gallery || '[]');

    // ---------- Toast helper ----------
    const toastEl = document.querySelector('[data-toast]');
    let toastTimer = null;
    function showToast(msg) {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('is-visible'), 2800);
    }

    // ---------- Save Shortlist Toggle ----------
    const saveBtn = $('[data-profile-save]');
    saveBtn?.addEventListener('click', async () => {
        const url = saveBtn.dataset.saveUrl;
        if (!url) return;
        saveBtn.disabled = true;
        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!res.ok) throw new Error();
            const data = await res.json();
            saveBtn.setAttribute('aria-pressed', String(Boolean(data.saved)));
            showToast(data.saved ? `Saved ${data.vendor_name} to shortlist` : `Removed ${data.vendor_name} from shortlist`);
        } catch {
            showToast('Could not update saved shortlist. Please try again.');
        } finally {
            saveBtn.disabled = false;
        }
    });

    // ---------- Share Profile URL ----------
    const shareBtn = $('[data-profile-share]');
    shareBtn?.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(window.location.href);
            showToast('Profile link copied to clipboard');
        } catch {
            showToast('Copy the page URL from your browser address bar');
        }
    });

    // ---------- Package Tabs & Live Pricing Calculator ----------
    const tierTabs = $$('[data-tier-tab]');
    const packageCards = $$('[data-package-card]');
    const packageSelect = $('[data-booking-package]');
    const totalEl = $('[data-summary-total]');
    const depositEl = $('[data-summary-deposit]');
    const budgetWarningEl = $('[data-budget-warning]');
    const budgetWarningTextEl = $('[data-budget-warning-text]');
    const hasBudgetLimit = root.dataset.hasBudgetLimit === '1';
    const remainingBudget = Number(root.dataset.remainingBudget || 0);

    function formatLkr(amount) {
        const rounded = Math.round(Math.abs(amount));
        const formatted = `LKR ${rounded.toLocaleString('en-US')}`;
        return amount < 0 ? `-${formatted}` : formatted;
    }

    function updatePricingSummary() {
        if (!packageSelect) return;
        const opt = packageSelect.options[packageSelect.selectedIndex];
        const price = Number(opt?.dataset.price || 0);
        const deposit = Math.round(price * 0.2);
        if (totalEl) totalEl.textContent = `LKR ${price.toLocaleString('en-US')}`;
        if (depositEl) depositEl.textContent = `LKR ${deposit.toLocaleString('en-US')}`;

        if (budgetWarningEl && hasBudgetLimit) {
            const isOver = price > remainingBudget;
            budgetWarningEl.hidden = !isOver;
            if (isOver && budgetWarningTextEl) {
                const overBy = Math.max(0, price - remainingBudget);
                budgetWarningTextEl.innerHTML = `This package (${formatLkr(price)}) exceeds your remaining budget (${formatLkr(remainingBudget)}) by <strong>${formatLkr(overBy)}</strong>. You can still send a request or <a href="/workspace/weddings" class="font-semibold underline">update your limit</a>.`;
            }
        }
    }

    tierTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const key = tab.dataset.tierTab;
            tierTabs.forEach((t) => {
                const active = t === tab;
                t.setAttribute('aria-pressed', String(active));
                t.classList.toggle('bg-wine-dark', active);
                t.classList.toggle('border-wine-dark', active);
                t.classList.toggle('text-white', active);
                t.classList.toggle('bg-white', !active);
                t.classList.toggle('border-line', !active);
                t.classList.toggle('text-ink', !active);
            });
            packageCards.forEach((card) => {
                card.hidden = key !== 'all' && card.dataset.packageCard !== key;
            });
        });
    });

    $$('[data-select-package]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.selectPackage;
            if (packageSelect) {
                const match = [...packageSelect.options].find((o) => o.dataset.key === key);
                if (match) {
                    packageSelect.value = match.value;
                    updatePricingSummary();
                }
            }
            packageSelect?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            showToast('Package selected — complete your booking details on the right');
        });
    });

    packageSelect?.addEventListener('change', updatePricingSummary);
    updatePricingSummary();

    // ---------- Interactive Real-Time Availability Calendar ----------
    const dateInput = $('[data-booking-date]');
    const dateStatusEl = $('[data-date-status]');
    const calMonthEl = $('[data-cal-month]');
    const calDaysEl = $('[data-cal-days]');
    const calPrevBtn = $('[data-cal-prev]');
    const calNextBtn = $('[data-cal-next]');

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    // Start calendar on selected date, first locked date, or current month
    let viewDate = new Date(today.getFullYear(), today.getMonth(), 1);
    const seedIso = dateInput?.value || [...lockedDates][0];
    if (seedIso) {
        const [sy, sm] = seedIso.split('-').map(Number);
        if (sy && sm) viewDate = new Date(sy, sm - 1, 1);
    }

    function toIso(y, mZero, d) {
        return `${y}-${String(mZero + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
    }

    function updateDateStatus(iso) {
        if (!dateStatusEl) return;
        if (!iso) {
            dateStatusEl.textContent = 'Select a date or pick from the live calendar';
            dateStatusEl.className = 'mt-1 flex items-center gap-1 text-[10.5px] font-medium text-muted';
            return;
        }
        if (lockedDates.has(iso)) {
            dateStatusEl.textContent = '✕ Date is locked/booked — choose another available date';
            dateStatusEl.className = 'mt-1 flex items-center gap-1 text-[10.5px] font-medium text-[#b3303f]';
        } else if (pendingDates.has(iso)) {
            dateStatusEl.textContent = '• Pending inquiry hold — submit to join priority queue';
            dateStatusEl.className = 'mt-1 flex items-center gap-1 text-[10.5px] font-medium text-gold-ink';
        } else {
            dateStatusEl.textContent = '✓ Date currently open on studio calendar';
            dateStatusEl.className = 'mt-1 flex items-center gap-1 text-[10.5px] font-medium text-success-ink';
        }
    }

    function renderCalendar() {
        if (!calMonthEl || !calDaysEl) return;

        const year = viewDate.getFullYear();
        const month = viewDate.getMonth();
        calMonthEl.textContent = viewDate.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });

        // Monday-first offset (Mon=0 ... Sun=6)
        const firstDow = (new Date(year, month, 1).getDay() + 6) % 7;
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        const selectedIso = dateInput?.value || '';

        const frag = document.createDocumentFragment();
        for (let i = 0; i < firstDow; i++) {
            const spacer = document.createElement('span');
            frag.appendChild(spacer);
        }

        for (let day = 1; day <= daysInMonth; day++) {
            const iso = toIso(year, month, day);
            const cellDate = new Date(year, month, day);
            const isPast = cellDate < today;
            const isLocked = lockedDates.has(iso);
            const isPending = pendingDates.has(iso);
            const isSelected = iso === selectedIso;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.dataset.calIso = iso;
            btn.disabled = isPast || isLocked;

            let cls =
                'flex h-11 flex-col items-center justify-center rounded-lg border text-[12px] font-semibold transition ';
            let dotCls = 'mt-0.5 size-1.5 rounded-full ';

            if (isLocked) {
                cls += 'cursor-not-allowed border-wine/20 bg-[#efe0e4] text-wine-dark/70';
                dotCls += 'bg-wine-dark';
            } else if (isPast) {
                cls += 'cursor-not-allowed border-transparent bg-transparent text-muted-2/50';
                dotCls += 'opacity-0';
            } else if (isSelected) {
                cls += 'border-wine-dark bg-wine-dark text-white shadow-sm';
                dotCls += 'bg-white';
            } else if (isPending) {
                cls += 'border-gold-ink/25 bg-gold-bg/70 text-gold-ink hover:border-gold-ink';
                dotCls += 'bg-[#d99a2b]';
            } else {
                cls += 'border-line/70 bg-white text-ink hover:border-wine hover:bg-bg-soft';
                dotCls += 'bg-[#2f7544]';
            }

            btn.className = cls;
            btn.innerHTML = `<span>${day}</span><span class="${dotCls}"></span>`;

            if (!isPast && !isLocked) {
                btn.addEventListener('click', () => {
                    if (dateInput) dateInput.value = iso;
                    updateDateStatus(iso);
                    renderCalendar();
                    showToast(`Selected ${iso} for availability request`);
                });
            }

            frag.appendChild(btn);
        }

        calDaysEl.replaceChildren(frag);
    }

    calPrevBtn?.addEventListener('click', () => {
        viewDate = new Date(viewDate.getFullYear(), viewDate.getMonth() - 1, 1);
        renderCalendar();
    });

    calNextBtn?.addEventListener('click', () => {
        viewDate = new Date(viewDate.getFullYear(), viewDate.getMonth() + 1, 1);
        renderCalendar();
    });

    dateInput?.addEventListener('change', () => {
        const iso = dateInput.value;
        updateDateStatus(iso);
        if (iso) {
            const [y, m] = iso.split('-').map(Number);
            if (y && m) viewDate = new Date(y, m - 1, 1);
        }
        renderCalendar();
    });

    renderCalendar();
    updateDateStatus(dateInput?.value || '');

    // ---------- Visit Studio By Appointment shortcut ----------
    $('[data-book-appointment]')?.addEventListener('click', () => {
        const msg = $('[data-booking-message]');
        if (msg) {
            if (!msg.value.trim()) {
                msg.value = 'We would like to schedule a studio appointment to review portfolios and discuss our wedding ceremony.';
            }
            msg.focus();
            msg.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    // ---------- Direct Booking Request Form (AJAX POST /vendors/{vendor}/inquire) ----------
    const bookingForm = $('[data-booking-form]');
    const recentSection = $('[data-recent-inquiries-section]');
    const recentList = $('[data-recent-inquiries-list]');
    const recentCount = $('[data-recent-inquiries-count]');

    function formatLkr(amount) {
        const num = Number(amount || 0);
        return `LKR ${Math.round(num).toLocaleString('en-US')}`;
    }

    function renderBookingReceipt(box, data) {
        box.replaceChildren();

        if (data.reference_code) {
            const refBadge = document.createElement('span');
            refBadge.className = 'mb-1 inline-block rounded bg-white/85 px-2 py-0.5 font-mono text-[10.5px] font-bold tracking-wide text-success-ink';
            refBadge.textContent = data.reference_code;
            box.appendChild(refBadge);
        }

        const msgEl = document.createElement('p');
        msgEl.className = 'font-medium';
        msgEl.textContent = data.message || 'Direct booking request sent successfully!';
        box.appendChild(msgEl);

        if (data.package_name && data.package_price != null) {
            const metaEl = document.createElement('p');
            metaEl.className = 'mt-1.5 border-t border-success-ink/15 pt-1.5 text-[10.5px] opacity-90';
            metaEl.textContent = `${data.package_name} • ${formatLkr(data.package_price)} (20% deposit: ${formatLkr(data.deposit_amount)})`;
            box.appendChild(metaEl);
        }

        box.hidden = false;
    }

    function prependSavedInquiryCard(data) {
        if (!recentSection || !recentList) return;

        const card = document.createElement('div');
        card.className = 'rounded-xl border border-wine/25 bg-[#fbf8f6] p-3 text-[11px]';

        const top = document.createElement('div');
        top.className = 'flex items-center justify-between gap-2';

        const ref = document.createElement('span');
        ref.className = 'font-mono text-[10.5px] font-bold text-wine-dark';
        ref.textContent = data.reference_code || `WS-INQ-#${data.inquiry_id}`;

        const badge = document.createElement('span');
        badge.className = 'rounded-full bg-gold-bg px-2 py-0.5 text-[9.5px] font-bold text-gold-ink';
        badge.textContent = 'Pending Review';

        top.append(ref, badge);
        card.appendChild(top);

        const pkgEl = document.createElement('p');
        pkgEl.className = 'mt-1.5 font-semibold text-ink';
        pkgEl.textContent = data.package_name || `${data.package_tier || 'Signature'} Package`;
        card.appendChild(pkgEl);

        const detailEl = document.createElement('p');
        detailEl.className = 'mt-0.5 text-muted';
        const dateLabel = data.wedding_date_formatted || data.wedding_date || 'Date flexible';
        detailEl.textContent = data.event_venue ? `${dateLabel} • ${data.event_venue}` : dateLabel;
        card.appendChild(detailEl);

        if (data.package_price != null) {
            const priceRow = document.createElement('div');
            priceRow.className = 'mt-1.5 flex items-center justify-between border-t border-line/60 pt-1.5 text-[10.5px]';

            const total = document.createElement('span');
            total.className = 'font-semibold text-ink';
            total.textContent = formatLkr(data.package_price);

            const dep = document.createElement('span');
            dep.className = 'text-muted';
            dep.textContent = `Deposit: ${formatLkr(data.deposit_amount)}`;

            priceRow.append(total, dep);
            card.appendChild(priceRow);
        }

        recentList.prepend(card);
        while (recentList.children.length > 5) {
            recentList.lastElementChild?.remove();
        }
        recentSection.hidden = false;

        if (recentCount) {
            const current = Number(recentCount.textContent || 0);
            recentCount.textContent = String(current + 1);
        }
    }

    bookingForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const errBox = $('[data-booking-error]', bookingForm);
        const okBox = $('[data-booking-success]', bookingForm);
        const submitBtn = $('[data-booking-submit]', bookingForm);

        if (errBox) errBox.hidden = true;
        if (okBox) okBox.hidden = true;
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Saving Request...';
        }

        try {
            const res = await fetch(bookingForm.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(bookingForm),
            });
            const data = await res.json();

            if (!res.ok) {
                if (res.status === 401 && data.redirect_url) {
                    window.location.assign(data.redirect_url);
                    return;
                }
                const firstErr = data.errors
                    ? Object.values(data.errors).flat()[0]
                    : data.message || 'Please check the highlighted fields.';
                if (errBox) {
                    errBox.textContent = firstErr;
                    errBox.hidden = false;
                }
                return;
            }

            if (okBox) {
                renderBookingReceipt(okBox, data);
            }
            prependSavedInquiryCard(data);

            if (data.wedding_date && !lockedDates.has(data.wedding_date)) {
                pendingDates.add(data.wedding_date);
                updateDateStatus(data.wedding_date);
                renderCalendar();
            }
            showToast(`Booking request ${data.reference_code || ''} saved!`);

            if (data.redirect_url) {
                window.setTimeout(() => {
                    window.location.assign(data.redirect_url);
                }, 700);
                return;
            }

            const msgField = $('[data-booking-message]', bookingForm);
            if (msgField) msgField.value = '';
        } catch {
            if (errBox) {
                errBox.textContent = 'Network error. Please try again.';
                errBox.hidden = false;
            }
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Send Direct Booking Request';
            }
        }
    });

    // ---------- Portfolio Lightbox ----------
    const lightbox = document.querySelector('[data-lightbox]');
    const lbImg = document.querySelector('[data-lightbox-img]');
    const lbLabel = document.querySelector('[data-lightbox-label]');
    const lbSub = document.querySelector('[data-lightbox-sub]');
    const lbCounter = document.querySelector('[data-lightbox-counter]');
    let lbIndex = 0;

    function showLightbox(index) {
        if (!lightbox || !gallery.length) return;
        lbIndex = (index + gallery.length) % gallery.length;
        const item = gallery[lbIndex];
        if (lbImg) {
            lbImg.src = item.url;
            lbImg.alt = item.label || '';
        }
        if (lbLabel) lbLabel.textContent = item.label || '';
        if (lbSub) lbSub.textContent = item.subtitle || '';
        if (lbCounter) lbCounter.textContent = `${lbIndex + 1} / ${gallery.length}`;
        lightbox.hidden = false;
    }

    $$('[data-open-lightbox]').forEach((btn) => {
        btn.addEventListener('click', () => showLightbox(Number(btn.dataset.openLightbox || 0)));
    });

    document.querySelector('[data-lightbox-prev]')?.addEventListener('click', () => showLightbox(lbIndex - 1));
    document.querySelector('[data-lightbox-next]')?.addEventListener('click', () => showLightbox(lbIndex + 1));
    document.querySelector('[data-lightbox-close]')?.addEventListener('click', () => {
        if (lightbox) lightbox.hidden = true;
    });

    lightbox?.addEventListener('click', (e) => {
        if (e.target === lightbox) lightbox.hidden = true;
    });

    document.addEventListener('keydown', (e) => {
        if (!lightbox || lightbox.hidden) return;
        if (e.key === 'Escape') lightbox.hidden = true;
        if (e.key === 'ArrowLeft') showLightbox(lbIndex - 1);
        if (e.key === 'ArrowRight') showLightbox(lbIndex + 1);
    });
}
