// ---------------------------------------------------------------------------
// WeddingSphere booking & payment frontend store
// ---------------------------------------------------------------------------
// This project is frontend-only for this workflow. Every booking, vendor
// decision and simulated deposit is kept in one localStorage record so that
// the five booking pages and the vendor dashboard all read the same data.
// No real payment is taken and nothing is sent to a server.
// ---------------------------------------------------------------------------

export const STORE_KEY = 'weddingsphere.bookings.v1';

export const STATUS_META = {
    pending_approval: { label: 'Pending Approval', tone: 'gold', tab: 'pending', icon: 'hourglass' },
    accepted: { label: 'Accepted – Awaiting Deposit', tone: 'wine', tab: 'accepted', icon: 'circle-check' },
    rejected: { label: 'Rejected', tone: 'red', tab: 'rejected', icon: 'x' },
    deposit_paid: { label: 'Deposit Paid', tone: 'green', tab: 'deposit_paid', icon: 'circle-check' },
    confirmed: { label: 'Confirmed', tone: 'green', tab: 'confirmed', icon: 'badge-check' },
};

export const STATUS_TABS = [
    { key: 'all', label: 'All Bookings' },
    { key: 'pending', label: 'Pending Approval' },
    { key: 'accepted', label: 'Accepted' },
    { key: 'rejected', label: 'Rejected' },
    { key: 'deposit_paid', label: 'Deposit Paid' },
    { key: 'confirmed', label: 'Confirmed' },
];

export const ADDONS = [
    { key: 'extra-hour', name: 'Extra service hour', price: 25000, desc: 'Add one more hour of service on the wedding day.' },
    { key: 'extra-crew', name: 'Extra team member', price: 15000, desc: 'Add one extra team member for the event.' },
    { key: 'priority-delivery', name: 'Priority delivery', price: 12000, desc: 'Move your final delivery to the front of the queue.' },
];

export const PAYMENT_METHODS = [
    { key: 'card', name: 'Visa / Mastercard', tag: 'Card', icon: 'card', sub: 'Pay with a local or international card (simulated).', chips: ['Visa', 'Mastercard'] },
    { key: 'ceft', name: 'Bank Transfer', tag: 'Bank', icon: 'bank', sub: 'Direct bank transfer using your booking reference (simulated).', chips: ['Local banks'] },
    { key: 'qr', name: 'QR Payment', tag: 'QR', icon: 'qr', sub: 'Scan a QR code with a banking app (simulated).', chips: ['Mobile banking'] },
    { key: 'intl', name: 'International Card', tag: 'Global', icon: 'globe', sub: 'Pay from overseas with currency conversion (simulated).', chips: ['Multi-currency'] },
];

