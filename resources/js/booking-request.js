import {
    ADDONS,
    VENDORS,
    computePricing,
    createBooking,
    escapeHtml,
    getPackages,
    getVendor,
    icon,
    initials,
    money,
    toIsoDate,
} from './booking-store.js';

const FIELD_IDS = {
    vendor: 'req-vendor',
    package: 'req-package',
    weddingDate: 'req-date',
    eventName: 'req-event-name',
    startTime: 'req-start-time',
    venue: 'req-venue',
    guests: 'req-guests',
    name: 'req-name',
    email: 'req-email',
    phone: 'req-phone',
    terms: 'req-terms',
};

export function initBookingRequest(root, urls) {
    const form = root.querySelector('#booking-request-form');
    if (!form) return;

    const vendorSelect = form.querySelector('#req-vendor');
    const packageSelect = form.querySelector('#req-package');
    const addonsWrap = form.querySelector('#req-addons');
    const dateInput = form.querySelector('#req-date');
    const termsInput = form.querySelector('#req-terms');
    const submitBtn = form.querySelector('#req-submit');
    const submitLabel = form.querySelector('#req-submit-label');
    const errorSummary = form.querySelector('#request-error-summary');
    const summaryAddons = form.querySelector('#summary-addons');
    const summaryPackage = form.querySelector('#summary-package');
    const summaryTotal = form.querySelector('#summary-total');
    const summaryDeposit = form.querySelector('#summary-deposit');
    const summaryBalance = form.querySelector('#summary-balance');

    dateInput.min = toIsoDate();

    // Populate vendor options.
    vendorSelect.innerHTML = [
        '<option value="">Choose a vendor</option>',
        ...VENDORS.map((vendor) => `<option value="${escapeHtml(vendor.slug)}">${escapeHtml(vendor.name)} — ${escapeHtml(vendor.categoryLabel)}</option>`),
    ].join('');

    // Populate optional add-ons.
    addonsWrap.innerHTML = ADDONS.map((addon) => `
        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line/70 bg-white p-3.5 transition hover:border-wine/25">
            <input type="checkbox" data-addon value="${escapeHtml(addon.key)}" class="mt-0.5 size-4 shrink-0 accent-[#732f46]">
            <span class="min-w-0 flex-1">
                <span class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-[12.5px] font-bold text-ink">${escapeHtml(addon.name)}</span>
                    <span class="text-[12px] font-bold text-wine-dark">+ ${escapeHtml(money(addon.price))}</span>
                </span>
                <span class="mt-0.5 block text-[10.5px] leading-relaxed text-muted">${escapeHtml(addon.desc)}</span>
            </span>
        </label>
    `).join('');

    function populatePackages(preferredKey = 'signature') {
        const packages = getPackages(vendorSelect.value);
        if (!vendorSelect.value) {
            packageSelect.innerHTML = '<option value="">Choose a vendor first</option>';
            packageSelect.disabled = true;
            return;
        }

        packageSelect.disabled = false;
        packageSelect.innerHTML = packages.map((pkg) => (
            `<option value="${escapeHtml(pkg.key)}">${escapeHtml(pkg.name)} — ${escapeHtml(money(pkg.price))}</option>`
        )).join('');
        packageSelect.value = packages.some((pkg) => pkg.key === preferredKey) ? preferredKey : (packages[0]?.key || '');
    }

    function selectedAddonKeys() {
        return [...addonsWrap.querySelectorAll('[data-addon]:checked')].map((input) => input.value);
    }

    function currentPricing() {
        return computePricing(vendorSelect.value, packageSelect.value, selectedAddonKeys());
    }

    function renderPreview() {
        const vendor = getVendor(vendorSelect.value);
        const vendorPreview = form.querySelector('#req-vendor-preview');
        const packagePreview = form.querySelector('#req-package-preview');
        const pricing = currentPricing();

        if (!vendor) {
            vendorPreview.innerHTML = `
                <div class="flex items-center gap-3 rounded-xl bg-[#fbf3f1] p-3.5 text-[11.5px] text-muted">
                    ${icon('user', 'size-4 text-wine')} Choose a vendor above to see their details.
                </div>`;
        } else {
            vendorPreview.innerHTML = `
                <div class="flex items-start gap-3.5 rounded-xl bg-[#fbf3f1] p-3.5">
                    <div class="relative size-16 shrink-0 overflow-hidden rounded-lg bg-gradient-to-br from-[#8a6a3a] to-[#3d2a1c]">
                        <span class="absolute inset-0 flex items-center justify-center text-[14px] font-bold text-white/90">${escapeHtml(initials(vendor.name))}</span>
                        <img src="${escapeHtml(vendor.image)}" alt="" class="relative size-full object-cover" loading="lazy" onerror="this.style.display='none'">
                    </div>
                    <div class="min-w-0">
                        <p class="text-[9px] font-bold uppercase tracking-[.08em] text-[#8a6410]">${escapeHtml(vendor.categoryLabel)}</p>
                        <p class="font-serif text-[16px] font-semibold leading-tight text-wine-dark">${escapeHtml(vendor.name)}</p>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-muted">${escapeHtml(vendor.description)}</p>
                    </div>
                </div>`;
        }

        if (!pricing.package) {
            packagePreview.innerHTML = `
                <div class="rounded-xl bg-[#fbf3f1] p-3.5 text-[11.5px] text-muted">Package details will appear here.</div>`;
        } else {
            packagePreview.innerHTML = `
                <div class="rounded-xl bg-[#fbf3f1] p-3.5">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="text-[9px] font-bold uppercase tracking-[.08em] text-[#8a6410]">${escapeHtml(pricing.package.tier)} Package</p>
                            <p class="text-[12.5px] font-bold text-ink">${escapeHtml(pricing.package.name)}</p>
                        </div>
                        <p class="font-serif text-[16px] font-semibold text-wine-dark">${escapeHtml(money(pricing.package.price))}</p>
                    </div>
                    <p class="mt-1 text-[10.5px] leading-relaxed text-muted">${escapeHtml(pricing.package.description)}</p>
                    <ul class="mt-2.5 grid gap-1 text-[10.5px] text-[#4a3a3f] sm:grid-cols-2">
                        ${pricing.package.features.map((feature) => `<li class="flex items-start gap-1.5">${icon('check', 'mt-0.5 size-3 text-[#2f7544]')}<span>${escapeHtml(feature)}</span></li>`).join('')}
                    </ul>
                </div>`;
        }

        summaryPackage.textContent = pricing.package ? money(pricing.package.price) : '—';
        summaryAddons.innerHTML = pricing.addons.length
            ? pricing.addons.map((addon) => `
                <div class="flex justify-between gap-3 text-[10.5px] text-muted">
                    <span>${escapeHtml(addon.name)}</span>
                    <span class="font-medium text-ink">${escapeHtml(money(addon.price))}</span>
                </div>`).join('')
            : '<p class="text-[10.5px] text-muted">No add-ons selected</p>';
        summaryTotal.textContent = money(pricing.total);
        summaryDeposit.textContent = money(pricing.deposit);
        summaryBalance.textContent = money(pricing.balance);
        submitLabel.textContent = pricing.package ? `Submit Booking Request — ${money(pricing.total)}` : 'Submit Booking Request';
    }

    function setError(field, message) {
        const errorEl = form.querySelector(`[data-error-for="${field}"]`);
        const input = field === 'terms' ? termsInput : document.getElementById(FIELD_IDS[field]);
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
        Object.keys(FIELD_IDS).forEach((field) => setError(field, ''));
        errorSummary.classList.add('hidden');
        errorSummary.innerHTML = '';
    }

    function validate() {
        const errors = {};
        const vendor = vendorSelect.value;
        const pricing = currentPricing();

        if (!vendor) errors.vendor = 'Please choose a vendor.';
        if (!pricing.package) errors.package = 'Please choose a package.';
        if (!dateInput.value) {
            errors.weddingDate = 'Please choose your wedding date.';
        } else if (dateInput.value < toIsoDate()) {
            errors.weddingDate = 'Please choose a date from today onwards.';
        }
        if (!form.querySelector('#req-event-name').value.trim()) errors.eventName = 'Please enter the event name.';
        if (!form.querySelector('#req-start-time').value) errors.startTime = 'Please choose a start time.';
        if (!form.querySelector('#req-venue').value.trim()) errors.venue = 'Please enter the venue or city.';

        const guests = Number(form.querySelector('#req-guests').value);
        if (!Number.isFinite(guests) || guests < 1) errors.guests = 'Please enter at least 1 guest.';
        if (guests > 5000) errors.guests = 'Please enter a guest count below 5,000.';

        if (!form.querySelector('#req-name').value.trim()) errors.name = 'Please enter your name.';

        const email = form.querySelector('#req-email').value.trim();
        if (!email) {
            errors.email = 'Please enter your email address.';
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            errors.email = 'Please enter a valid email address.';
        }

        const phone = form.querySelector('#req-phone').value.trim();
        const digits = phone.replace(/\D/g, '');
        if (!phone) {
            errors.phone = 'Please enter your phone number.';
        } else if (digits.length < 7) {
            errors.phone = 'Please enter a valid phone number.';
        }

        if (!termsInput.checked) errors.terms = 'Please tick the box to confirm this is a booking request.';

        return errors;
    }

    form.addEventListener('change', (event) => {
        if (event.target === vendorSelect) {
            populatePackages(packageSelect.value || 'signature');
            setError('vendor', '');
            setError('package', '');
            renderPreview();
            return;
        }
        if (event.target === packageSelect) {
            setError('package', '');
            renderPreview();
            return;
        }
        if (event.target.matches('[data-addon]')) {
            renderPreview();
            return;
        }
        if (event.target === termsInput) setError('terms', '');
        if (event.target.id && FIELD_IDS[Object.keys(FIELD_IDS).find((key) => FIELD_IDS[key] === event.target.id)]) {
            const field = Object.keys(FIELD_IDS).find((key) => FIELD_IDS[key] === event.target.id);
            setError(field, '');
        }
    });

    form.addEventListener('input', (event) => {
        const field = Object.keys(FIELD_IDS).find((key) => FIELD_IDS[key] === event.target.id);
        if (field) setError(field, '');
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearErrors();

        const errors = validate();
        const errorKeys = Object.keys(errors);
        if (errorKeys.length > 0) {
            errorKeys.forEach((field) => setError(field, errors[field]));
            errorSummary.innerHTML = `
                <p class="font-bold">Please fix the following before submitting:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-4">
                    ${errorKeys.map((field) => `<li>${escapeHtml(errors[field])}</li>`).join('')}
                </ul>`;
            errorSummary.classList.remove('hidden');
            errorSummary.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-70');
        submitLabel.textContent = 'Submitting request…';

        const pricing = currentPricing();
        const vendor = getVendor(vendorSelect.value);

        try {
            const booking = createBooking({
                vendorSlug: vendor.slug,
                packageKey: pricing.package.key,
                addonKeys: selectedAddonKeys(),
                weddingDate: dateInput.value,
                eventName: form.querySelector('#req-event-name').value.trim(),
                startTime: form.querySelector('#req-start-time').value,
                venue: form.querySelector('#req-venue').value.trim(),
                guests: Number(form.querySelector('#req-guests').value),
                customer: {
                    name: form.querySelector('#req-name').value.trim(),
                    email: form.querySelector('#req-email').value.trim(),
                    phone: form.querySelector('#req-phone').value.trim(),
                },
                notes: form.querySelector('#req-notes').value.trim(),
            });

            window.location.href = `${urls.bookingsUrl}?submitted=${encodeURIComponent(booking.reference)}`;
        } catch (error) {
            submitBtn.disabled = false;
            submitBtn.classList.remove('opacity-70');
            renderPreview();
            errorSummary.textContent = error.message || 'The booking request could not be submitted. Please try again.';
            errorSummary.classList.remove('hidden');
            errorSummary.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    // Prefill from query string (used by "Request Again" links).
    const params = new URLSearchParams(window.location.search);
    const requestedVendor = params.get('vendor');
    const requestedPackage = params.get('package');
    if (requestedVendor && getVendor(requestedVendor)) {
        vendorSelect.value = requestedVendor;
        populatePackages(requestedPackage || 'signature');
    } else {
        populatePackages('signature');
    }

    renderPreview();
}
