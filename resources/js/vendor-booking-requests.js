import {
    acceptBooking,
    escapeHtml,
    formatDate,
    formatDateTime,
    getBookings,
    icon,
    initials,
    money,
    paymentSummary,
    rejectBooking,
    statusMeta,
    subscribe,
} from './booking-store.js';

const BADGE_TONES = {
    green: 'bg-[#dcf3dc] text-[#1f5a2c]',
    gold: 'bg-[#fdebc9] text-[#7a5a14]',
    red: 'bg-[#fde3e3] text-[#b3262f]',
    wine: 'bg-wine-dark text-white',
    gray: 'bg-[#efe5e3] text-[#4a3a3f]',
};

const BTN = {
    primary: 'inline-flex items-center justify-center gap-1.5 rounded-lg bg-wine-dark px-3.5 py-2 text-[12px] font-semibold text-white transition hover:bg-wine disabled:cursor-not-allowed disabled:opacity-60',
    accept: 'inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#2f7544] px-3.5 py-2 text-[12px] font-semibold text-white transition hover:bg-[#256139] disabled:cursor-not-allowed disabled:opacity-60',
    reject: 'inline-flex items-center justify-center gap-1.5 rounded-lg border border-[#e6b8be] bg-white px-3.5 py-2 text-[12px] font-semibold text-[#b3262f] transition hover:bg-[#fdecec]',
    soft: 'inline-flex items-center justify-center gap-1.5 rounded-lg bg-chip-2 px-3.5 py-2 text-[12px] font-semibold text-wine-dark transition hover:bg-[#efdfdc]',
    danger: 'inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#b3262f] px-3.5 py-2 text-[12px] font-semibold text-white transition hover:bg-[#961f27] disabled:cursor-not-allowed disabled:opacity-60',
    outline: 'inline-flex items-center justify-center gap-1 rounded-lg border border-line bg-white px-2.5 py-1.5 text-[11px] font-semibold text-ink transition hover:border-wine/30 hover:text-wine',
};

function badge(tone, label, iconName = null) {
    return `<span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-[3px] text-[9.5px] font-bold uppercase leading-none tracking-[.03em] ${BADGE_TONES[tone] || BADGE_TONES.gray}">${iconName ? icon(iconName, 'size-3') : ''}${escapeHtml(label)}</span>`;
}

function toast(message, type = 'success') {
    if (typeof window.showToast === 'function') {
        window.showToast(message, type);
    }
}

