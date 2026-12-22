import {
    escapeHtml,
    formatDate,
    formatDateTime,
    getBookings,
    icon,
    initials,
    money,
    moneyDecimal,
    paymentSummary,
    statusMeta,
    subscribe,
} from './booking-store.js';

const BTN = {
    primary: 'inline-flex items-center justify-center gap-1.5 rounded-lg bg-wine px-3.5 py-2 text-[12px] font-semibold text-white shadow-xs transition hover:bg-wine-hover hover:shadow-md hover:shadow-wine/25',
    soft: 'inline-flex items-center justify-center gap-1.5 rounded-lg bg-chip-2 px-3.5 py-2 text-[12px] font-semibold text-wine-dark transition hover:bg-[#efdfdc]',
    outline: 'inline-flex items-center justify-center gap-1.5 rounded-lg border border-line bg-white px-3.5 py-2 text-[12px] font-semibold text-ink shadow-2xs transition hover:border-wine/30 hover:bg-bg-soft hover:text-wine',
    small: 'inline-flex items-center justify-center gap-1 rounded-lg bg-chip-2 px-2.5 py-1.5 text-[11px] font-semibold text-wine-dark transition hover:bg-[#efdfdc]',
    smallOutline: 'inline-flex items-center justify-center gap-1 rounded-lg border border-line bg-white px-2.5 py-1.5 text-[11px] font-semibold text-ink transition hover:border-wine/30 hover:text-wine',
};

const BADGE_TONES = {
    green: 'bg-[#dcf3dc] text-[#1f5a2c]',
    gold: 'bg-[#fdebc9] text-[#7a5a14]',
    red: 'bg-[#fde3e3] text-[#b3262f]',
    wine: 'bg-wine-dark text-white',
    gray: 'bg-[#efe5e3] text-[#4a3a3f]',
};

const METHOD_META = {
    card: { label: 'Card', iconName: 'card', long: 'Visa / Mastercard' },
    ceft: { label: 'Bank Transfer', iconName: 'bank', long: 'Bank Transfer' },
    qr: { label: 'QR Payment', iconName: 'qr', long: 'QR Payment' },
    intl: { label: 'International Card', iconName: 'globe', long: 'International Card' },
};

const METHOD_TABS = [
    { key: 'all', label: 'All Payments' },
    { key: 'card', label: 'Card' },
    { key: 'ceft', label: 'Bank Transfer' },
    { key: 'qr', label: 'QR Payment' },
    { key: 'intl', label: 'International Card' },
];

function badge(tone, label, iconName = null) {
    return `<span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-[3px] text-[9.5px] font-bold uppercase leading-none tracking-[.03em] ${BADGE_TONES[tone] || BADGE_TONES.gray}">${iconName ? icon(iconName, 'size-3') : ''}${escapeHtml(label)}</span>`;
}

function methodMeta(methodKey) {
    return METHOD_META[methodKey] || { label: 'Demo Payment', iconName: 'card', long: 'Demo Payment' };
}

function shortReference(ref) {
    return String(ref || '').replace(/^WS-/, '');
}

function paidBookingsList() {
    return getBookings()
        .filter((booking) => booking.payment && booking.payment.status === 'paid')
        .sort((a, b) => `${b.payment.paidAt || ''}`.localeCompare(`${a.payment.paidAt || ''}`));
}

