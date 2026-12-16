{{--
    Help & Frequently Asked Questions page (Member 1).
    Built with layouts.app and existing <x-ws.*> and <x-icon> components.
--}}
@extends('layouts.app')

@section('title', 'Help & FAQ - WeddingSphere')

@section('content')
@php
    $topics = [
        'all'     => ['label' => 'All Topics',              'icon' => 'sparkles'],
        'couples' => ['label' => 'Couples & Planning',      'icon' => 'heart'],
        'escrow'  => ['label' => 'Escrow & Payments',       'icon' => 'shield-check'],
        'culture' => ['label' => 'Poruwa & Cultural Rites', 'icon' => 'landmark'],
        'vendors' => ['label' => 'Vendors & Artisans',      'icon' => 'award'],
    ];

    $guides = [
        [
            'topic' => 'couples',
            'icon'  => 'users',
            'tone'  => 'bg-chip text-wine',
            'title' => 'Couple Workspace & RSVPs',
            'desc'  => 'Create your couple account, invite households with unique links, and track dietary needs and seating.',
        ],
        [
            'topic' => 'escrow',
            'icon'  => 'shield-check',
            'tone'  => 'bg-success-bg text-success-ink',
            'title' => 'SafeHaven™ Escrow Vault',
            'desc'  => 'Learn how milestone deposits are protected in CBSL-compliant custody until stage sign-off.',
        ],
        [
            'topic' => 'culture',
            'icon'  => 'clock',
            'tone'  => 'bg-gold-bg text-gold-ink',
            'title' => 'Nekath & Multi-Day Flow',
            'desc'  => 'Synchronise auspicious Poruwa timings, Ashtaka masters, and Homecoming galas across your team.',
        ],
        [
            'topic' => 'vendors',
            'icon'  => 'store',
            'tone'  => 'bg-chip text-wine-dark',
            'title' => 'Vendor Verification & Payouts',
            'desc'  => 'Understand BR/NIC vetting (24–48h) and classification tools for Portfolio, Service & Rental teams.',
        ],
    ];

    $faqs = [
        [
            'topic' => 'couples',
            'badge' => 'Couples & Planning',
            'q'     => 'How do I create a wedding workspace and start planning?',
            'a'     => 'Click "Start Planning" in the top bar or visit the Couple Registration page. Entering your partner names, email, ceremony style, target district, and optional estimated budget automatically creates your user account and primary wedding record and logs you straight into your workspace.',
        ],
        [
            'topic' => 'couples',
            'badge' => 'Couples & Planning',
            'q'     => 'Are prices shown in LKR standardized for overseas / diaspora couples?',
            'a'     => 'Yes. Every vendor listing and package rate on WeddingSphere is published transparently in LKR without hidden diaspora markups, so couples planning from Colombo, London, Melbourne, or Dubai see the exact same upfront starting rates.',
        ],
        [
            'topic' => 'couples',
            'badge' => 'Couples & Planning',
            'q'     => 'How do Digital Invitations and Guest RSVPs work?',
            'a'     => 'Inside your Couple Workspace, open the Digital Invitation Studio to customize a trilingual (English, Sinhala, Tamil) invitation card. Each household in your Guest List receives a unique invitation token link where guests can RSVP, select meals, and share accessibility notes without needing to create an account.',
        ],
        [
            'topic' => 'couples',
            'badge' => 'Couples & Planning',
            'q'     => 'Can I compare vendors side-by-side before sending an inquiry?',
            'a'     => 'Yes. On the Explore Vendors directory you can filter by category, Sri Lankan district, maximum LKR budget, date availability, and rating, shortlist favorites, and open the side-by-side comparison view before submitting a quote or availability request.',
        ],
        [
            'topic' => 'escrow',
            'badge' => 'Escrow & Payments',
            'q'     => 'How does SafeHaven™ Escrow protect my booking deposits?',
            'a'     => 'Instead of wiring irreversible deposits directly to personal bank accounts, booking commitments are held in designated escrow custody. Vendors see confirmed, locked funding before your event while funds remain protected until agreed planning and ceremony milestones are completed.',
        ],
        [
            'topic' => 'escrow',
            'badge' => 'Escrow & Payments',
            'q'     => 'When are milestone payments released to vendors?',
            'a'     => 'Disbursements follow clear milestone criteria—for example, initial preparation/trial approval (30%), on-site setup completion (40%), and post-wedding final delivery such as photo albums (30%). Both parties confirm stage sign-off before release.',
        ],
        [
            'topic' => 'escrow',
            'badge' => 'Escrow & Payments',
            'q'     => 'What happens if a vendor cancels or cannot perform on the wedding day?',
            'a'     => 'In the rare event of vendor non-performance or emergency disruption, WeddingSphere’s concierge team steps in to dispatch a vetted replacement artisan—or issues a prompt escrow refund for unfulfilled milestones without bureaucratic delay.',
        ],
        [
            'topic' => 'culture',
            'badge' => 'Poruwa & Cultural Rites',
            'q'     => 'How does WeddingSphere help coordinate auspicious Nekath timings?',
            'a'     => 'Your wedding checklist, itinerary, and vendor run-sheets anchor around your exact Nekath times (such as Poruwa ascent, ring exchange, and oil lamp lighting). All booked vendors—photographers, drummers, caterers, and decorators—receive synchronized timing cues.',
        ],
        [
            'topic' => 'culture',
            'badge' => 'Poruwa & Cultural Rites',
            'q'     => 'Can we manage multi-day ceremonies like Poruwa, Civil Registration, and Homecoming?',
            'a'     => 'Yes. Under My Weddings in the Couple Workspace you can track multiple ceremonies separately—each with its own venue, district, guest count target, vendor allocations, and LKR budget breakdown.',
        ],
        [
            'topic' => 'culture',
            'badge' => 'Poruwa & Cultural Rites',
            'q'     => 'Are Poruwa officiants, Magul Bera drummers, and cultural artisans vetted?',
            'a'     => 'Yes. Cultural practitioners—including Poruwa Gurunanses, Kandyan and Ruhunu drumming clans, and traditional bridal dressers—undergo identity, lineage, and portfolio verification before receiving the Sphere Verified Artisan badge.',
        ],
        [
            'topic' => 'vendors',
            'badge' => 'Vendors & Artisans',
            'q'     => 'What are the three Vendor Classifications during onboarding?',
            'a'     => 'WeddingSphere tailors your dashboard modules to your business model: Portfolio-Based (photographers, venues, florals, bridal, cakes, Poruwa), Performance & Service (DJs, bands, catering, hosts, dance groups, security), and Equipment & Rental (sound, lighting, marquees, furniture, generators).',
        ],
        [
            'topic' => 'vendors',
            'badge' => 'Vendors & Artisans',
            'q'     => 'How long does administrative BR / NIC verification take after I register?',
            'a'     => 'Manual verification typically completes within 24–48 business hours. You are logged straight into your Vendor Portal immediately after submitting registration so you can finish building your gallery, packages, or equipment stock while review is underway.',
        ],
        [
            'topic' => 'vendors',
            'badge' => 'Vendors & Artisans',
            'q'     => 'Is there an upfront fee to list my wedding business on WeddingSphere?',
            'a'     => 'No. Storefront registration, Business Registration (BR) / NIC verification, and directory listing review are complimentary with no upfront listing payment required.',
        ],
    ];