function pendingCardMarkup(booking, rejectingRef, errorMessage) {
    const addonNames = (booking.addons || []).map((addon) => addon.name);
    const packageLine = `${booking.package.name}${addonNames.length ? ` + ${addonNames.join(', ')}` : ''}`;
    const isRejecting = rejectingRef === booking.reference;
    const coupleInitials = initials(booking.customer.name);
    const contactLine = [booking.customer.email, booking.customer.phone].filter(Boolean).map(escapeHtml).join(' &bull; ');

    return `
    <article class="rounded-xl border border-line/80 bg-[#fffdfb] p-4 transition hover:border-wine/30" data-request-card="${escapeHtml(booking.reference)}">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
            <div class="flex min-w-0 flex-1 items-start gap-3">
                <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-chip text-[12px] font-bold text-wine-dark">${escapeHtml(coupleInitials)}</span>
                <div class="min-w-0 flex-1 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-[14.5px] font-bold text-ink">${escapeHtml(booking.customer.name)}</h3>
                        <span class="rounded bg-chip px-2 py-0.5 font-mono text-[10px] font-bold text-wine-dark">${escapeHtml(booking.reference)}</span>
                        ${badge('gold', 'Pending Approval', 'hourglass')}
                    </div>
                    <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-muted">
                        <span>${contactLine}</span>
                        <span class="font-semibold text-ink">&bull; ${escapeHtml(formatDate(booking.weddingDate))} at ${escapeHtml(booking.startTime)}</span>
                    </p>
                    <p class="text-[11px] text-muted">
                        <span class="font-semibold text-ink">${escapeHtml(booking.vendor.name)}</span> &middot; ${escapeHtml(booking.vendor.categoryLabel || 'Vendor')}
                    </p>

                    <div class="grid gap-2 rounded-xl bg-[#fbf8f6] p-3 text-[11px] sm:grid-cols-2">
                        <p class="flex items-start gap-1.5 text-muted"><span class="mt-0.5">${icon('calendar', 'size-3 text-wine/75')}</span><span><b class="font-semibold text-ink">${escapeHtml(booking.eventName)}</b><br>${escapeHtml(formatDate(booking.weddingDate))} at ${escapeHtml(booking.startTime)} &middot; ${escapeHtml(booking.guests)} guest${booking.guests === 1 ? '' : 's'}</span></p>
                        <p class="flex items-start gap-1.5 text-muted"><span class="mt-0.5">${icon('map-pin', 'size-3 text-wine/75')}</span><span><b class="font-semibold text-ink">Venue</b><br>${escapeHtml(booking.venue)}</span></p>
                        <p class="flex items-start gap-1.5 text-muted sm:col-span-2"><span class="mt-0.5">${icon('file', 'size-3 text-wine/75')}</span><span><b class="font-semibold text-ink">${escapeHtml(packageLine)}</b><br>Total ${escapeHtml(money(booking.pricing.total))} &middot; Deposit after acceptance (20%) ${escapeHtml(money(booking.pricing.deposit))} &middot; Balance later ${escapeHtml(money(booking.pricing.balance))}</span></p>
                    </div>

                    ${booking.notes ? `<p class="rounded-lg bg-[#fbf8f6] px-3 py-2 text-[11.5px] leading-relaxed text-[#4a3a3f]"><b class="text-ink">Couple notes:</b> ${escapeHtml(booking.notes)}</p>` : ''}
                </div>
            </div>

            <div class="flex shrink-0 flex-col gap-2.5 border-t border-line/60 pt-3 lg:w-[240px] lg:border-l lg:border-t-0 lg:pl-4 lg:pt-0">
                <div>
                    <p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Booking Amount</p>
                    <p class="font-serif text-[20px] font-semibold leading-tight text-wine-dark">${escapeHtml(money(booking.pricing.total))}</p>
                    <p class="mt-0.5 text-[10.5px] text-muted">Requested ${escapeHtml(formatDate(booking.createdAt))}</p>
                </div>

                ${isRejecting ? `
                    <div class="rounded-xl border border-[#f5c2c7] bg-[#fff7f7] p-3" data-reject-form="${escapeHtml(booking.reference)}">
                        <label for="vbr-reason-${escapeHtml(booking.reference)}" class="block text-[10.5px] font-semibold text-ink">Reason for rejection <span class="text-[#c43d4b]">*</span></label>
                        <textarea id="vbr-reason-${escapeHtml(booking.reference)}" rows="3" maxlength="400" data-reject-reason
                                  placeholder="e.g. Sorry, we are already booked for that date."
                                  class="mt-1.5 w-full rounded-lg border border-line bg-white px-2.5 py-2 text-[11.5px] text-ink outline-none placeholder:text-muted-2 focus:border-wine/40 focus:ring-2 focus:ring-wine/10"></textarea>
                        <p data-reject-error class="mt-1 hidden text-[10.5px] font-medium text-[#c43d4b]">${escapeHtml(errorMessage || '')}</p>
                        <p class="mt-1 text-[10px] leading-relaxed text-muted">The couple will see this reason on their booking and no payment will be available.</p>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <button type="button" class="${BTN.danger} !px-2.5 !py-1.5 !text-[11px]" data-reject-confirm="${escapeHtml(booking.reference)}">${icon('x', 'size-3')} Confirm Rejection</button>
                            <button type="button" class="${BTN.soft} !px-2.5 !py-1.5 !text-[11px]" data-reject-cancel>Cancel</button>
                        </div>
                    </div>
                ` : `
                    <div class="flex flex-wrap gap-1.5 lg:justify-end">
                        <button type="button" class="${BTN.accept}" data-accept="${escapeHtml(booking.reference)}">${icon('check', 'size-3.5')} Accept Request</button>
                        <button type="button" class="${BTN.reject}" data-reject-start="${escapeHtml(booking.reference)}">${icon('x', 'size-3.5')} Reject Request</button>
                    </div>
                `}
            </div>
        </div>
    </article>`;
}