function voucherMarkup(booking, docMode, urls) {
    const payment = booking.payment;
    const status = statusMeta(booking.status);
    const method = methodMeta(payment.method);
    const isReceipt = docMode === 'receipt';
    const title = isReceipt ? 'Payment Receipt' : 'Tax Invoice';
    const docNumber = isReceipt ? payment.transactionRef : payment.invoiceNo;
    const dateLabel = isReceipt ? 'Payment Date' : 'Invoice Date';
    const docDate = formatDateTime(payment.paidAt);
    const addons = booking.addons || [];
    const itemsMarkup = `
        <tr>
            <td class="px-3 py-3">
                <p class="text-[12.5px] font-bold text-ink">${escapeHtml(booking.package.name)}</p>
                <p class="mt-0.5 text-[10.5px] text-muted">${escapeHtml(booking.vendor.name)} · ${escapeHtml(booking.eventName)} · ${escapeHtml(formatDate(booking.weddingDate))}</p>
            </td>
            <td class="px-3 py-3 text-center text-muted">1</td>
            <td class="px-3 py-3 text-right font-semibold text-ink">${escapeHtml(moneyDecimal(booking.pricing.packagePrice))}</td>
        </tr>
        ${addons.map((addon) => `
            <tr>
                <td class="px-3 py-3">
                    <p class="text-[12px] font-semibold text-ink">${escapeHtml(addon.name)}</p>
                    <p class="mt-0.5 text-[10.5px] text-muted">Optional add-on</p>
                </td>
                <td class="px-3 py-3 text-center text-muted">1</td>
                <td class="px-3 py-3 text-right font-semibold text-ink">${escapeHtml(moneyDecimal(addon.price))}</td>
            </tr>`).join('')}`;

    return `
    <div class="print-card relative overflow-hidden rounded-xl border border-line/80 bg-white shadow-lg shadow-wine/5">
        <div class="h-1.5 bg-gradient-to-r from-[#e0a030] via-wine-dark to-[#5c132e]"></div>
        <div class="p-5 sm:p-7">
            <div class="flex flex-col justify-between gap-5 sm:flex-row">
                <div class="flex gap-3">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-wine-dark text-white">${icon('file', 'size-5')}</span>
                    <div>
                        <h3 class="font-serif text-[20px] font-semibold text-wine-dark">WeddingSphere (Pvt) Ltd</h3>
                        <p class="text-[10.5px] text-muted">Wedding booking &amp; payment records</p>
                        <p class="mt-0.5 text-[10px] text-muted">Colombo, Sri Lanka · Demo invoice</p>
                        <p class="mt-1 text-[10px] font-semibold text-ink">Booking Ref: <span class="font-mono text-wine">#${escapeHtml(booking.reference)}</span></p>
                    </div>
                </div>
                <div class="sm:text-right">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-[#8a6410]">${isReceipt ? 'Official Payment Receipt' : 'Official Tax Invoice'} · Demo</p>
                    <p class="font-serif text-[24px] font-semibold leading-tight text-wine-dark break-all">#${escapeHtml(docNumber)}</p>
                    <p class="mt-1 text-[10.5px] leading-relaxed text-muted">${dateLabel}: <b class="text-ink">${escapeHtml(docDate)}</b><br>Booking Ref: <b class="text-ink">${escapeHtml(booking.reference)}</b></p>
                </div>
            </div>

            <div class="mt-5 grid gap-3 rounded-xl bg-[#fbf3f1] p-4 sm:grid-cols-2">
                <div>
                    <p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Billed To · Couple</p>
                    <p class="mt-1 text-[13px] font-bold text-ink">${escapeHtml(booking.customer.name)}</p>
                    <p class="mt-0.5 text-[10.5px] leading-relaxed text-muted">${escapeHtml(booking.customer.email)}<br>${escapeHtml(booking.customer.phone)}</p>
                </div>
                <div>
                    <p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Contracted Vendor</p>
                    <p class="mt-1 text-[13px] font-bold text-wine-dark">${escapeHtml(booking.vendor.name)}</p>
                    <p class="mt-0.5 text-[10.5px] leading-relaxed text-muted">${escapeHtml(booking.vendor.categoryLabel || 'Vendor')}<br>${escapeHtml(booking.vendor.tagline || '')}</p>
                </div>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[560px] text-left text-[11.5px]">
                    <thead class="bg-[#fbf1ef] text-[9px] font-bold uppercase tracking-[.08em] text-muted">
                        <tr>
                            <th class="px-3 py-2">Item Description</th>
                            <th class="px-3 py-2 text-center">Qty</th>
                            <th class="px-3 py-2 text-right">Amount (LKR)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60">${itemsMarkup}</tbody>
                </table>
            </div>

            <div class="mt-5 grid gap-4 lg:grid-cols-[1.2fr_1fr]">
                <div class="space-y-3">
                    <div class="rounded-xl border border-[#c7e2cc] bg-[#f2f9f3] p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[.08em] text-[#236336]">${icon('circle-check', 'size-3')} ${isReceipt ? 'Payment Received' : 'Deposit Paid'}</p>
                            ${badge('green', 'Paid')}
                        </div>
                        <p class="mt-2 text-[12px] font-bold text-[#236336]">${escapeHtml(moneyDecimal(payment.amount))} received for booking ${escapeHtml(booking.reference)}</p>
                        <p class="mt-1 text-[10.5px] leading-relaxed text-muted">
                            Paid on <b class="text-ink">${escapeHtml(formatDateTime(payment.paidAt))}</b> via <b class="text-ink">${escapeHtml(payment.methodLabel || method.long)}</b>.
                            Payer: <b class="text-ink">${escapeHtml(payment.payerName || booking.customer.name)}</b> (${escapeHtml(payment.payerEmail || booking.customer.email)}).
                            ${payment.billingCity ? ` Billing city: <b class="text-ink">${escapeHtml(payment.billingCity)}</b>.` : ''}
                        </p>
                        <p class="mt-1 font-mono text-[10px] text-muted">Transaction: ${escapeHtml(payment.transactionRef)}</p>
                    </div>
                    <p class="flex items-start gap-2 rounded-lg bg-[#fdf1d6] px-3 py-2.5 text-[10.5px] leading-relaxed text-[#7a5a14]">
                        ${icon('alert', 'mt-0.5 size-3.5 shrink-0')}
                        <span><b>Demo record:</b> this document shows a simulated payment stored in your browser. No real money was transferred and no tax registration is implied.</span>
                    </p>
                    <div class="no-print flex flex-wrap items-center gap-2">
                        <button type="button" class="${BTN.primary}" data-print-doc>${icon('printer', 'size-3.5')} Print ${isReceipt ? 'Receipt' : 'Invoice'}</button>
                        <button type="button" class="${BTN.soft}" data-toggle-doc="${isReceipt ? 'invoice' : 'receipt'}">${icon(isReceipt ? 'file' : 'receipt', 'size-3.5')} Open ${isReceipt ? 'Invoice' : 'Receipt'}</button>
                        <a href="${urls.paymentSuccessUrl}?ref=${encodeURIComponent(booking.reference)}&txn=${encodeURIComponent(payment.transactionRef)}" class="${BTN.outline}">${icon('eye', 'size-3.5')} View Confirmation</a>
                        <a href="${urls.bookingsUrl}" class="${BTN.outline}">${icon('chevron-left', 'size-3.5')} My Bookings</a>
                    </div>
                </div>

                <dl class="space-y-1.5 rounded-xl bg-[#fbf1ef] p-4 text-[11.5px]">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Package:</dt><dd class="font-semibold text-ink">${escapeHtml(moneyDecimal(booking.pricing.packagePrice))}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Add-ons:</dt><dd class="font-semibold text-ink">${escapeHtml(moneyDecimal(booking.pricing.addonsTotal))}</dd></div>
                    <div class="flex justify-between gap-3 border-t border-line/70 pt-2"><dt class="font-semibold text-ink">Total booking amount:</dt><dd class="font-bold text-ink">${escapeHtml(moneyDecimal(booking.pricing.total))}</dd></div>
                    <div class="flex justify-between gap-3 text-[#2f7544]"><dt class="font-medium">${isReceipt ? 'Amount received (deposit 20%):' : 'Deposit paid (20%):'}</dt><dd class="font-bold">− ${escapeHtml(moneyDecimal(payment.amount))}</dd></div>
                    <div class="rounded-lg bg-white px-3 py-2">
                        <p class="text-[9px] font-bold uppercase tracking-[.08em] text-[#8a6410]">Remaining Balance</p>
                        <div class="mt-0.5 flex items-end justify-between gap-2">
                            <span class="text-[9.5px] text-muted">Due later</span>
                            <span class="font-serif text-[20px] font-semibold text-wine-dark">${escapeHtml(moneyDecimal(booking.pricing.balance))}</span>
                        </div>
                    </div>
                    <div class="flex justify-between gap-3 pt-1 text-[10.5px] text-muted">
                        <dt>Booking status</dt>
                        <dd class="text-right">${badge(status.tone, status.label)}</dd>
                    </div>
                    <div class="flex justify-between gap-3 text-[10.5px] text-muted">
                        <dt>Payment status</dt>
                        <dd class="text-right font-semibold text-[#2f7544]">${escapeHtml(paymentSummary(booking).short)}</dd>
                    </div>
                </dl>
            </div>
        </div>
        <div class="flex flex-col items-center justify-between gap-2 border-t border-line/60 bg-[#fbf1ef] px-5 py-3 text-[10px] text-muted sm:flex-row sm:px-7">
            <p class="inline-flex items-center gap-1.5">${icon('shield-check', 'size-3 text-[#2f7544]')} Stored locally in this browser for the frontend demo</p>
            <p>Document: <b class="font-mono text-ink">${escapeHtml(docNumber)}</b></p>
        </div>
    </div>`;
}