const VENDOR_SEEDS = [
    {
        slug: 'silver-frame-studios',
        name: 'Silver Frame Studios',
        category: 'photography',
        categoryLabel: 'Photography',
        startingPrice: 185000,
        image: '/images/vendors/photo-kandyan-poruwa.jpg',
        tagline: 'Wedding photography and film',
        description: 'A Colombo based photography studio covering Poruwa ceremonies, receptions and homecoming events.',
    },
    {
        slug: 'spice-route-catering',
        name: 'Spice Route Catering',
        category: 'catering',
        categoryLabel: 'Catering',
        startingPrice: 320000,
        image: '/images/vendors/venue-heritage-courtyard.jpg',
        tagline: 'Traditional and modern wedding catering',
        description: 'Full wedding catering with Sri Lankan and western menus, service staff and event setup.',
    },
    {
        slug: 'lotus-pavilion-grand-ballroom',
        name: 'Lotus Pavilion Grand Ballroom',
        category: 'wedding-halls',
        categoryLabel: 'Venue & Banquet',
        startingPrice: 950000,
        image: '/images/vendors/venue-grand-ballroom.jpg',
        tagline: 'Grand ballroom and lawn venue',
        description: 'A full-service wedding venue with an indoor ballroom, garden lawn and guest parking.',
    },
    {
        slug: 'hill-country-tea-estate-gardens',
        name: 'Hill Country Tea Estate Gardens',
        category: 'wedding-halls',
        categoryLabel: 'Venue & Garden',
        startingPrice: 420000,
        image: '/images/vendors/photo-tea-highlands.jpg',
        tagline: 'Highland garden wedding venue',
        description: 'A scenic tea estate garden venue for Poruwa ceremonies, lunches and evening receptions.',
    },
    {
        slug: 'blush-bloom-floral-design',
        name: 'Blush & Bloom Floral Design',
        category: 'floral-decorations',
        categoryLabel: 'Floral Design',
        startingPrice: 210000,
        image: '/images/vendors/floral-poruwa-decor.jpg',
        tagline: 'Poruwa decor and floral styling',
        description: 'Custom Poruwa structures, stage decor and fresh floral arrangements for wedding venues.',
    },
    {
        slug: 'glow-bridal-studio',
        name: 'Glow Bridal Studio',
        category: 'makeup-artists',
        categoryLabel: 'Bridal Styling',
        startingPrice: 90000,
        image: '/images/vendors/bridal-makeup-jewellery.jpg',
        tagline: 'Bridal makeup and dressing',
        description: 'Bridal makeup, hair styling and dressing support for the wedding day.',
    },
    {
        slug: 'raga-wedding-band',
        name: 'Raga Wedding Band',
        category: 'music-bands',
        categoryLabel: 'Wedding Music',
        startingPrice: 130000,
        image: '/images/vendors/photo-church-gala.jpg',
        tagline: 'Live band and ceremony music',
        description: 'Live wedding band with ceremony music, reception sets and sound setup.',
    },
    {
        slug: 'the-sugar-lotus-cakery',
        name: 'The Sugar Lotus Cakery',
        category: 'wedding-cakes',
        categoryLabel: 'Wedding Cake',
        startingPrice: 45000,
        image: '/images/vendors/wedding-cake-luxury.jpg',
        tagline: 'Custom wedding cakes and desserts',
        description: 'Made-to-order wedding cakes, dessert tables and cake tasting sessions.',
    },
    {
        slug: 'vintage-wheels-wedding-cars',
        name: 'Vintage Wheels Wedding Cars',
        category: 'luxury-cars',
        categoryLabel: 'Luxury Car Hire',
        startingPrice: 75000,
        image: '/images/vendors/photo-beach-sunset.jpg',
        tagline: 'Classic wedding car hire',
        description: 'Decorated wedding cars with a driver for the ceremony and reception.',
    },
];

function buildPackagesFor(vendor) {
    const base = Number(vendor.startingPrice) || 0;
    const signaturePrice = Math.max(base, Math.round((base * 1.45) / 5000) * 5000);
    const completePrice = Math.max(signaturePrice, Math.round((base * 2.1) / 5000) * 5000);
    const label = vendor.categoryLabel;

    return [
        {
            key: 'signature',
            tier: 'Signature',
            name: `Signature ${label} Package`,
            price: signaturePrice,
            description: `Full-day ${label.toLowerCase()} service for the main wedding day and evening reception.`,
            features: ['Full-day wedding coverage', 'Pre-event planning call', 'On-site coordination', 'Booking protected through WeddingSphere'],
        },
        {
            key: 'complete',
            tier: 'Complete',
            name: `Elite 2-Day ${label} & Homecoming`,
            price: completePrice,
            description: `Two-day ${label.toLowerCase()} service covering the wedding day and homecoming celebration.`,
            features: ['Coverage on both wedding days', 'Expanded team and setup', 'Dedicated on-site coordinator', 'Priority final delivery'],
        },
        {
            key: 'essential',
            tier: 'Essential',
            name: `Essential ${label} Package`,
            price: base,
            description: `Core ${label.toLowerCase()} service for an intimate ceremony.`,
            features: ['Core ceremony service', 'Direct planning consultation', 'Clear LKR pricing', 'Booking protected through WeddingSphere'],
        },
    ];
}

export const VENDORS = VENDOR_SEEDS.map((vendor) => ({
    ...vendor,
    packages: buildPackagesFor(vendor),
}));

export function getVendors() {
    return VENDORS;
}

export function getVendor(slug) {
    return VENDORS.find((vendor) => vendor.slug === slug) || null;
}

export function getPackages(vendorSlug) {
    return getVendor(vendorSlug)?.packages || [];
}

export function getPaymentMethod(key) {
    return PAYMENT_METHODS.find((method) => method.key === key) || PAYMENT_METHODS[0];
}