function reviewedCardMarkup(booking) {
    const status = statusMeta(booking.status);
    const payment = paymentSummary(booking);
    const reviewedAt = booking.rejectedAt || booking.acceptedAt || booking.createdAt;
    const addonNames = (booking.addons || []).map((addon) => addon.name);
    const packageLine = `${booking.package.name}${addonNames.length ? ` + ${addonNames.join(', ')}` : ''}`;

    return `
    <article class="rounded-xl border border-line/70 bg-[#fffdfb] p-4">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-1.5">
                    ${badge(status.tone, status.label, status.icon)}
                    ${badge(payment.tone, payment.short)}
                    <span class="rounded bg-chip px-2 py-0.5 font-mono text-[10px] font-bold text-wine-dark">${escapeHtml(booking.reference)}</span>
                </div>
                <h3 class="mt-1.5 text-[13.5px] font-bold text-ink">${escapeHtml(booking.customer.name)}</h3>
                <p class="text-[11px] text-muted">${escapeHtml(booking.vendor.name)} &middot; ${escapeHtml(packageLine)}</p>
                <p class="mt-0.5 text-[10.5px] text-muted">${escapeHtml(formatDate(booking.weddingDate))} at ${escapeHtml(booking.startTime)} &middot; ${escapeHtml(booking.venue)} &middot; ${escapeHtml(booking.guests)} guest${booking.guests === 1 ? '' : 's'}</p>
                ${booking.status === 'rejected' ? `
                    <p class="mt-2 rounded-lg border border-[#f5c2c7] bg-[#fdecec] px-2.5 py-1.5 text-[10.5px] leading-relaxed text-[#8f2430]"><b>Rejection reason:</b> ${escapeHtml(booking.rejectionReason || 'No reason given.')}</p>
                ` : ''}
                ${booking.payment ? `
                    <p class="mt-2 inline-flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg bg-[#f2f9f3] px-2.5 py-1.5 text-[10.5px] text-[#236336]">
                        <span>${icon('circle-check', 'size-3')} Deposit paid ${escapeHtml(money(booking.payment.amount))}</span>
                        <span class="font-mono">${escapeHtml(booking.payment.transactionRef)}</span>
                        <span>${escapeHtml(formatDateTime(booking.payment.paidAt))}</span>
                    </p>
                ` : ''}
            </div>
            <div class="shrink-0 text-left sm:text-right">
                <p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">${booking.status === 'rejected' ? 'Rejected' : 'Accepted'}</p>
                <p class="text-[11px] font-semibold text-ink">${escapeHtml(formatDate(reviewedAt))}</p>
                <p class="mt-1 font-serif text-[17px] font-semibold text-wine-dark">${escapeHtml(money(booking.pricing.total))}</p>
                <p class="text-[10px] text-muted">Deposit ${escapeHtml(money(booking.pricing.deposit))}</p>
            </div>
        </div>
    </article>`;
}

