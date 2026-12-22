import {
    escapeHtml,
    formatDate,
    formatDateTime,
    getBooking,
    icon,
    initials,
    money,
    payDeposit,
    statusMeta,
} from './booking-store.js';

const BTN = {
    primary: 'inline-flex items-center justify-center gap-1.5 rounded-lg bg-wine px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-xs transition hover:bg-wine-hover hover:shadow-md hover:shadow-wine/25',
    soft: 'inline-flex items-center justify-center gap-1.5 rounded-lg bg-chip-2 px-4 py-2.5 text-[12.5px] font-semibold text-wine-dark transition hover:bg-[#efdfdc]',
    outline: 'inline-flex items-center justify-center gap-1.5 rounded-lg border border-line bg-white px-4 py-2.5 text-[12.5px] font-semibold text-ink shadow-2xs transition hover:border-wine/30 hover:bg-bg-soft hover:text-wine',
};

function guardCard({ tone, iconName, title, subtitle, body, actions }) {
    const toneClasses = {
        gold: 'bg-[#fdebc9] text-[#8a6410]',
        red: 'bg-[#fde0e0] text-[#c43d4b]',
        green: 'bg-[#e0efe2] text-[#2f7544]',
        gray: 'bg-[#efe6e4] text-[#5b4a4f]',
    };
    const badgeTone = {
        gold: 'bg-[#fdebc9] text-[#7a5a14]',
        red: 'bg-[#fde3e3] text-[#b3262f]',
        green: 'bg-[#dcf3dc] text-[#1f5a2c]',
        gray: 'bg-[#efe5e3] text-[#4a3a3f]',
    };

    return `
        <div class="rounded-2xl border border-line/70 bg-white p-6 shadow-[0_10px_30px_rgba(92,19,46,.06)] sm:p-8">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div class="flex items-start gap-4">
                    <span class="flex size-14 shrink-0 items-center justify-center rounded-full ${toneClasses[tone] || toneClasses.gray}">${icon(iconName, 'size-6')}</span>
                    <div>
                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[9.5px] font-bold uppercase tracking-[.04em] ${badgeTone[tone] || badgeTone.gray}">${escapeHtml(subtitle)}</span>
                        <h1 class="mt-2 font-serif text-[27px] font-semibold leading-tight text-wine-dark sm:text-[31px]">${escapeHtml(title)}</h1>
                        <div class="mt-2 max-w-2xl text-[12px] leading-relaxed text-muted">${body}</div>
                    </div>
                </div>
                <div class="flex shrink-0 flex-wrap gap-2">${actions}</div>
            </div>
        </div>`;
}