export function computePricing(vendorSlug, packageKey, addonKeys = []) {
    const vendor = getVendor(vendorSlug);
    const packages = getPackages(vendorSlug);
    const pkg = packages.find((item) => item.key === packageKey) || packages[0] || null;
    const addons = ADDONS.filter((addon) => addonKeys.includes(addon.key));
    const packagePrice = pkg ? Number(pkg.price) : 0;
    const addonsTotal = addons.reduce((sum, addon) => sum + Number(addon.price), 0);
    const total = packagePrice + addonsTotal;
    const deposit = Math.round(total * 0.2);

    return {
        package: pkg,
        vendor,
        addons,
        packagePrice,
        addonsTotal,
        total,
        deposit,
        balance: Math.max(0, total - deposit),
    };
}

// ---------------------------------------------------------------------------
// Formatting + small view helpers
// ---------------------------------------------------------------------------

const numberFormatter = new Intl.NumberFormat('en-LK', { maximumFractionDigits: 0 });
const decimalFormatter = new Intl.NumberFormat('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

export function money(amount) {
    return `LKR ${numberFormatter.format(Math.round(Number(amount) || 0))}`;
}

export function moneyDecimal(amount) {
    return `LKR ${decimalFormatter.format(Number(amount) || 0)}`;
}

export function formatDate(value) {
    if (!value) return '—';
    const date = /^\d{4}-\d{2}-\d{2}$/.test(value) ? new Date(`${value}T00:00:00`) : new Date(value);
    if (Number.isNaN(date.getTime())) return '—';
    return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
}

export function formatDateTime(value) {
    if (!value) return '—';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '—';
    return date.toLocaleString('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        hour12: true,
    });
}

export function toIsoDate(date = new Date()) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

export function addDays(days, from = new Date()) {
    const date = new Date(from);
    date.setDate(date.getDate() + days);
    return toIsoDate(date);
}

function daysAgoIso(days, hour = 10, minute = 20) {
    const date = new Date();
    date.setDate(date.getDate() - days);
    date.setHours(hour, minute, 0, 0);
    return date.toISOString();
}

export function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

export function statusMeta(status) {
    return STATUS_META[status] || STATUS_META.pending_approval;
}

export function paymentSummary(booking) {
    if (booking.payment || booking.paymentStatus === 'paid') {
        return {
            label: 'Payment: Deposit paid',
            short: 'Deposit paid',
            tone: 'green',
            text: `Deposit paid: ${money(booking.pricing.deposit)}`,
            detail: 'Deposit paid',
        };
    }

    if (booking.status === 'accepted') {
        return {
            label: 'Payment: Deposit due',
            short: 'Unpaid',
            tone: 'gold',
            text: `Deposit due: ${money(booking.pricing.deposit)}`,
            detail: 'Unpaid',
        };
    }

    if (booking.status === 'rejected') {
        return {
            label: 'Payment: Not available',
            short: 'Not available',
            tone: 'gray',
            text: 'Payment is not available for this booking.',
            detail: 'Not available',
        };
    }

    return {
        label: 'Payment: Not open yet',
        short: 'Not open yet',
        tone: 'gray',
        text: `Deposit due after approval: ${money(booking.pricing.deposit)}`,
        detail: 'Not open yet',
    };
}

export function initials(name) {
    const parts = String(name || '')
        .replaceAll('&', ' ')
        .split(/\s+/)
        .filter(Boolean);
    if (parts.length === 0) return 'WS';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return `${parts[0][0]}${parts[1][0]}`.toUpperCase();
}

// Small inline SVG helper for markup rendered in JavaScript.
export function icon(name, className = 'size-3.5') {
    const paths = {
        calendar: '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'map-pin': '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        receipt: '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8M8 15h5"/>',
        lock: '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        check: '<path d="M20 6 9 17l-5-5"/>',
        clock: '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        hourglass: '<path d="M5 22h14M5 2h14M17 22v-4.17a2 2 0 0 0-.59-1.42L12 12l-4.41 4.41A2 2 0 0 0 7 17.83V22M7 2v4.17a2 2 0 0 0 .59 1.42L12 12l4.41-4.41A2 2 0 0 0 17 6.17V2"/>',
        x: '<path d="M18 6 6 18M6 6l12 12"/>',
        eye: '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'circle-check': '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
        'badge-check': '<path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"/><path d="m9 12 2 2 4-4"/>',
        alert: '<circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>',
        user: '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        card: '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
        bank: '<path d="M3 10h18M5 10v8M9 10v8M15 10v8M19 10v8M2 21h20M12 2l10 6H2Z"/>',
        qr: '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M20 20v.01M20 17h.01M17 20h.01"/>',
        globe: '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20Z"/>',
        'arrow-right': '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'chevron-left': '<path d="m15 18-6-6 6-6"/>',
        printer: '<path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        file: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
    };
    return `<svg class="${className} shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths[name] || paths.check}</svg>`;
}