function documentRowMarkup(booking, state, urls) {
    const payment = booking.payment;
    const status = statusMeta(booking.status);
    const method = methodMeta(payment.method);
    const isSelected = booking.reference === state.selectedRef;
    const selectedInvoice = isSelected && state.docMode === 'invoice';
    const selectedReceipt = isSelected && state.docMode === 'receipt';
    const borderClass = isSelected ? 'bg-[#fffaf0]' : 'bg-white';
    const eventLine = `${formatDate(booking.weddingDate)} · ${booking.eventName}`;

    return `
    <div class="flex flex-col gap-4 p-5 transition hover:bg-[#fff8f6] sm:p-6 lg:flex-row lg:items-center lg:justify-between ${borderClass}">
        <div class="flex min-w-0 items-start gap-3.5">
            <div class="relative size-14 shrink-0 overflow-hidden rounded-lg bg-gradient-to-br from-[#8a6a3a] to-[#3d2a1c]">
                <span class="absolute inset-0 flex items-center justify-center font-serif text-[14px] font-semibold text-white/90">${escapeHtml(initials(booking.vendor.name))}</span>
                ${booking.vendor.image ? `<img src="${escapeHtml(booking.vendor.image)}" alt="" class="relative size-full object-cover" loading="lazy" onerror="this.style.display='none'">` : ''}
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-1.5">
                    ${badge('green', 'Paid', 'check')}
                    <span class="rounded bg-chip px-2 py-0.5 font-mono text-[10px] font-bold text-wine-dark">${escapeHtml(payment.invoiceNo)}</span>
                    <span class="rounded bg-chip px-2 py-0.5 font-mono text-[10px] text-muted">${escapeHtml(payment.transactionRef)}</span>
                </div>
                <h3 class="mt-1.5 font-serif text-[18px] font-semibold leading-tight text-ink">${escapeHtml(booking.vendor.name)}</h3>
                <p class="mt-0.5 text-[11.5px] text-muted">${escapeHtml(booking.package.name)}</p>
                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[10.5px] text-muted">
                    <span class="inline-flex items-center gap-1.5">${icon('calendar', 'size-3 text-wine/75')} ${escapeHtml(eventLine)}</span>
                    <span class="inline-flex items-center gap-1.5">${icon(method.iconName, 'size-3 text-wine/75')} ${escapeHtml(payment.methodLabel || method.long)}</span>
                </div>
            </div>
        </div>
        <div class="flex shrink-0 flex-col gap-2.5 border-t border-line/60 pt-3 lg:w-[300px] lg:items-end lg:border-l lg:border-t-0 lg:pl-5 lg:pt-0">
            <div class="text-left lg:text-right">
                <p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Deposit Paid · ${escapeHtml(formatDate(payment.paidAt))}</p>
                <p class="font-serif text-[20px] font-semibold leading-tight text-wine-dark">${escapeHtml(money(payment.amount))}</p>
                <p class="mt-0.5 text-[10px] text-muted">Booking ${escapeHtml(booking.reference)} · ${badge(status.tone, status.label)}</p>
            </div>
            <div class="flex flex-wrap gap-1.5 lg:justify-end">
                <button type="button" class="${selectedInvoice ? BTN.primary : BTN.soft}" data-view-invoice="${escapeHtml(booking.reference)}">${icon('file', 'size-3')} View Invoice</button>
                <button type="button" class="${selectedReceipt ? BTN.primary : BTN.soft}" data-view-receipt="${escapeHtml(booking.reference)}">${icon('receipt', 'size-3')} View Receipt</button>
                <button type="button" class="${BTN.outline}" data-txn-details="${escapeHtml(booking.reference)}">${icon('eye', 'size-3')} Details</button>
            </div>
        </div>
    </div>`;
}