@endphp

{{-- ================================================================
     1. HERO & LIVE SEARCH / TOPIC FILTERS
     ================================================================ --}}
<section class="pb-10 pt-10 sm:pt-14">
    <div class="ws-container text-center">
        <x-ws.badge tone="gold" icon="sparkles" class="px-3.5 py-1.5">
            Help Center &amp; Knowledge Base
        </x-ws.badge>

        <h1 class="mx-auto mt-5 max-w-[640px] font-serif text-[34px] font-bold leading-[1.12] tracking-tight text-ink sm:text-[44px]">
            Frequently Asked <em class="font-semibold italic text-wine">Questions</em>
        </h1>

        <p class="mx-auto mt-4 max-w-[540px] text-[13.5px] leading-[1.7] text-muted">
            Answers for couples, families, and Sri Lankan wedding artisans on workspace setup, SafeHaven&trade; escrow
            protection, Nekath timing coordination, and vendor onboarding.
        </p>

        {{-- Search box --}}
        <div class="mx-auto mt-7 max-w-[560px]">
            <label for="faqSearchInput" class="sr-only">Search help articles and FAQs</label>
            <div class="flex h-[46px] items-center gap-3 rounded-xl border border-line bg-white px-4 shadow-[0_10px_28px_rgba(92,19,46,.07)] transition focus-within:border-wine focus-within:ring-[3px] focus-within:ring-wine/10">
                <x-icon name="search" :size="16" class="shrink-0 text-wine" />
                <input id="faqSearchInput" type="search" placeholder="Search questions (e.g. escrow, Nekath, RSVP, vendor BR)..."
                       class="min-w-0 flex-1 border-0 bg-transparent text-[13px] text-ink outline-none placeholder:text-[#a3979a]">
                <button type="button" id="faqSearchClear" class="hidden rounded-md px-2 py-1 text-[11px] font-semibold text-wine-dark hover:bg-chip">
                    Clear
                </button>
            </div>
        </div>

        {{-- Topic filter pills --}}
        <div class="mt-5 flex flex-wrap items-center justify-center gap-2" id="faqTopicTabs" role="tablist" aria-label="FAQ topics">
            @foreach ($topics as $key => $meta)
                <button type="button"
                        data-faq-topic="{{ $key }}"
                        class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-[11.5px] font-semibold transition cursor-pointer
                               {{ $key === 'all' ? 'bg-wine text-white shadow-sm shadow-wine/25' : 'border border-line bg-white text-[#4a3a3f] hover:border-wine/30 hover:bg-bg-soft hover:text-wine' }}">
                    <x-ws.icon :name="$meta['icon']" :size="13" />
                    {{ $meta['label'] }}
                </button>
            @endforeach
        </div>
    </div>
