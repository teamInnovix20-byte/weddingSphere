<footer class="bg-bg-soft pb-6 pt-[38px]">
    <div class="ws-container">
        <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-[1.15fr_1fr_1fr_1fr]">
            <div>
                <a href="{{ url('/') }}" class="inline-block transition duration-200 hover:opacity-80" aria-label="WeddingSphere home">
                    <img src="{{ asset('images/logo.png') }}" alt="WeddingSphere" class="h-9 w-auto">
                </a>
                <p class="mt-2.5 max-w-[230px] text-[12px] leading-relaxed text-muted">The high-end bridal elegance ecosystem uniting couples and premier vendors for effortless, luxury wedding coordination.</p>
            </div>

            <div>
                <h4 class="mb-3.5 text-[13px] font-bold">Planning Tools</h4>
                <a href="{{ route('vendors.explore') }}" class="mb-[9px] block text-[12px] text-muted transition hover:translate-x-1 hover:text-wine">Vendor Directory</a>
                <a href="#" class="mb-[9px] block text-[12px] text-muted transition hover:translate-x-1 hover:text-wine">Interactive Checklist</a>
                <a href="#" class="mb-[9px] block text-[12px] text-muted transition hover:translate-x-1 hover:text-wine">Budget Planner</a>
                <a href="#" class="mb-[9px] block text-[12px] text-muted transition hover:translate-x-1 hover:text-wine">Guest List Management</a>
            </div>

            <div>
                <h4 class="mb-3.5 text-[13px] font-bold">For Vendors</h4>
                <a href="{{ route('vendor.register') }}" class="mb-[9px] block text-[12px] text-muted transition hover:translate-x-1 hover:text-wine">Join the Collective</a>
                <a href="{{ route('login') }}" class="mb-[9px] block text-[12px] text-muted transition hover:translate-x-1 hover:text-wine">Vendor Portal</a>
                <a href="#" class="mb-[9px] block text-[12px] text-muted transition hover:translate-x-1 hover:text-wine">Pricing &amp; Tiers</a>
            </div>

            <div>
                <h4 class="mb-3.5 text-[13px] font-bold">About</h4>
                <a href="{{ route('about') }}" class="mb-[9px] block text-[12px] text-muted transition hover:translate-x-1 hover:text-wine">Our Philosophy</a>
                <a href="{{ route('faq') }}" class="mb-[9px] block text-[12px] text-muted transition hover:translate-x-1 hover:text-wine">Frequently Asked Questions</a>
                <a href="{{ route('faq') }}#concierge" class="mb-[9px] block text-[12px] text-muted transition hover:translate-x-1 hover:text-wine">Concierge Support</a>
            </div>
        </div>

        <div class="mt-[46px] flex flex-col items-start gap-2.5 text-[10.5px] text-muted sm:flex-row sm:items-center sm:justify-between">
            <span>&copy; 2027 WeddingSphere SaaS Inc. All rights reserved.</span>
            <span class="inline-flex gap-[18px]">
                <a href="#" class="transition hover:text-wine">Terms</a>
                <a href="#" class="transition hover:text-wine">Privacy</a>
                <a href="#" class="transition hover:text-wine">Security</a>
            </span>
        </div>
    </div>
</footer>