function historyRowMarkup(booking) {
    const payment = booking.payment;
    const method = methodMeta(payment.method);

    return `
    <tr class="transition hover:bg-[#fff8f6]">
        <td class="px-6 py-3.5 font-mono text-[11px] font-bold text-wine">#${escapeHtml(payment.transactionRef)}</td>
        <td class="px-3 py-3.5">
            <p class="font-semibold text-ink">${escapeHtml(formatDate(payment.paidAt))}</p>
            <p class="text-[10px] text-muted">${escapeHtml(formatDateTime(payment.paidAt).split(', ').slice(1).join(', ') || '')}</p>
        </td>
        <td class="px-3 py-3.5">
            <p class="font-bold text-ink">${escapeHtml(booking.vendor.name)}</p>
            <p class="text-[10.5px] text-muted">${escapeHtml(booking.package.name)} · ${escapeHtml(booking.reference)}</p>
        </td>
        <td class="px-3 py-3.5">
            <p class="font-semibold text-ink">${escapeHtml(payment.payerName || booking.customer.name)}</p>
            <p class="inline-flex items-center gap-1.5 text-[10.5px] text-muted">${icon(method.iconName, 'size-3')} ${escapeHtml(payment.methodLabel || method.long)}</p>
        </td>
        <td class="px-3 py-3.5 text-right font-serif text-[15px] font-semibold text-wine-dark">${escapeHtml(moneyDecimal(payment.amount))}</td>
        <td class="px-3 py-3.5">${badge('green', 'Deposit paid', 'circle-check')}</td>
        <td class="px-6 py-3.5">
            <div class="flex items-center justify-center gap-1.5">
                <button type="button" class="${BTN.small}" data-view-receipt="${escapeHtml(booking.reference)}" title="View receipt">${icon('receipt', 'size-3.5')} Receipt</button>
                <button type="button" class="${BTN.smallOutline}" data-txn-details="${escapeHtml(booking.reference)}" title="Transaction details">${icon('eye', 'size-3.5')} Details</button>
            </div>
        </td>
    </tr>`;
}