export function initBookingCheckout() {
    const root = document.getElementById('checkout-app');
    if (!root) return;

    const loading = root.querySelector('#checkout-loading');
    const guard = root.querySelector('#checkout-guard');
    const content = root.querySelector('#checkout-content');
    const form = root.querySelector('#checkout-form');

    const urls = {
        bookingsUrl: root.dataset.bookingsUrl || '/workspace/bookings',
        paymentSuccessUrl: root.dataset.paymentSuccessUrl || '/workspace/bookings/payment-success',
        invoicesUrl: root.dataset.invoicesUrl || '/workspace/bookings/invoices',
    };

    const params = new URLSearchParams(window.location.search);
    const ref = params.get('ref') || '';

    function showGuard(markup) {
        loading.classList.add('hidden');
        content.classList.add('hidden');
        guard.innerHTML = markup;
        guard.classList.remove('hidden');
    }

    function renderGuard(booking) {
        if (!booking) {
            showGuard(guardCard({
                tone: 'gray',
                iconName: 'alert',
                title: 'Booking not found',
                subtitle: 'Checkout unavailable',
                body: 'We could not find that booking in this browser. Open My Bookings and choose the booking you want to pay for.',
                actions: `<a href="${urls.bookingsUrl}" class="${BTN.primary}">${icon('chevron-left', 'size-3.5')} Back to My Bookings</a>`,
            }));
            return;
        }

        const status = statusMeta(booking.status);
        const retryUrl = `${urls.bookingsUrl}?request=1&vendor=${encodeURIComponent(booking.vendor.slug)}&package=${encodeURIComponent(booking.package.key)}`;

        if (booking.status === 'pending_approval') {
            showGuard(guardCard({
                tone: 'gold',
                iconName: 'hourglass',
                title: 'Payment is not available yet',
                subtitle: 'Pending Approval',
                body: `<p>Booking <b class="font-mono text-ink">${escapeHtml(booking.reference)}</b> is still waiting for approval from <b class="text-ink">${escapeHtml(booking.vendor.name)}</b>.</p>
                       <p class="mt-1">The Pay Deposit button will appear in My Bookings after the vendor accepts this request. No payment has been taken.</p>`,
                actions: `<a href="${urls.bookingsUrl}" class="${BTN.primary}">${icon('chevron-left', 'size-3.5')} Back to My Bookings</a>`,
            }));
            return;
        }

        if (booking.status === 'rejected') {
            showGuard(guardCard({
                tone: 'red',
                iconName: 'x',
                title: 'Payment is not available',
                subtitle: 'Booking Rejected',
                body: `<p>Booking <b class="font-mono text-ink">${escapeHtml(booking.reference)}</b> was rejected by <b class="text-ink">${escapeHtml(booking.vendor.name)}</b>. Payment cannot be made for a rejected booking.</p>
                       <p class="mt-2 rounded-lg border border-[#f5c2c7] bg-[#fdecec] px-3 py-2 text-[#8f2430]"><b>Reason:</b> ${escapeHtml(booking.rejectionReason || 'No reason given.')}</p>`,
                actions: `<a href="${urls.bookingsUrl}" class="${BTN.primary}">Back to My Bookings</a><a href="${retryUrl}" class="${BTN.outline}">Request Again</a>`,
            }));
            return;
        }

        if (booking.payment || booking.paymentStatus === 'paid') {
            const payment = booking.payment;
            showGuard(guardCard({
                tone: 'green',
                iconName: 'circle-check',
                title: 'Deposit already paid',
                subtitle: status.label,
                body: `<p>The deposit for booking <b class="font-mono text-ink">${escapeHtml(booking.reference)}</b> has already been paid${payment ? ` on <b class="text-ink">${escapeHtml(formatDateTime(payment.paidAt))}</b> (${escapeHtml(payment.transactionRef)})` : ''}.</p>
                       <p class="mt-1">A second payment is not allowed. You can open the receipt and invoice below.</p>`,
                actions: `${payment ? `<a href="${urls.paymentSuccessUrl}?ref=${encodeURIComponent(booking.reference)}&txn=${encodeURIComponent(payment.transactionRef)}" class="${BTN.primary}">${icon('receipt', 'size-3.5')} View Receipt</a>` : ''}
                          <a href="${urls.invoicesUrl}?ref=${encodeURIComponent(booking.reference)}" class="${BTN.soft}">View Invoice</a>
                          <a href="${urls.bookingsUrl}" class="${BTN.outline}">Back to My Bookings</a>`,
            }));
            return;
        }

        showGuard(guardCard({
            tone: 'gray',
            iconName: 'alert',
            title: 'Payment is not available',
            subtitle: status.label,
            body: 'This booking cannot be paid at this stage. Please go back to My Bookings and check the booking status.',
            actions: `<a href="${urls.bookingsUrl}" class="${BTN.primary}">Back to My Bookings</a>`,
        }));
    }

    const booking = getBooking(ref);
    if (!booking || booking.status !== 'accepted') {
        renderGuard(booking);
        return;
    }

    // The booking is accepted and unpaid, so the payment form can be shown.
    loading.classList.add('hidden');
    guard.classList.add('hidden');
    content.classList.remove('hidden');

    const setText = (selector, value) => {
        const el = root.querySelector(selector);
        if (el) el.textContent = value;
    };

    setText('#co-ref-breadcrumb', booking.reference);
    setText('#co-customer', booking.customer.name);
    setText('#co-event-heading', booking.eventName);
    setText('#co-date-heading', formatDate(booking.weddingDate));
    setText('#co-deposit-chip', money(booking.pricing.deposit));
    setText('#co-vendor-cat', booking.vendor.categoryLabel);
    setText('#co-vendor-name', booking.vendor.name);
    setText('#co-vendor-tagline', booking.vendor.tagline || '');
    setText('#co-vendor-initials', initials(booking.vendor.name));
    setText('#co-package-name', booking.package.name);
    setText('#co-ref', booking.reference);
    setText('#co-date-detail', `${formatDate(booking.weddingDate)} · ${booking.startTime}`);
    setText('#co-venue', booking.venue);
    setText('#co-deposit-amount', money(booking.pricing.deposit));
    setText('#co-balance-amount', money(booking.pricing.balance));
    setText('#co-total-amount', money(booking.pricing.total));
    setText('#co-balance-detail', money(booking.pricing.balance));
    setText('#co-payable-amount', money(booking.pricing.deposit));
    setText('#co-terms-amount', money(booking.pricing.deposit));
    setText('#co-terms-ref', booking.reference);
    setText('#co-pay-label', `Confirm Payment — ${money(booking.pricing.deposit)}`);

    const vendorImg = root.querySelector('#co-vendor-img');
    if (vendorImg && booking.vendor.image) {
        vendorImg.addEventListener('error', () => { vendorImg.style.display = 'none'; }, { once: true });
        vendorImg.src = booking.vendor.image;
        vendorImg.alt = booking.vendor.name;
    }

    const addonsWrap = root.querySelector('#co-addons');
    if ((booking.addons || []).length) {
        addonsWrap.innerHTML = booking.addons.map((addon) => (
            `<span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-[#efe5e3] px-2 py-[3px] text-[9.5px] font-bold uppercase leading-none tracking-[.03em] text-[#4a3a3f]">${escapeHtml(addon.name)} · ${escapeHtml(money(addon.price))}</span>`
        )).join('');
    } else {
        addonsWrap.innerHTML = '<span class="text-[10px] text-muted">No add-ons selected</span>';
    }

    const payerName = root.querySelector('#co-payer-name');
    const payerEmail = root.querySelector('#co-payer-email');
    const payerPhone = root.querySelector('#co-payer-phone');
    const billingCity = root.querySelector('#co-city');
    const terms = root.querySelector('#co-terms');

    payerName.value = booking.customer.name || '';
    payerEmail.value = booking.customer.email || '';
    payerPhone.value = booking.customer.phone || '';
    billingCity.value = booking.customer.address || '';

    let selectedMethod = 'card';
    const methodCards = [...root.querySelectorAll('[data-method]')];

    function selectMethod(key) {
        selectedMethod = key;
        methodCards.forEach((card) => {
            const on = card.dataset.method === key;
            card.setAttribute('aria-checked', on ? 'true' : 'false');
            card.classList.toggle('border-wine/25', on);
            card.classList.toggle('bg-[#fff5f3]', on);
            card.classList.toggle('ring-1', on);
            card.classList.toggle('ring-wine/10', on);
            card.classList.toggle('border-transparent', !on);
            card.classList.toggle('bg-[#fbf1ef]', !on);

            const tag = card.querySelector('[data-method-tag]');
            if (tag) {
                tag.textContent = on ? 'Selected' : (card.dataset.tag || 'Select');
                tag.classList.toggle('bg-wine-dark', on);
                tag.classList.toggle('text-white', on);
                tag.classList.toggle('bg-[#efe5e3]', !on);
                tag.classList.toggle('text-[#4a3a3f]', !on);
            }
        });
    }

    methodCards.forEach((card) => {
        card.addEventListener('click', () => selectMethod(card.dataset.method));
    });
    selectMethod('card');

    const FIELD_MAP = {
        payerName: 'co-payer-name',
        payerEmail: 'co-payer-email',
        payerPhone: 'co-payer-phone',
        terms: 'co-terms',
    };

    function setError(field, message) {
        const errorEl = root.querySelector(`[data-co-error="${field}"]`);
        const input = document.getElementById(FIELD_MAP[field]);
        if (errorEl) {
            errorEl.textContent = message || '';
            errorEl.classList.toggle('hidden', !message);
        }
        if (input) {
            input.classList.toggle('ring-2', Boolean(message));
            input.classList.toggle('ring-[#c43d4b]', Boolean(message));
            input.setAttribute('aria-invalid', message ? 'true' : 'false');
        }
    }

    function clearErrors() {
        Object.keys(FIELD_MAP).forEach((field) => setError(field, ''));
        const summary = root.querySelector('#co-error-summary');
        summary.classList.add('hidden');
        summary.innerHTML = '';
    }

    function validate() {
        const errors = {};

        if (!payerName.value.trim()) errors.payerName = 'Please enter the payer name.';

        const email = payerEmail.value.trim();
        if (!email) {
            errors.payerEmail = 'Please enter an email address for the receipt.';
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            errors.payerEmail = 'Please enter a valid email address.';
        }

        const phone = payerPhone.value.trim();
        if (!phone) {
            errors.payerPhone = 'Please enter a phone number.';
        } else if (phone.replace(/\D/g, '').length < 7) {
            errors.payerPhone = 'Please enter a valid phone number.';
        }

        if (!terms.checked) errors.terms = 'Please tick the box to confirm the deposit payment.';

        return errors;
    }

    [payerName, payerEmail, payerPhone].forEach((input) => {
        input.addEventListener('input', () => {
            const field = Object.keys(FIELD_MAP).find((key) => FIELD_MAP[key] === input.id);
            if (field) setError(field, '');
        });
    });
    terms.addEventListener('change', () => setError('terms', ''));

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearErrors();

        const errors = validate();
        const keys = Object.keys(errors);
        const summary = root.querySelector('#co-error-summary');

        if (keys.length) {
            keys.forEach((field) => setError(field, errors[field]));
            summary.innerHTML = `
                <p class="font-bold">Please check the following before confirming:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-4">${keys.map((field) => `<li>${escapeHtml(errors[field])}</li>`).join('')}</ul>`;
            summary.classList.remove('hidden');
            summary.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        const payButton = root.querySelector('#co-pay-btn');
        const payLabel = root.querySelector('#co-pay-label');
        payButton.disabled = true;
        payButton.classList.add('opacity-60');
        payLabel.textContent = 'Processing payment…';

        window.setTimeout(() => {
            try {
                const updated = payDeposit(booking.reference, {
                    method: selectedMethod,
                    payerName: payerName.value.trim(),
                    payerEmail: payerEmail.value.trim(),
                    payerPhone: payerPhone.value.trim(),
                    billingCity: billingCity.value.trim(),
                });

                window.location.href = `${urls.paymentSuccessUrl}?ref=${encodeURIComponent(updated.reference)}&txn=${encodeURIComponent(updated.payment.transactionRef)}`;
            } catch (error) {
                const fresh = getBooking(booking.reference);
                if (!fresh || fresh.status !== 'accepted' || fresh.payment) {
                    renderGuard(fresh);
                    return;
                }

                payButton.disabled = false;
                payButton.classList.remove('opacity-60');
                payLabel.textContent = `Confirm Payment — ${money(booking.pricing.deposit)}`;
                summary.textContent = error.message || 'The payment could not be recorded. Please try again.';
                summary.classList.remove('hidden');
                summary.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }, 800);
    });
}

initBookingCheckout();