// ---------------------------------------------------------------------------
// Seed data
// ---------------------------------------------------------------------------

function makeSeedBookings() {
    const customer = {
        name: 'Shenali Perera & Dinuka Jayawardena',
        email: 'couple@weddingsphere.lk',
        phone: '+94 77 123 4567',
        address: 'Colombo 03, Western Province',
    };

    const build = ({
        ref,
        vendorSlug,
        packageKey,
        addonKeys = [],
        status,
        dateOffset,
        eventName,
        startTime,
        venue,
        guests,
        notes = '',
        createdAt,
        acceptedAt = null,
        rejectedAt = null,
        rejectionReason = null,
        payment = null,
        history = [],
    }) => {
        const vendor = getVendor(vendorSlug);
        const pricing = computePricing(vendorSlug, packageKey, addonKeys);
        const pkg = pricing.package;

        return {
            reference: ref,
            status,
            paymentStatus: payment ? 'paid' : 'unpaid',
            vendor: {
                slug: vendor.slug,
                name: vendor.name,
                category: vendor.category,
                categoryLabel: vendor.categoryLabel,
                tagline: vendor.tagline,
                image: vendor.image,
            },
            package: {
                key: pkg.key,
                tier: pkg.tier,
                name: pkg.name,
                price: pkg.price,
            },
            addons: pricing.addons,
            weddingDate: addDays(dateOffset),
            eventName,
            startTime,
            venue,
            guests,
            customer,
            notes,
            pricing: {
                packagePrice: pricing.packagePrice,
                addonsTotal: pricing.addonsTotal,
                total: pricing.total,
                deposit: pricing.deposit,
                balance: pricing.balance,
            },
            createdAt,
            acceptedAt,
            rejectedAt,
            rejectionReason,
            payment,
            customerNotice: null,
            history,
        };
    };

    return [
        build({
            ref: 'WS-BK-8921',
            vendorSlug: 'silver-frame-studios',
            packageKey: 'signature',
            addonKeys: ['extra-hour'],
            status: 'pending_approval',
            dateOffset: 45,
            eventName: 'Main Poruwa Ceremony & Reception',
            startTime: '09:00 AM',
            venue: 'Heritage Tea Estate, Nuwara Eliya',
            guests: 180,
            notes: 'Please cover the Poruwa ceremony, family portraits and the evening reception.',
            createdAt: daysAgoIso(1, 10, 15),
            history: [{ status: 'pending_approval', at: daysAgoIso(1, 10, 15), note: 'Booking request submitted.' }],
        }),
        build({
            ref: 'WS-BK-8914',
            vendorSlug: 'spice-route-catering',
            packageKey: 'signature',
            status: 'pending_approval',
            dateOffset: 52,
            eventName: 'Poruwa Lunch & Evening Reception',
            startTime: '11:30 AM',
            venue: 'Tea Estate Pavilion, Nuwara Eliya',
            guests: 200,
            notes: 'Please include two vegetarian main dishes and a separate dessert table.',
            createdAt: daysAgoIso(1, 14, 40),
            history: [{ status: 'pending_approval', at: daysAgoIso(1, 14, 40), note: 'Booking request submitted.' }],
        }),
        build({
            ref: 'WS-BK-8878',
            vendorSlug: 'lotus-pavilion-grand-ballroom',
            packageKey: 'essential',
            status: 'accepted',
            dateOffset: 60,
            eventName: 'Poruwa Ceremony & Grand Reception',
            startTime: '04:00 PM',
            venue: 'Lotus Pavilion Grand Ballroom, Colombo',
            guests: 250,
            notes: 'We need the lawn for the Poruwa ceremony and the ballroom for the reception.',
            createdAt: daysAgoIso(3, 9, 10),
            acceptedAt: daysAgoIso(2, 11, 25),
            history: [
                { status: 'pending_approval', at: daysAgoIso(3, 9, 10), note: 'Booking request submitted.' },
                { status: 'accepted', at: daysAgoIso(2, 11, 25), note: 'Vendor accepted the request. Deposit payment is now available.' },
            ],
        }),
        build({
            ref: 'WS-BK-8790',
            vendorSlug: 'glow-bridal-studio',
            packageKey: 'essential',
            status: 'rejected',
            dateOffset: 40,
            eventName: 'Poruwa Ceremony & Reception',
            startTime: '06:00 AM',
            venue: 'Heritage Tea Estate, Nuwara Eliya',
            guests: 120,
            notes: 'Bridal makeup and hair styling for the morning ceremony.',
            createdAt: daysAgoIso(6, 16, 5),
            rejectedAt: daysAgoIso(5, 9, 30),
            rejectionReason: 'Sorry, our team is already booked for that wedding date.',
            history: [
                { status: 'pending_approval', at: daysAgoIso(6, 16, 5), note: 'Booking request submitted.' },
                { status: 'rejected', at: daysAgoIso(5, 9, 30), note: 'Vendor rejected the request: Sorry, our team is already booked for that wedding date.' },
            ],
        }),
        build({
            ref: 'WS-BK-8840',
            vendorSlug: 'hill-country-tea-estate-gardens',
            packageKey: 'essential',
            status: 'deposit_paid',
            dateOffset: 20,
            eventName: 'Poruwa Ceremony & Garden Reception',
            startTime: '10:00 AM',
            venue: 'Hill Country Tea Estate Gardens, Nuwara Eliya',
            guests: 160,
            notes: 'Garden ceremony with a covered seating area for guests.',
            createdAt: daysAgoIso(8, 10, 0),
            acceptedAt: daysAgoIso(7, 13, 15),
            payment: {
                transactionRef: 'WS-TXN-49201',
                invoiceNo: 'INV-2026-08921',
                amount: computePricing('hill-country-tea-estate-gardens', 'essential').deposit,
                method: 'card',
                methodLabel: 'Visa / Mastercard (demo)',
                paidAt: daysAgoIso(6, 16, 12),
                payerName: 'Shenali Perera',
                payerEmail: 'couple@weddingsphere.lk',
                payerPhone: '+94 77 123 4567',
                billingCity: 'Colombo 03',
                status: 'paid',
            },
            history: [
                { status: 'pending_approval', at: daysAgoIso(8, 10, 0), note: 'Booking request submitted.' },
                { status: 'accepted', at: daysAgoIso(7, 13, 15), note: 'Vendor accepted the request. Deposit payment is now available.' },
                { status: 'deposit_paid', at: daysAgoIso(6, 16, 12), note: 'Deposit paid. Booking confirmed.' },
            ],
        }),
        build({
            ref: 'WS-BK-8602',
            vendorSlug: 'raga-wedding-band',
            packageKey: 'signature',
            status: 'confirmed',
            dateOffset: 30,
            eventName: 'Poruwa Ceremony & Evening Reception',
            startTime: '07:00 PM',
            venue: 'Heritage Tea Estate, Nuwara Eliya',
            guests: 180,
            notes: 'Live band for the evening reception and ceremony music.',
            createdAt: daysAgoIso(24, 12, 0),
            acceptedAt: daysAgoIso(22, 10, 30),
            payment: {
                transactionRef: 'WS-TXN-47820',
                invoiceNo: 'INV-2026-07812',
                amount: computePricing('raga-wedding-band', 'signature').deposit,
                method: 'ceft',
                methodLabel: 'Bank Transfer (demo)',
                paidAt: daysAgoIso(20, 11, 45),
                payerName: 'Dinuka Jayawardena',
                payerEmail: 'couple@weddingsphere.lk',
                payerPhone: '+94 77 123 4567',
                billingCity: 'Colombo 03',
                status: 'paid',
            },
            history: [
                { status: 'pending_approval', at: daysAgoIso(24, 12, 0), note: 'Booking request submitted.' },
                { status: 'accepted', at: daysAgoIso(22, 10, 30), note: 'Vendor accepted the request. Deposit payment is now available.' },
                { status: 'deposit_paid', at: daysAgoIso(20, 11, 45), note: 'Deposit paid. Booking confirmed.' },
                { status: 'confirmed', at: daysAgoIso(20, 11, 50), note: 'Booking confirmed.' },
            ],
        }),
    ];
}