function transactionModalMarkup(booking, urls) {
    const payment = booking.payment;
    const status = statusMeta(booking.status);
    const method = methodMeta(payment.method);
    const addons = booking.addons || [];
    const history = (booking.history || []).slice().reverse().map((item) => {
        const meta = statusMeta(item.status);
        return `
            <li class="flex gap-2.5">
                <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-[#fbf1ef] text-wine">${icon(meta.icon, 'size-2.5')}</span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-[11px] font-bold text-ink">${escapeHtml(meta.label)}</p>
                        <span class="text-[9.5px] text-muted">${escapeHtml(formatDateTime(item.at))}</span>
                    </div>
                    <p class="text-[10.5px] leading-relaxed text-muted">${escapeHtml(item.note || '')}</p>
                </div>
            </li>`;
    }).join('');

    return `
        <div class="flex items-start justify-between gap-4 border-b border-line/70 px-5 py-4 sm:px-6">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[.08em] text-gold-ink">Transaction Details</p>
                <h2 class="mt-1 font-serif text-[22px] font-semibold text-wine-dark">${escapeHtml(payment.transactionRef)}</h2>
                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                    ${badge('green', 'Deposit paid', 'circle-check')}
                    ${badge(status.tone, status.label)}
                </div>
            </div>
            <button type="button" class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-chip text-wine-dark transition hover:bg-[#ecdcd9]" data-modal-close aria-label="Close transaction details">
                ${icon('x', 'size-4')}
            </button>
        </div>
        <div class="max-h-[66vh] space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
            <div class="rounded-xl bg-[#f6ebe8] px-4 py-4 text-center">
                <p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-[#8a6410]">Amount Paid (Simulated)</p>
                <p class="mt-1 font-serif text-[30px] font-semibold leading-none text-wine-dark">${escapeHtml(money(payment.amount))}</p>
                <p class="mt-2 text-[10.5px] text-muted">Paid on ${escapeHtml(formatDateTime(payment.paidAt))}</p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-line/70 p-3.5">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Payment Information</p>
                    <dl class="mt-2 space-y-1.5 text-[11px]">
                        <div class="flex justify-between gap-3"><dt class="text-muted">Transaction</dt><dd class="font-mono font-semibold text-ink">${escapeHtml(payment.transactionRef)}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Invoice number</dt><dd class="font-mono font-semibold text-ink">${escapeHtml(payment.invoiceNo)}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Method</dt><dd class="font-semibold text-ink">${escapeHtml(payment.methodLabel || method.long)}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Status</dt><dd class="font-semibold text-[#2f7544]">Paid (demo)</dd></div>
                    </dl>
                </div>
                <div class="rounded-xl border border-line/70 p-3.5">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Payer Information</p>
                    <dl class="mt-2 space-y-1.5 text-[11px]">
                        <div class="flex justify-between gap-3"><dt class="text-muted">Name</dt><dd class="text-right font-semibold text-ink">${escapeHtml(payment.payerName || booking.customer.name)}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Email</dt><dd class="text-right font-semibold text-ink break-all">${escapeHtml(payment.payerEmail || booking.customer.email)}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Phone</dt><dd class="text-right font-semibold text-ink">${escapeHtml(payment.payerPhone || booking.customer.phone)}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Billing city</dt><dd class="text-right font-semibold text-ink">${escapeHtml(payment.billingCity || '—')}</dd></div>
                    </dl>
                </div>
            </div>

            <div>
                <h3 class="font-serif text-[17px] font-semibold text-wine-dark">Booking Information</h3>
                <div class="mt-2 rounded-xl bg-[#fbf3f1] p-4">
                    <div class="flex items-start gap-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-white text-wine">${icon('receipt', 'size-4')}</span>
                        <div class="min-w-0">
                            <p class="text-[12.5px] font-bold text-ink">${escapeHtml(booking.vendor.name)}</p>
                            <p class="text-[11px] text-muted">${escapeHtml(booking.package.name)}${addons.length ? ` + ${escapeHtml(addons.map((addon) => addon.name).join(', '))}` : ''}</p>
                            <p class="mt-1 inline-flex flex-wrap items-center gap-x-3 gap-y-1 text-[10.5px] text-muted">
                                <span>${icon('calendar', 'size-3')} ${escapeHtml(formatDate(booking.weddingDate))}</span>
                                <span>${icon('map-pin', 'size-3')} ${escapeHtml(booking.venue)}</span>
                            </p>
                        </div>
                    </div>
                    <dl class="mt-3 grid gap-1.5 border-t border-line/70 pt-3 text-[11px] sm:grid-cols-2">
                        <div class="flex justify-between gap-3"><dt class="text-muted">Booking reference</dt><dd class="font-mono font-semibold text-ink">${escapeHtml(booking.reference)}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Event</dt><dd class="text-right font-semibold text-ink">${escapeHtml(booking.eventName)} · ${escapeHtml(booking.startTime)}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Total booking amount</dt><dd class="font-semibold text-ink">${escapeHtml(moneyDecimal(booking.pricing.total))}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Deposit paid (20%)</dt><dd class="font-semibold text-[#2f7544]">${escapeHtml(moneyDecimal(payment.amount))}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Remaining balance</dt><dd class="font-semibold text-wine-dark">${escapeHtml(moneyDecimal(booking.pricing.balance))}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Expected guests</dt><dd class="font-semibold text-ink">${escapeHtml(booking.guests)}</dd></div>
                    </dl>
                </div>
            </div>

            <div>
                <h3 class="font-serif text-[17px] font-semibold text-wine-dark">Booking History</h3>
                <ul class="mt-3 space-y-3">${history}</ul>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line/70 bg-[#fffdfb] px-5 py-4 sm:px-6">
            <button type="button" class="${BTN.soft}" data-modal-close>Close</button>
            <button type="button" class="${BTN.soft}" data-view-receipt="${escapeHtml(booking.reference)}">${icon('receipt', 'size-3.5')} View Receipt</button>
            <a href="${urls.paymentSuccessUrl}?ref=${encodeURIComponent(booking.reference)}&txn=${encodeURIComponent(payment.transactionRef)}" class="${BTN.primary}">${icon('eye', 'size-3.5')} View Confirmation</a>
        </div>`;
}

