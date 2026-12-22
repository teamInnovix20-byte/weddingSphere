import {
    escapeHtml,
    formatDate,
    formatDateTime,
    getBooking,
    icon,
    initials,
    money,
} from './booking-store.js';

const BTN = {
    primary: 'inline-flex items-center justify-center gap-1.5 rounded-lg bg-wine px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-xs transition hover:bg-wine-hover hover:shadow-md hover:shadow-wine/25',
    soft: 'inline-flex items-center justify-center gap-1.5 rounded-lg bg-chip-2 px-4 py-2.5 text-[12.5px] font-semibold text-wine-dark transition hover:bg-[#efdfdc]',
    outline: 'inline-flex items-center justify-center gap-1.5 rounded-lg border border-line bg-white px-4 py-2.5 text-[12.5px] font-semibold text-ink shadow-2xs transition hover:border-wine/30 hover:bg-bg-soft hover:text-wine',
};

const decimalFormatter = new Intl.NumberFormat('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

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

function initConfirmation() {
    const root = document.getElementById('confirmation-app');
    if (!root) return;

    const loading = root.querySelector('#confirmation-loading');
    const guard = root.querySelector('#confirmation-guard');
    const content = root.querySelector('#confirmation-content');

    const urls = {
        bookingsUrl: root.dataset.bookingsUrl || '/workspace/bookings',
        checkoutUrl: root.dataset.checkoutUrl || '/workspace/bookings/checkout',
        paymentSuccessUrl: root.dataset.paymentSuccessUrl || '/workspace/bookings/payment-success',
        invoicesUrl: root.dataset.invoicesUrl || '/workspace/bookings/invoices',
    };

    const params = new URLSearchParams(window.location.search);
    const ref = params.get('ref') || '';
    const txn = params.get('txn') || '';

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
                title: 'Payment record not found',
                subtitle: 'Receipt unavailable',
                body: 'We could not find a booking with that reference in this browser. Open Invoices &amp; Payment History or My Bookings to find your payment record.',
                actions: `<a href="${urls.invoicesUrl}" class="${BTN.primary}">${icon('receipt', 'size-3.5')} View Invoices</a>
                          <a href="${urls.bookingsUrl}" class="${BTN.outline}">Back to My Bookings</a>`,
            }));
            return;
        }

        if (!booking.payment) {
            const retryUrl = `${urls.bookingsUrl}?request=1&vendor=${encodeURIComponent(booking.vendor.slug)}&package=${encodeURIComponent(booking.package.key)}`;

            if (booking.status === 'pending_approval') {
                showGuard(guardCard({
                    tone: 'gold',
                    iconName: 'hourglass',
                    title: 'No payment has been made yet',
                    subtitle: 'Pending Approval',
                    body: `<p>Booking <b class="font-mono text-ink">${escapeHtml(booking.reference)}</b> is still waiting for approval from <b class="text-ink">${escapeHtml(booking.vendor.name)}</b>. You can pay the deposit only after the vendor accepts it.</p>`,
                    actions: `<a href="${urls.bookingsUrl}" class="${BTN.primary}">${icon('chevron-left', 'size-3.5')} Back to My Bookings</a>`,
                }));
                return;
            }

            if (booking.status === 'accepted') {
                showGuard(guardCard({
                    tone: 'gold',
                    iconName: 'lock',
                    title: 'Deposit not paid yet',
                    subtitle: 'Payment Due',
                    body: `<p>Booking <b class="font-mono text-ink">${escapeHtml(booking.reference)}</b> was accepted by <b class="text-ink">${escapeHtml(booking.vendor.name)}</b>, but the deposit of <b class="text-ink">${escapeHtml(money(booking.pricing.deposit))}</b> has not been paid yet.</p>`,
                    actions: `<a href="${urls.bookingsUrl}" class="${BTN.soft}">Back to My Bookings</a>
                              <a href="${urls.checkoutUrl}?ref=${encodeURIComponent(booking.reference)}" class="${BTN.primary}">${icon('lock', 'size-3.5')} Pay Deposit</a>`,
                }));
                return;
            }

            if (booking.status === 'rejected') {
                showGuard(guardCard({
                    tone: 'red',
                    iconName: 'x',
                    title: 'No payment was made',
                    subtitle: 'Booking Rejected',
                    body: `<p>Booking <b class="font-mono text-ink">${escapeHtml(booking.reference)}</b> was rejected by <b class="text-ink">${escapeHtml(booking.vendor.name)}</b>, so payment is not available.</p>
                           <p class="mt-2 rounded-lg border border-[#f5c2c7] bg-[#fdecec] px-3 py-2 text-[#8f2430]"><b>Reason:</b> ${escapeHtml(booking.rejectionReason || 'No reason given.')}</p>`,
                    actions: `<a href="${urls.bookingsUrl}" class="${BTN.primary}">Back to My Bookings</a><a href="${retryUrl}" class="${BTN.outline}">Request Again</a>`,
                }));
                return;
            }

            showGuard(guardCard({
                tone: 'gray',
                iconName: 'alert',
                title: 'Payment record not found',
                subtitle: 'Receipt unavailable',
                body: 'No payment has been recorded for this booking yet. Return to My Bookings to check its status.',
                actions: `<a href="${urls.bookingsUrl}" class="${BTN.primary}">Back to My Bookings</a>`,
            }));
            return;
        }

        if (!txn || booking.payment.transactionRef !== txn) {
            const correctUrl = `${urls.invoicesUrl}?ref=${encodeURIComponent(booking.reference)}`;
            showGuard(guardCard({
                tone: 'gold',
                iconName: 'alert',
                title: 'Transaction reference does not match',
                subtitle: 'Receipt unavailable',
                body: `<p>We found a paid booking for <b class="font-mono text-ink">${escapeHtml(booking.reference)}</b>, but the transaction reference in the link is not correct.</p>
                       <p class="mt-1">Open the correct record below. The recorded transaction is <b class="font-mono text-ink">${escapeHtml(booking.payment.transactionRef)}</b>.</p>`,
                actions: `<a href="${urls.paymentSuccessUrl}?ref=${encodeURIComponent(booking.reference)}&txn=${encodeURIComponent(booking.payment.transactionRef)}" class="${BTN.primary}">${icon('receipt', 'size-3.5')} Open Correct Receipt</a>
                          <a href="${correctUrl}" class="${BTN.soft}">View Invoice</a>
                          <a href="${urls.bookingsUrl}" class="${BTN.outline}">My Bookings</a>`,
            }));
            return;
        }
    }

    const booking = getBooking(ref);
    if (!booking) {
        renderGuard(null);
        return;
    }
    if (!booking.payment) {
        renderGuard(booking);
        return;
    }
    if (!txn || booking.payment.transactionRef !== txn) {
        renderGuard(booking);
        return;
    }

    const payment = booking.payment;

    loading.classList.add('hidden');
    guard.classList.add('hidden');
    content.classList.remove('hidden');

    const setText = (selector, value) => {
        const el = root.querySelector(selector);
        if (el) el.textContent = value;
    };

    setText('#cf-txn-ref', payment.transactionRef);
    setText('#cf-booking-ref', booking.reference);
    setText('#cf-amount', decimalFormatter.format(Number(payment.amount) || 0));
    setText('#cf-subtitle', `Deposit of ${money(payment.amount)} was recorded for ${booking.vendor.name}. Your booking is confirmed.`);
    const addonText = (booking.addons || []).length ? ` + ${booking.addons.map((addon) => addon.name).join(', ')}` : '';
    setText('#cf-amount-note', `${booking.package.name}${addonText} · Booking ${booking.reference}`);
    setText('#cf-paid-at', formatDateTime(payment.paidAt));
    setText('#cf-method', payment.methodLabel || 'Demo payment');
    setText('#cf-payer', `${payment.payerName || booking.customer.name}${payment.payerEmail ? ` · ${payment.payerEmail}` : ''}`);
    setText('#cf-invoice-no', payment.invoiceNo);
    setText('#cf-vendor-cat', `${booking.vendor.categoryLabel || 'Vendor'} · ${booking.vendor.tagline || ''}`.replace(/\s+·\s+$/, ''));
    setText('#cf-vendor-name', booking.vendor.name);
    setText('#cf-package', booking.package.name);
    setText('#cf-date', `${formatDate(booking.weddingDate)} · ${booking.startTime}`);
    setText('#cf-venue', booking.venue);
    setText('#cf-event-line', `${booking.eventName} · ${booking.guests} expected guest${booking.guests === 1 ? '' : 's'}`);
    setText('#cf-balance', money(booking.pricing.balance));
    setText('#cf-vendor-initials', initials(booking.vendor.name));

    const vendorImg = root.querySelector('#cf-vendor-img');
    if (vendorImg && booking.vendor.image) {
        vendorImg.addEventListener('error', () => { vendorImg.style.display = 'none'; }, { once: true });
        vendorImg.src = booking.vendor.image;
        vendorImg.alt = booking.vendor.name;
    }

    const invoiceUrl = `${urls.invoicesUrl}?ref=${encodeURIComponent(booking.reference)}&doc=invoice`;

    root.querySelector('#cf-print')?.addEventListener('click', () => window.print());

    const topInvoice = root.querySelector('#cf-invoice-top');
    if (topInvoice) {
        topInvoice.addEventListener('click', () => {
            window.location.href = invoiceUrl;
        });
    }

    const bottomInvoice = root.querySelector('#cf-invoice-bottom');
    if (bottomInvoice) {
        bottomInvoice.setAttribute('href', invoiceUrl);
    }
}

initConfirmation();