// ---------------------------------------------------------------------------
// Read / write
// ---------------------------------------------------------------------------

function persist(bookings, notify = true) {
    try {
        localStorage.setItem(STORE_KEY, JSON.stringify(bookings));
    } catch (error) {
        console.warn('WeddingSphere booking data could not be saved in this browser.', error);
    }

    if (notify) {
        window.dispatchEvent(new CustomEvent('ws:bookings-changed'));
    }
}

function load() {
    try {
        const raw = localStorage.getItem(STORE_KEY);
        if (raw) {
            const parsed = JSON.parse(raw);
            if (Array.isArray(parsed)) return parsed;
        }
    } catch (error) {
        console.warn('WeddingSphere booking data could not be read. Sample data will be used.', error);
    }

    const seeded = makeSeedBookings();
    persist(seeded, false);
    return seeded;
}

export function getBookings() {
    return load();
}

export function getBooking(reference) {
    return load().find((booking) => booking.reference === reference) || null;
}

export function resetBookings() {
    persist(makeSeedBookings(), false);
    window.dispatchEvent(new CustomEvent('ws:bookings-changed'));
}

export function subscribe(callback) {
    const localHandler = () => callback();
    const storageHandler = (event) => {
        if (event.key === STORE_KEY) callback();
    };

    window.addEventListener('ws:bookings-changed', localHandler);
    window.addEventListener('storage', storageHandler);

    return () => {
        window.removeEventListener('ws:bookings-changed', localHandler);
        window.removeEventListener('storage', storageHandler);
    };
}