function infoBanner(tone, title, message) {
    const tones = {
        success: 'border-[#c7e2cc] bg-[#f2f9f3] text-[#236336]',
        info: 'border-[#f0d9a8] bg-[#fffaf0] text-[#7a5a14]',
        error: 'border-[#f5c2c7] bg-[#fdecec] text-[#8f2430]',
    };
    return `
        <div class="flex items-start gap-2.5 rounded-xl border px-4 py-3.5 text-[11.5px] ${tones[tone] || tones.info}" role="status">
            <span class="mt-0.5 shrink-0">${icon(tone === 'info' ? 'clock' : 'circle-check', 'size-4')}</span>
            <div>
                <p class="font-bold">${escapeHtml(title)}</p>
                <p class="mt-0.5 leading-relaxed opacity-90">${escapeHtml(message)}</p>
            </div>
        </div>`;
}

function initInvoices() {
    const root = document.getElementById('invoices-app');
    if (!root) return;

    const urls = {
        bookingsUrl: root.dataset.bookingsUrl || '/workspace/bookings',
        requestUrl: root.dataset.requestUrl || '/workspace/bookings?request=1',
        checkoutUrl: root.dataset.checkoutUrl || '/workspace/bookings/checkout',
        paymentSuccessUrl: root.dataset.paymentSuccessUrl || '/workspace/bookings/payment-success',
        invoicesUrl: root.dataset.invoicesUrl || '/workspace/bookings/invoices',
    };

    const loading = root.querySelector('#invoices-loading');
    const empty = root.querySelector('#invoices-empty');
    const content = root.querySelector('#invoices-content');
    const banners = root.querySelector('#invoices-banners');
    const voucherWrap = root.querySelector('#invoice-voucher');
    const tabsWrap = root.querySelector('#invoice-tabs');
    const searchInput = root.querySelector('#invoice-search');
    const resetBtn = root.querySelector('#invoice-reset');
    const countEl = root.querySelector('#invoice-count');
    const noResults = root.querySelector('#invoice-no-results');
    const documentsSection = root.querySelector('#documents-section');
    const historySection = root.querySelector('#history-section');
    const documentsList = root.querySelector('#documents-list');
    const historyList = root.querySelector('#history-list');
    const documentsCount = root.querySelector('#documents-count');

    const params = new URLSearchParams(window.location.search);
    const requestedRef = params.get('ref') || '';
    const requestedDoc = params.get('doc') === 'receipt' ? 'receipt' : 'invoice';

    const state = {
        selectedRef: requestedRef,
        docMode: requestedDoc,
        method: 'all',
        query: '',
        missingRef: requestedRef,
    };

    // Transaction details modal.
    const modal = document.createElement('div');
    modal.id = 'transaction-details-modal';
    modal.className = 'fixed inset-0 z-[70] hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-label', 'Transaction details');
    modal.innerHTML = '<div class="w-full max-w-2xl overflow-hidden rounded-2xl border border-line bg-white shadow-2xl" data-modal-panel></div>';
    document.body.appendChild(modal);
    const modalPanel = modal.querySelector('[data-modal-panel]');

    function openModal(reference) {
        const booking = paidBookingsList().find((item) => item.reference === reference);
        if (!booking) return;
        modalPanel.innerHTML = transactionModalMarkup(booking, urls);
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
        modal.querySelector('[data-modal-close]')?.focus();
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    }

    modal.addEventListener('click', (event) => {
        if (event.target === modal || event.target.closest('[data-modal-close]')) {
            closeModal();
            return;
        }
        const receiptButton = event.target.closest('[data-view-receipt]');
        if (receiptButton) {
            selectDocument(receiptButton.dataset.viewReceipt, 'receipt');
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });

    function syncUrl() {
        const next = new URLSearchParams(window.location.search);
        if (state.selectedRef) {
            next.set('ref', state.selectedRef);
            next.set('doc', state.docMode);
        } else {
            next.delete('ref');
            next.delete('doc');
        }
        const query = next.toString();
        window.history.replaceState({}, document.title, `${window.location.pathname}${query ? `?${query}` : ''}`);
    }

    function selectDocument(reference, mode) {
        state.selectedRef = reference;
        state.docMode = mode === 'receipt' ? 'receipt' : 'invoice';
        state.missingRef = null;
        syncUrl();
        render();
        root.querySelector('#highlighted-doc-heading')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function updateKpis(allBookings, paid) {
        const paidTotal = paid.reduce((sum, booking) => sum + Number(booking.payment.amount || 0), 0);
        const balanceTotal = paid.reduce((sum, booking) => sum + Number(booking.pricing.balance || 0), 0);
        const acceptedUnpaid = allBookings.filter((booking) => booking.status === 'accepted' && !booking.payment);
        const pending = allBookings.filter((booking) => booking.status === 'pending_approval').length;
        const acceptedDue = acceptedUnpaid.reduce((sum, booking) => sum + Number(booking.pricing.deposit || 0), 0);

        root.querySelector('#kpi-invoice-count').textContent = String(paid.length);
        root.querySelector('#kpi-invoice-sub').textContent = paid.length === 1 ? '1 invoice issued for a paid deposit' : `${paid.length} invoices issued for paid deposits`;
        root.querySelector('#kpi-deposits-total').textContent = money(paidTotal);
        root.querySelector('#kpi-deposits-sub').textContent = `${paid.length} simulated deposit payment${paid.length === 1 ? '' : 's'} recorded`;
        root.querySelector('#kpi-balance-total').textContent = money(balanceTotal);
        root.querySelector('#kpi-awaiting-count').textContent = String(acceptedUnpaid.length);
        root.querySelector('#kpi-awaiting-sub').textContent = acceptedUnpaid.length
            ? `${money(acceptedDue)} due after vendor approval`
            : (pending ? `${pending} request${pending === 1 ? '' : 's'} still pending approval` : 'No accepted bookings waiting for deposit');
    }

    function renderTabs(paid) {
        const counts = { all: paid.length, card: 0, ceft: 0, qr: 0, intl: 0 };
        paid.forEach((booking) => {
            const key = booking.payment.method;
            if (counts[key] !== undefined) counts[key] += 1;
        });

        tabsWrap.innerHTML = METHOD_TABS.map((tab) => {
            const active = state.method === tab.key;
            const classes = active
                ? 'rounded-full bg-wine-dark px-3 py-1.5 text-[11.5px] font-medium text-white shadow-xs transition'
                : 'rounded-full bg-chip px-3 py-1.5 text-[11.5px] font-medium text-[#4e3c42] transition hover:bg-[#ecdcd9] hover:text-wine';
            return `<button type="button" role="tab" aria-selected="${active}" data-method-tab="${tab.key}" class="${classes}">${escapeHtml(tab.label)} (${counts[tab.key] || 0})</button>`;
        }).join('');
    }

    function filteredPaid(paid) {
        const query = state.query.trim().toLowerCase();
        return paid.filter((booking) => {
            const inMethod = state.method === 'all' || booking.payment.method === state.method;
            const haystack = [
                booking.reference,
                booking.payment.invoiceNo,
                booking.payment.transactionRef,
                booking.vendor.name,
                booking.vendor.categoryLabel,
                booking.package.name,
                booking.eventName,
                booking.payment.payerName,
                booking.payment.payerEmail,
            ].join(' ').toLowerCase();
            return inMethod && (!query || haystack.includes(query));
        });
    }

    function render() {
        const allBookings = getBookings();
        const paid = paidBookingsList();

        loading.classList.add('hidden');

        if (paid.length === 0) {
            state.selectedRef = null;
            syncUrl();
            empty.classList.remove('hidden');
            content.classList.add('hidden');
            updateKpis(allBookings, paid);
            banners.innerHTML = state.missingRef
                ? infoBanner('info', `No payment found for ${state.missingRef}`, 'There is no paid invoice with that booking reference in this browser yet.')
                : '';
            return;
        }

        if (!paid.some((booking) => booking.reference === state.selectedRef)) {
            state.selectedRef = paid[0].reference;
            state.docMode = 'invoice';
            syncUrl();
        }

        const selected = paid.find((booking) => booking.reference === state.selectedRef) || paid[0];
        const visible = filteredPaid(paid);

        empty.classList.add('hidden');
        content.classList.remove('hidden');

        const bannerParts = [];
        if (state.missingRef && !paid.some((booking) => booking.reference === state.missingRef)) {
            bannerParts.push(infoBanner('info', `No paid invoice found for ${state.missingRef}`, 'Showing your latest paid booking instead. Only bookings with a paid deposit have an invoice or receipt.'));
        }
        bannerParts.push(infoBanner(
            'success',
            `Showing ${state.docMode === 'receipt' ? 'receipt' : 'invoice'} #${state.docMode === 'receipt' ? selected.payment.transactionRef : selected.payment.invoiceNo}`,
            `${selected.vendor.name} · Booking ${selected.reference} · Deposit ${money(selected.payment.amount)} paid (simulated).`
        ));
        banners.innerHTML = bannerParts.join('');

        updateKpis(allBookings, paid);
        renderTabs(paid);

        voucherWrap.innerHTML = voucherMarkup(selected, state.docMode, urls);
        root.querySelector('#voucher-section-title').textContent = state.docMode === 'receipt'
            ? `Highlighted Receipt · ${selected.payment.transactionRef}`
            : `Highlighted Invoice · ${selected.payment.invoiceNo}`;
        root.querySelector('#voucher-section-note').textContent = `Booking ${selected.reference} · simulated payment record`;

        documentsList.innerHTML = visible.map((booking) => documentRowMarkup(booking, state, urls)).join('');
        historyList.innerHTML = visible.map((booking) => historyRowMarkup(booking)).join('');
        documentsCount.textContent = `${visible.length} document${visible.length === 1 ? '' : 's'}`;

        const noMatches = visible.length === 0;
        noResults.classList.toggle('hidden', !noMatches);
        documentsSection.classList.toggle('hidden', noMatches);
        historySection.classList.toggle('hidden', noMatches);

        countEl.textContent = noMatches
            ? `No records match your filters (${paid.length} paid booking${paid.length === 1 ? '' : 's'} in total).`
            : `Showing ${visible.length} of ${paid.length} paid booking${paid.length === 1 ? '' : 's'}.`;

        resetBtn.classList.toggle('hidden', state.method === 'all' && !state.query.trim());
    }

    tabsWrap.addEventListener('click', (event) => {
        const button = event.target.closest('[data-method-tab]');
        if (!button) return;
        state.method = button.dataset.methodTab;
        render();
    });

    searchInput.addEventListener('input', (event) => {
        state.query = event.target.value;
        render();
    });

    resetBtn.addEventListener('click', () => {
        state.method = 'all';
        state.query = '';
        searchInput.value = '';
        render();
    });

    // Voucher actions (delegated on the whole content area for row actions too).
    content.addEventListener('click', (event) => {
        const invoiceBtn = event.target.closest('[data-view-invoice]');
        if (invoiceBtn) {
            selectDocument(invoiceBtn.dataset.viewInvoice, 'invoice');
            return;
        }

        const receiptBtn = event.target.closest('[data-view-receipt]');
        if (receiptBtn) {
            selectDocument(receiptBtn.dataset.viewReceipt, 'receipt');
            return;
        }

        const detailsBtn = event.target.closest('[data-txn-details]');
        if (detailsBtn) {
            openModal(detailsBtn.dataset.txnDetails);
            return;
        }

        const toggleDoc = event.target.closest('[data-toggle-doc]');
        if (toggleDoc) {
            selectDocument(state.selectedRef, toggleDoc.dataset.toggleDoc);
            return;
        }

        const printDoc = event.target.closest('[data-print-doc]');
        if (printDoc) {
            document.body.classList.add('printing-voucher');
            window.print();
            window.setTimeout(() => document.body.classList.remove('printing-voucher'), 500);
        }
    });

    window.addEventListener('afterprint', () => {
        document.body.classList.remove('printing-voucher');
    });

    const printStatementBtn = root.querySelector('#print-statement');
    printStatementBtn?.addEventListener('click', () => {
        document.body.classList.remove('printing-voucher');
        window.print();
    });

    subscribe(render);
    window.addEventListener('pageshow', render);

    render();
}

initInvoices();