</section>

{{-- ================================================================
     2. QUICK TOPIC GUIDES
     ================================================================ --}}
<section class="pb-10">
    <div class="ws-container grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($guides as $guide)
            <button type="button" data-faq-topic-jump="{{ $guide['topic'] }}"
                    class="group text-left">
                <x-ws.card hover class="flex h-full flex-col p-5">
                    <span class="inline-flex size-10 items-center justify-center rounded-xl {{ $guide['tone'] }}">
                        <x-ws.icon :name="$guide['icon']" :size="18" />
                    </span>
                    <h2 class="mt-4 font-serif text-[17px] font-bold text-ink group-hover:text-wine-dark">{{ $guide['title'] }}</h2>
                    <p class="mt-1.5 flex-1 text-[11.5px] leading-[1.6] text-muted">{{ $guide['desc'] }}</p>
                    <span class="mt-4 inline-flex items-center gap-1 text-[11px] font-semibold text-wine-dark">
                        View questions <x-icon name="arrow-right" :size="11" class="transition group-hover:translate-x-0.5" />
                    </span>
                </x-ws.card>
            </button>
        @endforeach
    </div>
</section>

{{-- ================================================================
     3. FAQ ACCORDION LIST
     ================================================================ --}}
<section class="border-y border-line/70 bg-bg-soft/75 py-14 sm:py-16">
    <div class="ws-container max-w-[860px]">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="text-[9.5px] font-bold uppercase tracking-[.1em] text-wine-dark/80">Questions &amp; Answers</span>
                <h2 class="mt-1 font-serif text-[25px] font-bold text-ink sm:text-[29px]">Browse Common Questions</h2>
            </div>
            <span id="faqResultCount" class="rounded-full bg-white px-3 py-1 text-[11px] font-semibold text-muted shadow-2xs">
                Showing {{ count($faqs) }} of {{ count($faqs) }} answers
            </span>
        </div>

        <div id="faqList" class="space-y-3">
            @foreach ($faqs as $index => $faq)
                <details class="group rounded-2xl border border-line/80 bg-white shadow-2xs transition open:border-wine/35 open:shadow-md"
                         data-faq-item
                         data-topic="{{ $faq['topic'] }}"
                         data-search="{{ strtolower($faq['q'].' '.$faq['a'].' '.$faq['badge']) }}"
                         @if ($index === 0) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 text-left [&::-webkit-details-marker]:hidden">
                        <div class="min-w-0">
                            <span class="inline-block rounded-full bg-chip px-2.5 py-0.5 text-[9.5px] font-bold uppercase tracking-[.05em] text-wine-dark">
                                {{ $faq['badge'] }}
                            </span>
                            <h3 class="mt-1.5 text-[14px] font-bold leading-snug text-ink group-open:text-wine-dark sm:text-[15px]">
                                {{ $faq['q'] }}
                            </h3>
                        </div>
                        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-bg-soft text-wine transition duration-200 group-open:rotate-180 group-open:bg-wine group-open:text-white">
                            <x-icon name="chevron-down" :size="15" />
                        </span>
                    </summary>
                    <div class="border-t border-line/60 px-5 pb-5 pt-3.5 text-[12.5px] leading-[1.7] text-muted">
                        {{ $faq['a'] }}
                    </div>
                </details>
            @endforeach
        </div>

        {{-- Empty search state --}}
        <x-ws.card id="faqEmptyState" class="hidden p-8 text-center">
            <span class="mx-auto inline-flex size-11 items-center justify-center rounded-full bg-chip text-wine">
                <x-icon name="search" :size="18" />
            </span>
            <h3 class="mt-3 font-serif text-[20px] font-bold text-ink">No matching questions found</h3>
            <p class="mt-1 text-[12.5px] text-muted">Try another keyword or reset the topic filter to view all WeddingSphere FAQs.</p>
            <x-ws.btn variant="primary" id="faqResetAll" class="mt-4">Reset Filters</x-ws.btn>
        </x-ws.card>
    </div>