function nextReferenceNumber(bookings, pattern, start) {
    let highest = start;
    bookings.forEach((booking) => {
        const match = String(booking.reference || '').match(pattern);
        if (match) highest = Math.max(highest, Number(match[1]));
    });
    return highest + 1;
}

function nextTransactionNumber(bookings) {
    let highest = 49201;
    bookings.forEach((booking) => {
        const match = String(booking.payment?.transactionRef || '').match(/(\d+)$/);
        if (match) highest = Math.max(highest, Number(match[1]));
    });
    return highest + 1;
}

function nextInvoiceNumber(bookings) {
    const year = new Date().getFullYear();
    let highest = 8921;
    bookings.forEach((booking) => {
        const match = String(booking.payment?.invoiceNo || '').match(/(\d+)$/);
        if (match) highest = Math.max(highest, Number(match[1]));
    });
    return `INV-${year}-${String(highest + 1).padStart(5, '0')}`;
}

// ---------------------------------------------------------------------------
// Actions
// ---------------------------------------------------------------------------

export function createBooking(draft) {
    const bookings = load();
    const nextNumber = nextReferenceNumber(bookings, /^WS-BK-(\d+)$/, 8921);
    const reference = `WS-BK-${nextNumber}`;
    const now = new Date().toISOString();

    const vendor = getVendor(draft.vendorSlug);
    if (!vendor) throw new Error('Please choose a vendor.');

    const pricing = computePricing(draft.vendorSlug, draft.packageKey, draft.addonKeys || []);
    if (!pricing.package) throw new Error('Please choose a package.');

    const record = {
        reference,
        status: 'pending_approval',
        paymentStatus: 'unpaid',
        vendor: {
            slug: vendor.slug,
            name: vendor.name,
            category: vendor.category,
            categoryLabel: vendor.categoryLabel,
            tagline: vendor.tagline,
            image: vendor.image,
        },
        package: {
            key: pricing.package.key,
            tier: pricing.package.tier,
            name: pricing.package.name,
            price: pricing.package.price,
        },
        addons: pricing.addons,
        weddingDate: draft.weddingDate,
        eventName: draft.eventName,
        startTime: draft.startTime,
        venue: draft.venue,
        guests: Number(draft.guests) || 1,
        customer: {
            name: draft.customer.name,
            email: draft.customer.email,
            phone: draft.customer.phone,
            address: draft.customer.address || '',
        },
        notes: draft.notes || '',
        pricing: {
            packagePrice: pricing.packagePrice,
            addonsTotal: pricing.addonsTotal,
            total: pricing.total,
            deposit: pricing.deposit,
            balance: pricing.balance,
        },
        createdAt: now,
        acceptedAt: null,
        rejectedAt: null,
        rejectionReason: null,
        payment: null,
        customerNotice: null,
        history: [
            { status: 'pending_approval', at: now, note: 'Booking request submitted.' },
        ],
    };

    bookings.unshift(record);
    persist(bookings);
    return record;
}