function initVendorBookingRequests() {
    const root = document.querySelector('[data-vendor-booking-requests]');
    if (!root) return;

    const state = {
        rejectingRef: null,
        errorMessage: '',
    };

    function render() {
        const all = getBookings().slice();
        const pending = all
            .filter((booking) => booking.status === 'pending_approval')
            .sort((a, b) => `${b.createdAt || ''}`.localeCompare(`${a.createdAt || ''}`));
        const reviewed = all
            .filter((booking) => booking.status !== 'pending_approval')
            .sort((a, b) => {
                const first = b.rejectedAt || b.acceptedAt || b.createdAt || '';
                const second = a.rejectedAt || a.acceptedAt || a.createdAt || '';
                return `${first}`.localeCompare(`${second}`);
            });
        const acceptedCount = all.filter((booking) => ['accepted', 'deposit_paid', 'confirmed'].includes(booking.status)).length;
        const rejectedCount = all.filter((booking) => booking.status === 'rejected').length;

        root.innerHTML = `
            <div>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#fdebc9] text-[#8a6410]">${icon('clipboard-check', 'size-5')}</span>
                        <div>
                            <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-gold-ink">Booking Approvals &middot; Demo</p>
                            <h2 id="vendor-booking-requests-heading" class="mt-0.5 font-serif text-[20px] font-bold text-ink">Booking Requests</h2>
                            <p class="mt-0.5 max-w-xl text-[11px] leading-relaxed text-muted">Review requests sent by couples. Accept to open deposit payment, or reject with a reason the couple will see.</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 text-[10.5px] font-semibold">
                        <span class="rounded-full bg-[#fdebc9] px-2.5 py-1 text-[#7a5a14]">${pending.length} Pending</span>
                        <span class="rounded-full bg-success-bg px-2.5 py-1 text-success-ink">${acceptedCount} Accepted</span>
                        <span class="rounded-full bg-[#fdecec] px-2.5 py-1 text-[#b3262f]">${rejectedCount} Rejected</span>
                        <span class="rounded-full bg-bg-soft px-2.5 py-1 text-muted">${all.length} Total</span>
                    </div>
                </div>

                <p class="mt-3 flex items-start gap-2 rounded-xl border border-[#f0d9a8] bg-[#fffaf0] px-3.5 py-2.5 text-[10.5px] leading-relaxed text-[#7a5a14]">
                    <span class="mt-0.5">${icon('info', 'size-3.5 shrink-0')}</span>
                    <span>Demo mode: requests submitted from the couple booking pages in this browser appear here. Accepting a request enables the couple's Pay Deposit button; rejecting it requires a reason. Payment is simulated and no real money is taken.</span>
                </p>

                ${all.length === 0 ? `
                    <div class="mt-4 rounded-xl border border-dashed border-line bg-[#fbf8f6] px-5 py-8 text-center">
                        <p class="text-[13px] font-semibold text-ink">No booking requests yet</p>
                        <p class="mt-1 text-[11.5px] text-muted">When a couple submits a booking request from My Bookings, it will appear here for you to accept or reject.</p>
                    </div>
                ` : ''}

                ${pending.length ? `
                    <div class="mt-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-[11px] font-bold uppercase tracking-[.08em] text-muted">Awaiting Your Decision (${pending.length})</h3>
                            <span class="text-[10px] text-muted">Newest first</span>
                        </div>
                        ${pending.map((booking) => pendingCardMarkup(booking, state.rejectingRef, state.errorMessage)).join('')}
                    </div>
                ` : (all.length ? `
                    <div class="mt-4 rounded-xl border border-[#c7e2cc] bg-[#f2f9f3] px-4 py-3 text-[11.5px] font-medium text-[#236336]">
                        All booking requests have been reviewed. New requests will appear here automatically.
                    </div>
                ` : '')}

                ${reviewed.length ? `
                    <div class="mt-5 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-[11px] font-bold uppercase tracking-[.08em] text-muted">Reviewed Requests (${reviewed.length})</h3>
                            <span class="text-[10px] text-muted">Latest updates first</span>
                        </div>
                        ${reviewed.map((booking) => reviewedCardMarkup(booking)).join('')}
                    </div>
                ` : ''}
            </div>`;
    }

    root.addEventListener('click', (event) => {
        const acceptBtn = event.target.closest('[data-accept]');
        if (acceptBtn) {
            const reference = acceptBtn.dataset.accept;
            acceptBtn.disabled = true;
            try {
                state.rejectingRef = null;
                state.errorMessage = '';
                acceptBooking(reference);
                toast(`Booking ${reference} accepted. Deposit payment is now available for the couple.`, 'success');
            } catch (error) {
                acceptBtn.disabled = false;
                toast(error.message || 'The booking request could not be accepted.', 'warning');
            }
            return;
        }

        const rejectStart = event.target.closest('[data-reject-start]');
        if (rejectStart) {
            state.rejectingRef = rejectStart.dataset.rejectStart;
            state.errorMessage = '';
            render();
            const textarea = root.querySelector('[data-reject-reason]');
            textarea?.focus();
            return;
        }

        const rejectCancel = event.target.closest('[data-reject-cancel]');
        if (rejectCancel) {
            state.rejectingRef = null;
            state.errorMessage = '';
            render();
            return;
        }

        const rejectConfirm = event.target.closest('[data-reject-confirm]');
        if (rejectConfirm) {
            const reference = rejectConfirm.dataset.rejectConfirm;
            const form = root.querySelector(`[data-reject-form="${CSS.escape(reference)}"]`);
            const textarea = form?.querySelector('[data-reject-reason]');
            const errorEl = form?.querySelector('[data-reject-error]');
            const reason = (textarea?.value || '').trim();

            if (!reason) {
                state.errorMessage = 'Please enter a reason for rejecting this booking.';
                if (errorEl) {
                    errorEl.textContent = state.errorMessage;
                    errorEl.classList.remove('hidden');
                }
                textarea?.focus();
                textarea?.classList.add('ring-2', 'ring-[#c43d4b]');
                return;
            }

            rejectConfirm.disabled = true;
            try {
                state.rejectingRef = null;
                state.errorMessage = '';
                rejectBooking(reference, reason);
                toast(`Booking ${reference} rejected. The couple will see your reason.`, 'success');
            } catch (error) {
                rejectConfirm.disabled = false;
                state.errorMessage = error.message || 'The booking request could not be rejected.';
                if (errorEl) {
                    errorEl.textContent = state.errorMessage;
                    errorEl.classList.remove('hidden');
                }
            }
        }
    });

    root.addEventListener('input', (event) => {
        if (event.target.matches('[data-reject-reason]')) {
            event.target.classList.remove('ring-2', 'ring-[#c43d4b]');
            const errorEl = event.target.closest('[data-reject-form]')?.querySelector('[data-reject-error]');
            if (errorEl) {
                errorEl.textContent = '';
                errorEl.classList.add('hidden');
            }
            state.errorMessage = '';
        }
    });

    subscribe(render);
    window.addEventListener('pageshow', render);

    render();
}

initVendorBookingRequests();