</section>

{{-- ================================================================
     4. CONCIERGE SUPPORT & MATCHING SITE CTAs
     ================================================================ --}}
<section id="concierge" class="py-14 sm:py-16">
    <div class="ws-container">
        <div class="relative overflow-hidden rounded-[22px] bg-wine-dark px-6 py-12 text-white shadow-[0_24px_56px_rgba(92,19,46,.24)] sm:px-10 sm:py-14">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(480px_240px_at_15%_20%,rgba(210,130,150,.18),transparent_70%),radial-gradient(440px_220px_at_85%_80%,rgba(253,235,201,.12),transparent_70%)]"></div>

            <div class="relative z-10 grid grid-cols-1 items-center gap-8 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,.8fr)]">
                <div>
                    <x-ws.badge tone="gold" icon="headset" class="px-3 py-1">
                        Concierge Support Desk
                    </x-ws.badge>
                    <h2 class="mt-3 font-serif text-[28px] font-bold leading-[1.15] sm:text-[34px]">
                        Still Have Questions About Your Celebration?
                    </h2>
                    <p class="mt-2.5 max-w-[520px] text-[13px] leading-[1.65] text-white/80">
                        Our Colombo bridal &amp; vendor onboarding specialists are ready to help with escrow guidance,
                        multi-day Poruwa scheduling, or artisan verification.
                    </p>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <x-ws.btn variant="gold" size="lg" href="{{ route('register') }}" icon="heart" class="px-5 text-ink">
                            Start Planning as a Couple
                        </x-ws.btn>
                        <a href="{{ route('vendor.register') }}"
                           class="inline-flex h-[42px] items-center justify-center gap-2 rounded-lg border border-white/25 bg-white/10 px-5 text-[13px] font-semibold text-white backdrop-blur-xs transition duration-200 hover:-translate-y-0.5 hover:bg-white/20">
                            Are you a Vendor? Join Collective <x-icon name="arrow-right" :size="13" />
                        </a>
                        <a href="{{ route('vendors.explore') }}"
                           class="inline-flex h-[42px] items-center justify-center gap-2 rounded-lg border border-white/20 px-4 text-[12.5px] font-semibold text-white/90 transition hover:bg-white/10">
                            Explore Vendors
                        </a>
                    </div>
                </div>

                <div class="space-y-3 rounded-2xl border border-white/15 bg-white/10 p-5 backdrop-blur-sm">
                    <div class="flex items-start gap-3">
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-white/15 text-gold-bg">
                            <x-icon name="headset" :size="16" />
                        </span>
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-[.08em] text-gold-bg">Concierge Hotline</span>
                            <strong class="block text-[14px] font-bold">+94 11 750 2025</strong>
                            <span class="block text-[11px] text-white/75">Mon–Sat &bull; 9:00 AM – 7:00 PM IST</span>
                        </div>
                    </div>

                    <div class="border-t border-white/15 pt-3 flex items-start gap-3">
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-white/15 text-gold-bg">
                            <x-icon name="mail" :size="16" />
                        </span>
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-[.08em] text-gold-bg">WhatsApp &amp; Vendor Desk</span>
                            <strong class="block text-[14px] font-bold">+94 11 234 8899</strong>
                            <span class="block text-[11px] text-white/75">concierge@weddingsphere.lk</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    (function () {
        var activeTopic = 'all';
        var searchInput = document.getElementById('faqSearchInput');
        var clearBtn = document.getElementById('faqSearchClear');
        var resetAllBtn = document.getElementById('faqResetAll');
        var countLabel = document.getElementById('faqResultCount');
        var emptyState = document.getElementById('faqEmptyState');
        var items = Array.prototype.slice.call(document.querySelectorAll('[data-faq-item]'));
        var topicBtns = Array.prototype.slice.call(document.querySelectorAll('[data-faq-topic]'));
        var jumpBtns = Array.prototype.slice.call(document.querySelectorAll('[data-faq-topic-jump]'));

        function syncTopicButtons() {
            topicBtns.forEach(function (btn) {
                var isActive = btn.getAttribute('data-faq-topic') === activeTopic;
                btn.className = 'inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-[11.5px] font-semibold transition cursor-pointer ' +
                    (isActive
                        ? 'bg-wine text-white shadow-sm shadow-wine/25'
                        : 'border border-line bg-white text-[#4a3a3f] hover:border-wine/30 hover:bg-bg-soft hover:text-wine');
            });
        }

        function filterFaqs() {
            var q = (searchInput ? searchInput.value : '').trim().toLowerCase();
            if (clearBtn) clearBtn.classList.toggle('hidden', q === '');

            var visible = 0;
            items.forEach(function (el) {
                var topicOk = activeTopic === 'all' || el.getAttribute('data-topic') === activeTopic;
                var textOk = q === '' || (el.getAttribute('data-search') || '').indexOf(q) !== -1;
                var show = topicOk && textOk;
                el.classList.toggle('hidden', !show);
                if (show) visible++;
            });

            if (countLabel) {
                countLabel.textContent = 'Showing ' + visible + ' of ' + items.length + ' answers';
            }
            if (emptyState) {
                emptyState.classList.toggle('hidden', visible > 0);
            }
        }

        topicBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeTopic = btn.getAttribute('data-faq-topic') || 'all';
                syncTopicButtons();
                filterFaqs();
            });
        });

        jumpBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeTopic = btn.getAttribute('data-faq-topic-jump') || 'all';
                syncTopicButtons();
                filterFaqs();
                var list = document.getElementById('faqList');
                if (list) list.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', filterFaqs);
        }
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                if (searchInput) searchInput.value = '';
                filterFaqs();
            });
        }
        if (resetAllBtn) {
            resetAllBtn.addEventListener('click', function () {
                activeTopic = 'all';
                if (searchInput) searchInput.value = '';
                syncTopicButtons();
                filterFaqs();
            });
        }
    })();
</script>
@endpush