export function acceptBooking(reference) {
    const bookings = load();
    const booking = bookings.find((item) => item.reference === reference);
    if (!booking) throw new Error('Booking not found.');
    if (booking.status !== 'pending_approval') throw new Error('This booking request has already been reviewed.');

    const now = new Date().toISOString();
    booking.status = 'accepted';
    booking.acceptedAt = now;
    booking.rejectedAt = null;
    booking.rejectionReason = null;
    booking.customerNotice = {
        type: 'accepted',
        at: now,
        seen: false,
        message: `Your booking request ${booking.reference} with ${booking.vendor.name} was accepted. You can now pay the deposit.`,
    };
    booking.history = booking.history || [];
    booking.history.push({
        status: 'accepted',
        at: now,
        note: 'Vendor accepted the request. Deposit payment is now available.',
    });

    persist(bookings);
    return booking;
}

export function rejectBooking(reference, reason) {
    const cleanReason = String(reason || '').trim();
    if (!cleanReason) throw new Error('Please enter a reason for rejecting this booking.');

    const bookings = load();
    const booking = bookings.find((item) => item.reference === reference);
    if (!booking) throw new Error('Booking not found.');
    if (booking.status !== 'pending_approval') throw new Error('This booking request has already been reviewed.');

    const now = new Date().toISOString();
    booking.status = 'rejected';
    booking.rejectedAt = now;
    booking.rejectionReason = cleanReason;
    booking.customerNotice = {
        type: 'rejected',
        at: now,
        seen: false,
        message: `Your booking request ${booking.reference} with ${booking.vendor.name} was rejected. Reason: ${cleanReason}`,
    };
    booking.history = booking.history || [];
    booking.history.push({
        status: 'rejected',
        at: now,
        note: `Vendor rejected the request: ${cleanReason}`,
    });

    persist(bookings);
    return booking;
}

export function payDeposit(reference, paymentInput = {}) {
    const bookings = load();
    const booking = bookings.find((item) => item.reference === reference);
    if (!booking) throw new Error('Booking not found.');
    if (booking.status !== 'accepted') {
        if (booking.payment) throw new Error('The deposit for this booking has already been paid.');
        throw new Error('The deposit can only be paid after the vendor accepts this booking.');
    }
    if (booking.payment || booking.paymentStatus === 'paid') {
        throw new Error('The deposit for this booking has already been paid.');
    }

    const method = getPaymentMethod(paymentInput.method || 'card');
    const now = new Date().toISOString();
    const transactionNumber = nextTransactionNumber(bookings);
    const methodLabel = `${method.name} (demo)`;

    booking.payment = {
        transactionRef: `WS-TXN-${transactionNumber}`,
        invoiceNo: nextInvoiceNumber(bookings),
        amount: booking.pricing.deposit,
        method: method.key,
        methodLabel,
        paidAt: now,
        payerName: String(paymentInput.payerName || booking.customer.name).trim(),
        payerEmail: String(paymentInput.payerEmail || booking.customer.email).trim(),
        payerPhone: String(paymentInput.payerPhone || booking.customer.phone).trim(),
        billingCity: String(paymentInput.billingCity || '').trim(),
        status: 'paid',
    };
    booking.paymentStatus = 'paid';
    booking.status = 'deposit_paid';
    booking.customerNotice = {
        type: 'paid',
        at: now,
        seen: false,
        message: `Deposit received for booking ${booking.reference}. Your booking is confirmed.`,
    };
    booking.history = booking.history || [];
    booking.history.push({
        status: 'deposit_paid',
        at: now,
        note: `Deposit paid via ${methodLabel}. Booking confirmed.`,
    });

    persist(bookings);
    return booking;
}

export function markNoticeSeen(reference) {
    const bookings = load();
    const booking = bookings.find((item) => item.reference === reference);
    if (!booking || !booking.customerNotice) return;

    booking.customerNotice.seen = true;
    persist(bookings);
}

export function paidBookings() {
    return load().filter((booking) => booking.payment && booking.payment.status === 'paid');
}
